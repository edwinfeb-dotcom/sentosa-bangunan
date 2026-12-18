<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Sale;
use App\Models\StoreSetting;
use Illuminate\Support\Str;

class EscPosReceiptBuilder
{
    public const ESC = "\x1B";
    public const GS = "\x1D";
    public const LF = "\x0A";

    /**
     * Lebar kolom karakter standar sesuai ukuran kertas thermal.
     */
    public static function columnsForWidth(int $paperWidth): int
    {
        return $paperWidth >= 80 ? 42 : 32;
    }

    /**
     * Perintah ESC/POS untuk membuka laci uang (RJ-11 Pin 2 dan Pin 5).
     */
    public static function buildOpenDrawerCommand(): string
    {
        return self::ESC . '@'
            . self::ESC . 'p' . "\x00\x19\xFA"
            . self::ESC . 'p' . "\x01\x19\xFA";
    }

    /**
     * Bangun payload ESC/POS dan pratinjau teks untuk struk transaksi POS.
     *
     * @return array{raw: string, preview: string, columns: int, open_drawer: bool}
     */
    public function buildSaleReceipt(Sale $sale, StoreSetting $setting, ?bool $forceOpenDrawer = null): array
    {
        $sale->loadMissing(['items.product', 'payments', 'cashier', 'customer']);

        $columns = self::columnsForWidth((int) ($setting->thermal_paper_width ?: 58));
        $payment = $sale->payments->first();
        $methodRaw = $payment?->method ?? 'cash';

        $shouldKickDrawer = $forceOpenDrawer ?? ((bool) $setting->thermal_open_drawer && $methodRaw === 'cash');

        $raw = self::ESC . '@';
        $previewLines = [];

        // Header Toko (rata tengah, bold)
        $raw .= self::ESC . "a\x01";
        $raw .= self::ESC . "E\x01" . self::GS . "!\x11";
        $storeName = $this->cleanText($setting->store_name ?: 'SENTOSA BANGUNAN');
        $raw .= $storeName . self::LF;
        $previewLines[] = $this->centerText($storeName, $columns);

        $raw .= self::GS . "!\x00" . self::ESC . "E\x00";
        foreach ($this->wrapLines($setting->store_address ?? '', $columns) as $addrLine) {
            $raw .= $addrLine . self::LF;
            $previewLines[] = $this->centerText($addrLine, $columns);
        }

        if (!empty($setting->store_phone)) {
            $phoneLine = 'Telp/WA: ' . $this->cleanText($setting->store_phone);
            $raw .= $phoneLine . self::LF;
            $previewLines[] = $this->centerText($phoneLine, $columns);
        }

        if ($sale->status === 'cancelled') {
            $cancelLine = '[ STRUK DIBATALKAN / RETUR ]';
            $raw .= self::ESC . "E\x01" . $cancelLine . self::ESC . "E\x00" . self::LF;
            $previewLines[] = $this->centerText($cancelLine, $columns);
        }

        // Kembali rata kiri
        $raw .= self::ESC . "a\x00";
        $sepDash = str_repeat('-', $columns);
        $sepEq = str_repeat('=', $columns);

        $raw .= $sepEq . self::LF;
        $previewLines[] = $sepEq;

        $metaRows = [
            ['No', (string) $sale->invoice_number],
            ['Tgl', $sale->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i')],
            ['Kasir', $sale->cashier?->name ?? '-'],
        ];
        if ($sale->customer) {
            $metaRows[] = ['Plgn', $sale->customer->name];
        }

        foreach ($metaRows as [$label, $val]) {
            $line = $this->leftRight($label . ':', $this->cleanText($val), $columns);
            $raw .= $line . self::LF;
            $previewLines[] = $line;
        }

        $raw .= $sepDash . self::LF;
        $previewLines[] = $sepDash;

        // Item Transaksi
        foreach ($sale->items as $item) {
            $itemName = $this->cleanText($item->product?->name ?? $item->manual_name ?? 'Produk Terhapus');
            foreach ($this->wrapLines($itemName, $columns) as $nameLine) {
                $raw .= $nameLine . self::LF;
                $previewLines[] = $nameLine;
            }

            $unit = $this->cleanText($item->unit_label ?? $item->product?->unit ?? '');
            $leftDetail = $item->qty . ($unit ? ' ' . $unit : '') . ' x ' . number_format((float) $item->price_snapshot, 0, ',', '.');
            $rightTotal = number_format((float) $item->subtotal, 0, ',', '.');
            $detailLine = $this->leftRight('  ' . $leftDetail, $rightTotal, $columns);

            $raw .= $detailLine . self::LF;
            $previewLines[] = $detailLine;
        }

        $raw .= $sepDash . self::LF;
        $previewLines[] = $sepDash;

        $empDiscount = (float) ($sale->discount_amount ?? 0);
        $manualDiscount = (float) ($sale->manual_discount ?? 0);

        if ($empDiscount > 0) {
            $line = $this->leftRight('Diskon Karyawan', '-' . number_format($empDiscount, 0, ',', '.'), $columns);
            $raw .= $line . self::LF;
            $previewLines[] = $line;
        }
        if ($manualDiscount > 0) {
            $label = 'Potongan';
            if (!empty($sale->discount_note)) {
                $label .= ' (' . Str::limit($this->cleanText($sale->discount_note), 12, '') . ')';
            }
            $line = $this->leftRight($label, '-' . number_format($manualDiscount, 0, ',', '.'), $columns);
            $raw .= $line . self::LF;
            $previewLines[] = $line;
        }

        // Total Tagihan (bold)
        $totalLine = $this->leftRight('TOTAL TAGIHAN', 'Rp ' . number_format((float) $sale->total_amount, 0, ',', '.'), $columns);
        $raw .= self::ESC . "E\x01" . $totalLine . self::ESC . "E\x00" . self::LF;
        $previewLines[] = $totalLine;

        $methodLabel = Payment::methodLabel($methodRaw);
        $paidAmount = (float) ($payment?->amount ?? $sale->total_amount);
        $changeAmount = max(0, $paidAmount - (float) $sale->total_amount);

        $payLine = $this->leftRight('Bayar (' . $methodLabel . ')', 'Rp ' . number_format($paidAmount, 0, ',', '.'), $columns);
        $raw .= $payLine . self::LF;
        $previewLines[] = $payLine;

        if ($methodRaw === 'cash') {
            $changeLine = $this->leftRight('Kembalian', 'Rp ' . number_format($changeAmount, 0, ',', '.'), $columns);
            $raw .= $changeLine . self::LF;
            $previewLines[] = $changeLine;
        }

        $raw .= $sepEq . self::LF;
        $previewLines[] = $sepEq;

        // Footer
        $raw .= self::ESC . "a\x01";
        $thanks = 'Terima Kasih Telah Berbelanja!';
        $raw .= $thanks . self::LF;
        $previewLines[] = $this->centerText($thanks, $columns);

        $footerNote = trim((string) ($setting->thermal_footer_note ?: 'Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.'));
        foreach ($this->wrapLines($footerNote, $columns) as $fLine) {
            $raw .= $fLine . self::LF;
            $previewLines[] = $this->centerText($fLine, $columns);
        }

        // Feed & Potong Kertas
        $raw .= self::LF . self::LF . self::LF . self::LF;
        $raw .= self::GS . "V\x42\x00";

        if ($shouldKickDrawer) {
            $raw .= self::ESC . 'p' . "\x00\x19\xFA";
            $raw .= self::ESC . 'p' . "\x01\x19\xFA";
        }

        return [
            'raw' => $raw,
            'preview' => implode("\n", $previewLines),
            'columns' => $columns,
            'open_drawer' => $shouldKickDrawer,
        ];
    }

    /**
     * Bangun payload test cetak thermal untuk verifikasi printer & laci uang.
     *
     * @return array{raw: string, preview: string, columns: int}
     */
    public function buildTestPrint(StoreSetting $setting, bool $kickDrawer = true): array
    {
        $columns = self::columnsForWidth((int) ($setting->thermal_paper_width ?: 58));
        $sep = str_repeat('=', $columns);

        $raw = self::ESC . '@';
        $preview = [];

        $raw .= self::ESC . "a\x01" . self::ESC . "E\x01";
        $title = $this->cleanText($setting->store_name ?: 'SENTOSA BANGUNAN');
        $raw .= $title . self::LF . self::ESC . "E\x00";
        $preview[] = $this->centerText($title, $columns);

        $sub = 'TEST PRINTER THERMAL POS';
        $raw .= $sub . self::LF;
        $preview[] = $this->centerText($sub, $columns);

        $raw .= self::ESC . "a\x00" . $sep . self::LF;
        $preview[] = $sep;

        $rows = [
            $this->leftRight('Ukuran Kertas', ((int) ($setting->thermal_paper_width ?: 58)) . 'mm (' . $columns . ' kol)', $columns),
            $this->leftRight('Mode Cetak', (string) ($setting->thermal_print_mode ?: 'browser_serial'), $columns),
            $this->leftRight('Waktu Test', now()->format('d/m/Y H:i:s'), $columns),
            $this->leftRight('Status Laci', $kickDrawer ? 'Trigger Buka Laci' : 'Tanpa Trigger', $columns),
        ];

        foreach ($rows as $row) {
            $raw .= $row . self::LF;
            $preview[] = $row;
        }

        $raw .= $sep . self::LF;
        $preview[] = $sep;

        $raw .= self::ESC . "a\x01" . 'Koneksi Printer Thermal Berhasil!' . self::LF;
        $preview[] = $this->centerText('Koneksi Printer Thermal Berhasil!', $columns);

        $raw .= self::LF . self::LF . self::LF;
        $raw .= self::GS . "V\x42\x00";

        if ($kickDrawer) {
            $raw .= self::ESC . 'p' . "\x00\x19\xFA";
            $raw .= self::ESC . 'p' . "\x01\x19\xFA";
        }

        return [
            'raw' => $raw,
            'preview' => implode("\n", $preview),
            'columns' => $columns,
        ];
    }

    /**
     * Kirim raw ESC/POS bytes langsung ke Printer Share Windows (lokal/LAN) tanpa dialog browser.
     *
     * @return array{ok: bool, message: string}
     */
    public function sendToWindowsShare(string $binaryPayload, ?string $target): array
    {
        $target = trim((string) $target);
        if ($target === '') {
            return [
                'ok' => false,
                'message' => 'Nama share printer Windows belum diisi di Pengaturan Toko.',
            ];
        }

        if (preg_match('/[&|;<>`"\'\r\n]/', $target)) {
            return [
                'ok' => false,
                'message' => 'Format target printer tidak valid.',
            ];
        }

        if (!str_starts_with($target, '\\\\') && !preg_match('/^(LPT|COM)\d+:?$/i', $target)) {
            $host = getenv('COMPUTERNAME') ?: 'localhost';
            $target = '\\\\' . $host . '\\' . ltrim($target, '\\');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'escpos_');
        if ($tmpFile === false) {
            return ['ok' => false, 'message' => 'Gagal membuat berkas sementara pencetakan.'];
        }

        try {
            file_put_contents($tmpFile, $binaryPayload);

            if (PHP_OS_FAMILY !== 'Windows') {
                return [
                    'ok' => false,
                    'message' => 'Mode Windows Share hanya berjalan saat server berada di komputer Windows kasir. Gunakan mode WebSerial/WebUSB untuk server online.',
                ];
            }

            $cmd = sprintf('cmd /c copy /b %s %s 2>&1', escapeshellarg($tmpFile), escapeshellarg($target));
            $output = [];
            $exitCode = 1;
            @exec($cmd, $output, $exitCode);

            if ($exitCode !== 0) {
                $detail = trim(implode(' ', $output));
                return [
                    'ok' => false,
                    'message' => 'Gagal mengirim data ke printer "' . $target . '"' . ($detail ? ' (' . $detail . ')' : '. Pastikan printer sudah di-share di Windows.'),
                ];
            }

            return [
                'ok' => true,
                'message' => 'Perintah cetak berhasil dikirim ke printer ' . $target . '.',
            ];
        } finally {
            @unlink($tmpFile);
        }
    }

    private function cleanText(?string $text): string
    {
        $ascii = Str::ascii((string) $text);
        $clean = preg_replace('/[^\x20-\x7E]/', ' ', $ascii) ?? '';

        return trim(preg_replace('/\s+/', ' ', $clean) ?? '');
    }

    /**
     * @return list<string>
     */
    private function wrapLines(?string $text, int $width): array
    {
        $clean = $this->cleanText($text);
        if ($clean === '') {
            return [];
        }

        return explode("\n", wordwrap($clean, $width, "\n", true));
    }

    private function centerText(string $text, int $width): string
    {
        $len = strlen($text);
        if ($len >= $width) {
            return substr($text, 0, $width);
        }

        $padLeft = intdiv($width - $len, 2);

        return str_repeat(' ', $padLeft) . $text;
    }

    private function leftRight(string $left, string $right, int $width): string
    {
        $leftLen = strlen($left);
        $rightLen = strlen($right);

        if ($leftLen + $rightLen + 1 > $width) {
            $maxLeft = max(1, $width - $rightLen - 1);
            $left = substr($left, 0, $maxLeft);
            $leftLen = strlen($left);
        }

        $spaces = max(1, $width - $leftLen - $rightLen);

        return $left . str_repeat(' ', $spaces) . $right;
    }
}
