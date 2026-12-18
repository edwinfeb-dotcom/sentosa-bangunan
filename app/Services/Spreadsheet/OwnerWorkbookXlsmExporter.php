<?php

namespace App\Services\Spreadsheet;

use App\Models\AgentTransaction;
use App\Models\Attendance;
use App\Models\CashLedger;
use App\Models\CashSession;
use App\Models\DailyReport;
use App\Models\EmployeeDebt;
use App\Models\Sale;
use App\Models\User;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Menghasilkan file Excel berformat .xlsm persis template owner (LAPORAN_HARIAN_2026_VBA.xlsm)
 * dengan mempertahankan seluruh makro VBA (xl/vbaProject.bin), drawing, tombol Form Control,
 * style, dan rumus otomatis sambil mengisi seluruh sheet dari data live database Laravel.
 */
class OwnerWorkbookXlsmExporter
{
    private const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const MONTH_NAMES = [
        1 => 'JANUARI',
        2 => 'FEBRUARI',
        3 => 'MARET',
        4 => 'APRIL',
        5 => 'MEI',
        6 => 'JUNI',
        7 => 'JULI',
        8 => 'AGUSTUS',
        9 => 'SEPTEMBER',
        10 => 'OKTOBER',
        11 => 'NOVEMBER',
        12 => 'DESEMBER',
    ];

    /** @var array<int, string> */
    private array $sharedStrings = [];

    /** @var array<string, int> */
    private array $sharedStringMap = [];

    private DOMDocument $ssDom;

    /** Per-sheet index untuk lookup O(1) tanpa scan XPath */
    private ?DOMDocument $activeDom = null;
    private ?DOMElement $activeSheetData = null;
    /** @var array<int, DOMElement> */
    private array $activeRows = [];
    /** @var array<string, DOMElement> */
    private array $activeCells = [];

    public static function templatePath(): string
    {
        return storage_path('app/templates/LAPORAN_HARIAN_VBA_TEMPLATE.xlsm');
    }

    /**
     * Hasilkan response download .xlsm (application/vnd.ms-excel.sheet.macroEnabled.12).
     */
    public function downloadResponse(?int $year = null): BinaryFileResponse
    {
        $targetYear = $year ?: (int) now('Asia/Pontianak')->year;
        $targetYear = max(2020, min(2099, $targetYear));

        $tempPath = $this->generateToTempFile($targetYear);
        $downloadName = "LAPORAN_HARIAN_{$targetYear}_VBA.xlsm";

        return response()->download($tempPath, $downloadName, [
            'Content-Type' => 'application/vnd.ms-excel.sheet.macroEnabled.12',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Bangun file .xlsm ke path output sementara dan kembalikan path tersebut.
     */
    public function generateToTempFile(?int $year = null): string
    {
        $targetYear = $year ?: (int) now('Asia/Pontianak')->year;
        $pkg = PureZipPackage::fromFile(self::templatePath());

        $this->loadSharedStrings($pkg->get('xl/sharedStrings.xml') ?? '');

        $staff = $this->loadStaffRoster();
        $data = $this->collectYearData($targetYear, $staff);

        $this->patchWorkbookXml($pkg);
        $this->removeCalcChain($pkg);
        $this->patchDashboardSheet($pkg, $targetYear);
        $this->patchManagementSheet($pkg, $targetYear, $staff);

        for ($month = 1; $month <= 12; $month++) {
            $sheetEntry = 'xl/worksheets/sheet' . ($month + 3) . '.xml';
            $this->patchMonthlySheet($pkg, $sheetEntry, $targetYear, $month, $staff, $data);
        }

        $this->patchFinancialLedgerSheet($pkg, $targetYear, $data['ledgers']);
        $pkg->set('xl/sharedStrings.xml', $this->saveSharedStrings());

        $tmpDir = storage_path('app/tmp-exports');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        foreach (glob($tmpDir . DIRECTORY_SEPARATOR . '*.xlsm') ?: [] as $oldTmp) {
            if (@filemtime($oldTmp) < time() - 3600) {
                @unlink($oldTmp);
            }
        }
        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'Laporan_Harian_' . $targetYear . '_VBA_' . uniqid() . '.xlsm';
        $pkg->saveTo($outPath);

        return $outPath;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadStaffRoster(): array
    {
        $users = User::where('role', '!=', 'pelanggan')
            ->orderBy('id')
            ->get();

        $roster = [];
        $usedUpperNames = [];

        foreach ($users as $index => $user) {
            $baseName = mb_strtoupper(trim((string) $user->name), 'UTF-8');
            if ($baseName === '') {
                $baseName = 'STAF ' . $user->id;
            }
            $uniqueName = $baseName;
            if (isset($usedUpperNames[$uniqueName])) {
                $uniqueName = $baseName . ' #' . $user->id;
            }
            $usedUpperNames[$uniqueName] = true;

            $roster[] = [
                'user_id' => (int) $user->id,
                'emp_id' => 'KRY-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'upper_name' => $uniqueName,
                'role_label' => DailyReport::roleDisplayName($user->role),
                'daily_salary' => (float) ($user->daily_salary ?? 0),
                'monthly_salary' => (float) ($user->monthly_salary ?? 0),
                'status_karyawan' => strtoupper((string) ($user->employee_category ?: 'KARYAWAN TETAP')),
                'join_date' => $user->join_date ? Carbon::parse($user->join_date)->toDateString() : null,
                'resign_date' => $user->resign_date ? Carbon::parse($user->resign_date)->toDateString() : null,
                'address' => (string) ($user->address ?? ''),
            ];
        }

        return $roster;
    }

    /**
     * @param  array<int, array<string, mixed>>  $staff
     * @return array<string, mixed>
     */
    private function collectYearData(int $year, array $staff): array
    {
        $tz = config('app.timezone', 'Asia/Pontianak');
        $staffByUserId = collect($staff)->keyBy('user_id');

        $reportsByDate = DailyReport::whereYear('date', $year)
            ->orderByDesc('verified_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (DailyReport $r) => Carbon::parse($r->date)->toDateString());

        $salesByDate = Sale::with(['payments', 'items.product'])
            ->where('status', 'completed')
            ->whereYear('created_at', $year)
            ->get()
            ->groupBy(fn (Sale $s) => Carbon::parse($s->created_at)->timezone($tz)->toDateString());

        $sessionsByDate = CashSession::whereYear('start_time', $year)
            ->get()
            ->groupBy(fn (CashSession $cs) => Carbon::parse($cs->start_time)->timezone($tz)->toDateString());

        $ledgers = CashLedger::whereYear('date', $year)
            ->orderBy('date')
            ->orderBy('id')
            ->get();
        $ledgersByDate = $ledgers->groupBy(fn (CashLedger $cl) => Carbon::parse($cl->date)->toDateString());

        $agentByDate = AgentTransaction::whereYear('transaction_date', $year)
            ->get()
            ->groupBy(fn (AgentTransaction $a) => Carbon::parse($a->transaction_date)->toDateString());

        $attendancesByDate = Attendance::whereYear('date', $year)
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Attendance $a) => Carbon::parse($a->date)->toDateString());

        $debtsByDateUser = EmployeeDebt::whereYear('created_at', $year)
            ->get()
            ->groupBy(fn (EmployeeDebt $d) => Carbon::parse($d->created_at)->timezone($tz)->toDateString() . '|' . $d->user_id);

        $days = [];
        $runningSaldo = 0.0;

        $start = Carbon::create($year, 1, 1);
        $end = Carbon::create($year, 12, 31);

        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $dateStr = $cursor->toDateString();

            /** @var Collection<int, DailyReport> $dayReports */
            $dayReports = $reportsByDate->get($dateStr, collect());
            /** @var Collection<int, Sale> $daySales */
            $daySales = $salesByDate->get($dateStr, collect());
            /** @var Collection<int, CashSession> $daySessions */
            $daySessions = $sessionsByDate->get($dateStr, collect());
            /** @var Collection<int, CashLedger> $dayLedgers */
            $dayLedgers = $ledgersByDate->get($dateStr, collect());
            /** @var Collection<int, AgentTransaction> $dayAgents */
            $dayAgents = $agentByDate->get($dateStr, collect());
            /** @var Collection<int, Attendance> $dayAttendances */
            $dayAttendances = $attendancesByDate->get($dateStr, collect());

            $kasirReport = null;
            $notes = [];
            $retaseTotal = 0.0;
            foreach ($dayReports as $rep) {
                $rd = $rep->report_data ?? [];
                if (is_array($rd['laporan_kasir'] ?? null) && $kasirReport === null) {
                    $kasirReport = $rd['laporan_kasir'];
                }
                $retaseTotal += (float) ($rd['retase_pasir_batu'] ?? 0);
                foreach (['piket', 'barang_datang', 'cek_aset', 'ceklis_sore'] as $sec) {
                    $txt = trim((string) ($rd[$sec] ?? ''));
                    if ($txt !== '' && $txt !== '-') {
                        $notes[] = strtoupper($sec) . ': ' . $txt;
                    }
                }
            }

            $posTotal = 0.0;
            $posCashNet = 0.0;
            $posTransfer = 0.0;
            $posBon = 0.0;
            $posMargin = 0.0;

            foreach ($daySales as $sale) {
                $saleTotal = (float) $sale->total_amount;
                $posTotal += $saleTotal;
                $saleHpp = (float) $sale->items->sum(fn ($item) => (float) $item->hpp_total);
                $posMargin += ($saleTotal - $saleHpp);

                $method = $sale->payments->first()?->method ?? 'cash';
                if (in_array($method, ['transfer', 'qris'], true)) {
                    $posTransfer += $saleTotal;
                } elseif (in_array($method, ['customer_debt', 'employee_debt'], true)) {
                    $posBon += $saleTotal;
                } else {
                    $posCashNet += $saleTotal;
                }
            }

            $ledgerIn = (float) $dayLedgers->where('type', 'in')->sum('amount');
            $ledgerOut = (float) $dayLedgers->where('type', 'out')->sum('amount');

            $modalOut = $kasirReport !== null
                ? (float) ($kasirReport['modal_minus_one'] ?? 0)
                : (float) $dayLedgers->where('type', 'out')->filter(fn ($l) => in_array($l->category, ['pembelian_supplier', 'hutang_supplier', 'jit_purchase', 'modal'], true))->sum('amount');

            $operasionalOut = $kasirReport !== null
                ? (float) ($kasirReport['operasional_amount'] ?? 0)
                : (float) $dayLedgers->where('type', 'out')->filter(fn ($l) => !in_array($l->category, ['pembelian_supplier', 'hutang_supplier', 'jit_purchase', 'modal', 'setor', 'retur_penjualan'], true))->sum('amount');

            $setorOut = (float) $dayLedgers->where('type', 'out')->where('category', 'setor')->sum('amount');
            $pelunasanBon = (float) $dayLedgers->where('type', 'in')->where('category', 'pelunasan_bon_pelanggan')->sum('amount');

            $agenAmount = $kasirReport !== null && isset($kasirReport['tarik_tunai_agen'])
                ? (float) $kasirReport['tarik_tunai_agen']
                : (float) $dayAgents->sum('principal_amount');

            $uk = $kasirReport !== null
                ? (float) ($kasirReport['uang_kecil'] ?? 0)
                : (float) $daySessions->sum('opening_balance');
            $ub = $kasirReport !== null
                ? (float) ($kasirReport['uang_besar'] ?? 0)
                : $posCashNet;
            $tf = $kasirReport !== null
                ? (float) ($kasirReport['transfer'] ?? 0)
                : $posTransfer;

            $hasActivity = $dayReports->isNotEmpty()
                || $daySales->isNotEmpty()
                || $dayLedgers->isNotEmpty()
                || $dayAttendances->isNotEmpty()
                || $dayAgents->isNotEmpty();

            if ($hasActivity) {
                $runningSaldo += ($ledgerIn - $ledgerOut);
            }

            $attRows = [];
            $seenAttUsers = [];
            foreach ($dayAttendances as $att) {
                $uid = (int) $att->user_id;
                $staffInfo = $staffByUserId->get($uid);
                if (!$staffInfo) {
                    continue;
                }
                $seenAttUsers[$uid] = true;
                $hok = (float) ($att->hok ?? ($att->status === 'hadir' ? 1.0 : 0.0));
                $bonKey = $dateStr . '|' . $uid;
                $bonAmount = (float) ($debtsByDateUser->get($bonKey, collect())->sum('amount'));
                $baseWage = round($hok * $staffInfo['daily_salary'], 2);
                $otPay = (float) ($att->overtime_pay ?? 0);

                $attRows[] = [
                    'emp_id' => $staffInfo['emp_id'],
                    'upper_name' => $staffInfo['upper_name'],
                    'hok' => $hok,
                    'clock_in' => $this->timeStringToExcelHm($att->clock_in),
                    'clock_out' => $this->timeStringToExcelHm($att->clock_out),
                    'bon' => $bonAmount,
                    'overtime_hours' => (float) ($att->overtime_hours ?? 0),
                    'base_wage' => $baseWage,
                    'total_wage' => $baseWage + $otPay,
                ];
            }

            foreach ($staff as $st) {
                $uid = $st['user_id'];
                if (isset($seenAttUsers[$uid])) {
                    continue;
                }
                $bonAmount = (float) ($debtsByDateUser->get($dateStr . '|' . $uid, collect())->sum('amount'));
                if ($bonAmount > 0) {
                    $attRows[] = [
                        'emp_id' => $st['emp_id'],
                        'upper_name' => $st['upper_name'],
                        'hok' => 0.0,
                        'clock_in' => null,
                        'clock_out' => null,
                        'bon' => $bonAmount,
                        'overtime_hours' => 0.0,
                        'base_wage' => 0.0,
                        'total_wage' => 0.0,
                    ];
                }
            }

            $days[$dateStr] = [
                'has_activity' => $hasActivity,
                'serial' => self::dateToExcelSerial($dateStr),
                'uk' => $uk,
                'ub' => $ub,
                'tf' => $tf,
                'modal' => $modalOut,
                'operasional' => $operasionalOut,
                'agen' => $agenAmount,
                'potongan_k' => $pelunasanBon > 0 ? $pelunasanBon : 0.0,
                'bon_pelanggan' => $posBon,
                'setor' => $setorOut,
                'margin' => $posMargin > 0 ? $posMargin : max(0.0, ($kasirReport !== null ? (float) ($kasirReport['total_kasir'] ?? 0) * 0.15 : 0.0)),
                'kas_in' => $ledgerIn > 0 ? $ledgerIn : ($ub + $tf),
                'kas_out' => $ledgerOut,
                'saldo' => $hasActivity ? $runningSaldo : null,
                'notes' => implode(' | ', array_unique($notes)),
                'retase_total' => $retaseTotal,
                'attendances' => $attRows,
            ];
        }

        return [
            'days' => $days,
            'ledgers' => $ledgers,
        ];
    }

    private function mountSheet(string $xml): void
    {
        $dom = new DOMDocument();
        $dom->loadXML($xml);
        $this->activeDom = $dom;
        $this->activeRows = [];
        $this->activeCells = [];
        $this->activeSheetData = null;

        foreach ($dom->documentElement->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'sheetData') {
                $this->activeSheetData = $child;
                foreach ($child->childNodes as $row) {
                    if ($row instanceof DOMElement && $row->localName === 'row') {
                        $r = (int) $row->getAttribute('r');
                        $this->activeRows[$r] = $row;
                        foreach ($row->childNodes as $c) {
                            if ($c instanceof DOMElement && $c->localName === 'c') {
                                $this->activeCells[$c->getAttribute('r')] = $c;
                            }
                        }
                    }
                }
                break;
            }
        }
    }

    private function saveMountedSheet(): string
    {
        $out = $this->activeDom?->saveXML() ?: '';
        $this->activeDom = null;
        $this->activeSheetData = null;
        $this->activeRows = [];
        $this->activeCells = [];

        return $out;
    }

    private function patchWorkbookXml(PureZipPackage $pkg): void
    {
        $dom = new DOMDocument();
        $dom->loadXML($pkg->get('xl/workbook.xml') ?? '');
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('s', self::MAIN_NS);

        if (($wbView = $xp->query('//s:workbookView')->item(0)) instanceof DOMElement) {
            $wbView->setAttribute('firstSheet', '0');
            $wbView->setAttribute('activeTab', '0');
        }

        if (($calcPr = $xp->query('//s:calcPr')->item(0)) instanceof DOMElement) {
            $calcPr->setAttribute('fullCalcOnLoad', '1');
            $calcPr->setAttribute('forceFullCalc', '1');
        }

        $pkg->set('xl/workbook.xml', $dom->saveXML() ?: '');
    }

    private function removeCalcChain(PureZipPackage $pkg): void
    {
        $pkg->delete('xl/calcChain.xml');

        if (($rels = $pkg->get('xl/_rels/workbook.xml.rels')) !== null) {
            $dom = new DOMDocument();
            $dom->loadXML($rels);
            $xp = new DOMXPath($dom);
            foreach ($xp->query('//*[local-name()="Relationship"][@Target="calcChain.xml"]') as $node) {
                $node->parentNode?->removeChild($node);
            }
            $pkg->set('xl/_rels/workbook.xml.rels', $dom->saveXML() ?: $rels);
        }

        if (($ct = $pkg->get('[Content_Types].xml')) !== null) {
            $dom = new DOMDocument();
            $dom->loadXML($ct);
            $xp = new DOMXPath($dom);
            foreach ($xp->query('//*[local-name()="Override"][@PartName="/xl/calcChain.xml"]') as $node) {
                $node->parentNode?->removeChild($node);
            }
            $pkg->set('[Content_Types].xml', $dom->saveXML() ?: $ct);
        }
    }

    private function patchDashboardSheet(PureZipPackage $pkg, int $year): void
    {
        $xml = $pkg->get('xl/worksheets/sheet1.xml');
        if ($xml === null) {
            return;
        }

        $this->mountSheet($xml);
        $this->setCellString('B3', 'LAPORAN TAHUNAN SENTOSA BANGUNAN ' . $year);

        foreach ($this->activeCells as $c) {
            $fNode = $this->firstChildByName($c, 'f');
            if ($fNode !== null) {
                if ($year !== 2026 && str_contains($fNode->textContent, '2026')) {
                    $fNode->textContent = str_replace('2026', (string) $year, $fNode->textContent);
                }
                $this->removeChildrenByName($c, ['v']);
            }
        }

        $pkg->set('xl/worksheets/sheet1.xml', $this->saveMountedSheet());
    }

    /**
     * @param  array<int, array<string, mixed>>  $staff
     */
    private function patchManagementSheet(PureZipPackage $pkg, int $year, array $staff): void
    {
        $xml = $pkg->get('xl/worksheets/sheet2.xml');
        if ($xml === null) {
            return;
        }

        $this->mountSheet($xml);

        $activeMonth = (int) now('Asia/Pontianak')->month;
        $this->setCellNumber('B3', $activeMonth);
        $this->setCellString('E3', $staff[0]['upper_name'] ?? '');

        if ($year !== 2026) {
            foreach (['CT3', 'E12'] as $ref) {
                if (isset($this->activeCells[$ref]) && ($f = $this->firstChildByName($this->activeCells[$ref], 'f'))) {
                    $f->textContent = str_replace('DATE(2026,', 'DATE(' . $year . ',', $f->textContent);
                }
            }
        }

        foreach ($this->activeRows as $r => $row) {
            if ($r < 2) {
                continue;
            }
            foreach ($row->childNodes as $c) {
                if (!$c instanceof DOMElement || $c->localName !== 'c') {
                    continue;
                }
                if ($this->firstChildByName($c, 'f') !== null) {
                    $this->removeChildrenByName($c, ['v']);
                    continue;
                }
                $col = preg_replace('/\d+/', '', $c->getAttribute('r'));
                $clearRoster = $r >= 173 && $r <= 272 && $this->colBetween($col, 'A', 'W');
                $clearRates = $r >= 278 && $r <= 777 && $this->colBetween($col, 'A', 'Q');
                $clearAux = ($this->colBetween($col, 'AI', 'BE') || $this->colBetween($col, 'CR', 'CS') || $col === 'DK' || $this->colBetween($col, 'EF', 'EQ'))
                    && ($col !== 'DK' || ($r >= 2 && $r <= 101));

                if ($clearRoster || $clearRates || $clearAux) {
                    $this->clearCell($c);
                }
            }
        }

        $janFirstSerial = self::dateToExcelSerial($year . '-01-01');
        foreach (array_slice($staff, 0, 100) as $idx => $st) {
            $rRoster = 173 + $idx;
            $rRate = 278 + $idx;
            $joinSerial = $st['join_date'] ? self::dateToExcelSerial($st['join_date']) : $janFirstSerial;

            $this->setCellNumber('A' . $rRoster, $idx + 1);
            $this->setCellString('B' . $rRoster, $st['upper_name']);
            $this->setCellNumber('C' . $rRoster, $st['monthly_salary']);
            $this->setCellNumber('D' . $rRoster, 20);
            $this->setCellNumber('E' . $rRoster, $st['daily_salary']);
            $this->setCellNumber('F' . $rRoster, 0);
            $this->setCellNumber('G' . $rRoster, 0.3125);
            $this->setCellNumber('H' . $rRoster, 0);
            $this->setCellNumber('I' . $rRoster, 0.291666666666667);
            $this->setCellNumber('J' . $rRoster, 0);
            $this->setCellNumber('K' . $rRoster, 0);
            $this->setCellNumber('L' . $rRoster, 0);
            $this->setCellNumber('M' . $rRoster, 0);
            $this->setCellNumber('N' . $rRoster, 0);
            $this->setCellString('O' . $rRoster, $st['status_karyawan']);
            $this->setCellNumber('P' . $rRoster, $joinSerial);
            if ($st['resign_date']) {
                $this->setCellNumber('R' . $rRoster, self::dateToExcelSerial($st['resign_date']));
            }
            $this->setCellString('T' . $rRoster, $st['emp_id']);
            $this->setCellString('U' . $rRoster, $st['role_label']);
            if ($st['address'] !== '') {
                $this->setCellString('V' . $rRoster, $st['address']);
            }
            $this->setCellNumber('W' . $rRoster, $joinSerial);

            $this->setCellString('DK' . (2 + $idx), $st['upper_name']);

            $this->setCellNumber('A' . $rRate, $idx + 1);
            $this->setCellNumber('B' . $rRate, $joinSerial);
            $this->setCellString('C' . $rRate, $st['emp_id']);
            $this->setCellString('D' . $rRate, $st['upper_name']);
            $this->setCellString('E' . $rRate, $st['status_karyawan']);
            $this->setCellNumber('F' . $rRate, $st['monthly_salary']);
            $this->setCellNumber('G' . $rRate, 20);
            $this->setCellNumber('H' . $rRate, $st['daily_salary']);
            $this->setCellNumber('I' . $rRate, 0);
            $this->setCellNumber('J' . $rRate, 0.3125);
            $this->setCellNumber('K' . $rRate, 0);
            $this->setCellNumber('L' . $rRate, 0.291666666666667);
        }

        $yearDays = Carbon::create($year, 1, 1)->isLeapYear() ? 366 : 365;
        for ($d = 0; $d < 365; $d++) {
            if ($d < $yearDays) {
                $this->setCellNumber('DN' . (2 + $d), $janFirstSerial + $d);
            }
        }

        $pkg->set('xl/worksheets/sheet2.xml', $this->saveMountedSheet());
    }

    /**
     * @param  array<int, array<string, mixed>>  $staff
     * @param  array<string, mixed>  $data
     */
    private function patchMonthlySheet(PureZipPackage $pkg, string $entryName, int $year, int $month, array $staff, array $data): void
    {
        $xml = $pkg->get($entryName);
        if ($xml === null) {
            return;
        }

        $this->mountSheet($xml);

        $this->setCellString('B1', 'LAPORAN HARIAN ' . self::MONTH_NAMES[$month] . ' ' . $year);

        $empHeaderCols = $month <= 7
            ? ['G', 'I', 'K', 'M', 'O', 'Q', 'S', 'U', 'W', 'Y', 'AA', 'AC']
            : ['G', 'I', 'K', 'M', 'O', 'Q', 'S', 'U', 'W', 'Y', 'AA', 'AC', 'AE', 'AG', 'AI'];

        foreach ($empHeaderCols as $slotIdx => $col) {
            if (isset($staff[$slotIdx])) {
                $this->setCellString($col . '3', $staff[$slotIdx]['upper_name']);
            } elseif (isset($this->activeCells[$col . '3'])) {
                $this->clearCell($this->activeCells[$col . '3']);
            }
        }

        foreach ($this->activeRows as $r => $row) {
            if ($r >= 5 && $r <= 36) {
                foreach ($row->childNodes as $c) {
                    if ($c instanceof DOMElement && $c->localName === 'c' && $this->firstChildByName($c, 'f') !== null) {
                        $this->removeChildrenByName($c, ['v']);
                    }
                }
                continue;
            }

            if ($r >= 105 && $r <= 135) {
                foreach ($row->childNodes as $c) {
                    if (!$c instanceof DOMElement || $c->localName !== 'c') {
                        continue;
                    }
                    $col = preg_replace('/\d+/', '', $c->getAttribute('r'));
                    if ($this->firstChildByName($c, 'f') !== null && $this->colBetween($col, 'A', 'U')) {
                        $this->removeChildrenByName($c, ['v']);
                        continue;
                    }
                    if ($this->colBetween($col, 'B', 'U') || $col === 'AU') {
                        $this->clearCell($c);
                    } elseif ($this->colBetween($col, 'W', 'AQ')) {
                        $this->clearCell($c, true);
                    }
                }
                continue;
            }

            if (($r >= 136 && $r <= 725) || ($r >= 800 && $r <= 1767)) {
                foreach ($row->childNodes as $c) {
                    if (!$c instanceof DOMElement || $c->localName !== 'c') {
                        continue;
                    }
                    $col = preg_replace('/\d+/', '', $c->getAttribute('r'));
                    if ($this->colBetween($col, 'W', 'AQ')) {
                        $this->clearCell($c, true);
                    }
                }
            }
        }

        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;
        for ($d = 1; $d <= 31; $d++) {
            $summaryRow = 4 + $d;
            $inputRow = 104 + $d;

            if ($d > $daysInMonth) {
                if (isset($this->activeCells['B' . $summaryRow])) {
                    $this->clearCell($this->activeCells['B' . $summaryRow]);
                }
                continue;
            }

            $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
            $dayInfo = $data['days'][$dateStr] ?? null;
            $serial = $dayInfo['serial'] ?? self::dateToExcelSerial($dateStr);

            $this->setCellNumber('B' . $summaryRow, $serial);
            $this->setCellNumber('B' . $inputRow, $serial);

            if (!$dayInfo || !$dayInfo['has_activity']) {
                continue;
            }

            $this->setCellString('D' . $inputRow, 'SELESAI');
            $this->setCellNumber('E' . $inputRow, $dayInfo['uk']);
            $this->setCellNumber('F' . $inputRow, $dayInfo['ub']);
            $this->setCellNumber('G' . $inputRow, $dayInfo['tf']);
            $this->setCellNumber('H' . $inputRow, $dayInfo['modal']);
            $this->setCellNumber('I' . $inputRow, $dayInfo['operasional']);
            $this->setCellNumber('J' . $inputRow, $dayInfo['agen']);
            $this->setCellNumber('K' . $inputRow, $dayInfo['potongan_k']);
            $this->setCellNumber('L' . $inputRow, $dayInfo['bon_pelanggan']);
            $this->setCellNumber('M' . $inputRow, $dayInfo['setor']);
            $this->setCellNumber('N' . $inputRow, $dayInfo['margin']);
            $this->setCellNumber('Q' . $inputRow, $dayInfo['kas_in']);
            $this->setCellNumber('R' . $inputRow, $dayInfo['kas_out']);
            $this->setCellNumber('S' . $inputRow, (float) ($dayInfo['saldo'] ?? 0));
            if ($dayInfo['notes'] !== '') {
                $this->setCellString('T' . $inputRow, $dayInfo['notes']);
            }

            $primaryStart = 106 + ($d - 1) * 20;
            $overflowStart = 800 + ($d - 1) * 30;
            foreach ($dayInfo['attendances'] as $attIdx => $att) {
                if ($attIdx < 20) {
                    $rAtt = $primaryStart + $attIdx;
                } elseif ($attIdx < 50) {
                    $rAtt = $overflowStart + ($attIdx - 20);
                } else {
                    break;
                }

                $this->setCellNumber('W' . $rAtt, $serial);
                $this->setCellString('X' . $rAtt, $att['upper_name']);
                $this->setCellNumber('Y' . $rAtt, $att['hok']);
                if ($att['clock_in'] !== null) {
                    $this->setCellNumber('Z' . $rAtt, $att['clock_in']);
                }
                if ($att['clock_out'] !== null) {
                    $this->setCellNumber('AA' . $rAtt, $att['clock_out']);
                }
                $this->setCellNumber('AB' . $rAtt, $att['bon']);
                $this->setCellNumber('AG' . $rAtt, $att['overtime_hours']);
                $this->setCellNumber('AH' . $rAtt, $att['base_wage']);
                $this->setCellNumber('AL' . $rAtt, $att['total_wage']);
                $this->setCellString('AQ' . $rAtt, $att['emp_id']);
            }
        }

        $pkg->set($entryName, $this->saveMountedSheet());
    }

    /**
     * @param  Collection<int, CashLedger>  $ledgers
     */
    private function patchFinancialLedgerSheet(PureZipPackage $pkg, int $year, Collection $ledgers): void
    {
        $xml = $pkg->get('xl/worksheets/sheet16.xml');
        if ($xml === null) {
            return;
        }

        $this->mountSheet($xml);
        $this->setCellString('B2', 'LAPORAN KEUANGAN ' . $year);

        if (!$this->activeSheetData || !$this->activeDom) {
            return;
        }

        foreach ($this->activeRows as $r => $rowNode) {
            if ($r >= 5) {
                $this->activeSheetData->removeChild($rowNode);
                unset($this->activeRows[$r]);
            }
        }

        $lastRow = max(5, 4 + $ledgers->count());
        $this->setCellFormula('F4', 'SUM(F5:F' . $lastRow . ')', '28');
        $this->setCellFormula('G4', 'SUM(G5:G' . $lastRow . ')', '28');
        $this->setCellFormula('H4', 'G4-F4', '29');

        $runningSaldo = 0.0;
        $lastMonthRendered = null;
        $rIdx = 5;

        foreach ($ledgers as $i => $entry) {
            $date = Carbon::parse($entry->date);
            $monthNum = (int) $date->month;
            $amount = (float) $entry->amount;
            $isOut = $entry->type === 'out';
            $runningSaldo += $isOut ? -$amount : $amount;

            $rowEl = $this->activeDom->createElementNS(self::MAIN_NS, 'row');
            $rowEl->setAttribute('r', (string) $rIdx);
            $rowEl->setAttribute('spans', '2:8');
            $this->activeSheetData->appendChild($rowEl);

            $monthOrNo = $monthNum !== $lastMonthRendered ? self::MONTH_NAMES[$monthNum] : (string) ($i + 1);
            $lastMonthRendered = $monthNum;

            $this->appendStyledStringCell($this->activeDom, $rowEl, 'B' . $rIdx, $monthOrNo, '211');
            $this->appendStyledNumberCell($this->activeDom, $rowEl, 'C' . $rIdx, self::dateToExcelSerial($date->toDateString()), '30');
            $this->appendStyledStringCell($this->activeDom, $rowEl, 'D' . $rIdx, (string) ($entry->description ?: ($entry->category ?: '-')), '31');
            $this->appendStyledStringCell($this->activeDom, $rowEl, 'E' . $rIdx, $isOut ? 'P' : 'M', '31');

            if ($isOut) {
                $this->appendStyledNumberCell($this->activeDom, $rowEl, 'F' . $rIdx, $amount, '22');
            } else {
                $this->appendStyledNumberCell($this->activeDom, $rowEl, 'G' . $rIdx, $amount, '22');
            }
            $this->appendStyledNumberCell($this->activeDom, $rowEl, 'H' . $rIdx, $runningSaldo, '32');

            $rIdx++;
        }

        $xp = new DOMXPath($this->activeDom);
        $xp->registerNamespace('s', self::MAIN_NS);
        if (($dim = $xp->query('//s:dimension')->item(0)) instanceof DOMElement) {
            $dim->setAttribute('ref', 'A1:L' . max(10, $lastRow + 2));
        }

        $pkg->set('xl/worksheets/sheet16.xml', $this->saveMountedSheet());
    }

    private function loadSharedStrings(string $xml): void
    {
        $this->sharedStrings = [];
        $this->sharedStringMap = [];

        $this->ssDom = new DOMDocument();
        $this->ssDom->loadXML($xml);
        $xp = new DOMXPath($this->ssDom);
        $xp->registerNamespace('s', self::MAIN_NS);

        foreach ($xp->query('//s:sst/s:si') as $idx => $si) {
            $text = $si->textContent;
            $this->sharedStrings[] = $text;
            if (!isset($this->sharedStringMap[$text])) {
                $this->sharedStringMap[$text] = $idx;
            }
        }
    }

    private function internString(string $value): int
    {
        if (isset($this->sharedStringMap[$value])) {
            return $this->sharedStringMap[$value];
        }

        $idx = count($this->sharedStrings);
        $this->sharedStrings[] = $value;
        $this->sharedStringMap[$value] = $idx;

        $sst = $this->ssDom->documentElement;
        $si = $this->ssDom->createElementNS(self::MAIN_NS, 'si');
        $t = $this->ssDom->createElementNS(self::MAIN_NS, 't');
        $t->setAttribute('xml:space', 'preserve');
        $t->appendChild($this->ssDom->createTextNode($value));
        $si->appendChild($t);
        $sst?->appendChild($si);

        return $idx;
    }

    private function saveSharedStrings(): string
    {
        $sst = $this->ssDom->documentElement;
        if ($sst) {
            $sst->setAttribute('uniqueCount', (string) count($this->sharedStrings));
            $currentCount = (int) $sst->getAttribute('count');
            $sst->setAttribute('count', (string) max($currentCount, count($this->sharedStrings)));
        }

        return $this->ssDom->saveXML() ?: '';
    }

    private function ensureCell(string $ref): DOMElement
    {
        if (isset($this->activeCells[$ref])) {
            return $this->activeCells[$ref];
        }

        $rowNum = (int) preg_replace('/^[A-Z]+/', '', $ref);
        if (!$this->activeDom || !$this->activeSheetData) {
            throw new \RuntimeException('No active worksheet mounted.');
        }

        if (!isset($this->activeRows[$rowNum])) {
            $rowEl = $this->activeDom->createElementNS(self::MAIN_NS, 'row');
            $rowEl->setAttribute('r', (string) $rowNum);
            $inserted = false;
            foreach ($this->activeRows as $existingR => $sibling) {
                if ($existingR > $rowNum) {
                    $this->activeSheetData->insertBefore($rowEl, $sibling);
                    $inserted = true;
                    break;
                }
            }
            if (!$inserted) {
                $this->activeSheetData->appendChild($rowEl);
            }
            $this->activeRows[$rowNum] = $rowEl;
            ksort($this->activeRows);
        } else {
            $rowEl = $this->activeRows[$rowNum];
        }

        $cellEl = $this->activeDom->createElementNS(self::MAIN_NS, 'c');
        $cellEl->setAttribute('r', $ref);
        $targetColIdx = self::colToIndex(preg_replace('/\d+/', '', $ref));

        $inserted = false;
        foreach ($rowEl->childNodes as $sibling) {
            if ($sibling instanceof DOMElement && $sibling->localName === 'c') {
                $sibColIdx = self::colToIndex(preg_replace('/\d+/', '', $sibling->getAttribute('r')));
                if ($sibColIdx > $targetColIdx) {
                    $rowEl->insertBefore($cellEl, $sibling);
                    $inserted = true;
                    break;
                }
            }
        }
        if (!$inserted) {
            $rowEl->appendChild($cellEl);
        }

        $this->activeCells[$ref] = $cellEl;

        return $cellEl;
    }

    private function setCellString(string $ref, string $value): void
    {
        $cell = $this->ensureCell($ref);
        $this->removeChildrenByName($cell, ['f', 'v', 'is']);
        $cell->setAttribute('t', 's');

        $v = $this->activeDom->createElementNS(self::MAIN_NS, 'v', (string) $this->internString($value));
        $cell->appendChild($v);
    }

    private function setCellNumber(string $ref, float|int $value): void
    {
        $cell = $this->ensureCell($ref);
        $this->removeChildrenByName($cell, ['f', 'v', 'is']);
        $cell->removeAttribute('t');

        $numStr = is_int($value) ? (string) $value : rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
        if ($numStr === '' || $numStr === '-0') {
            $numStr = '0';
        }
        $v = $this->activeDom->createElementNS(self::MAIN_NS, 'v', $numStr);
        $cell->appendChild($v);
    }

    private function setCellFormula(string $ref, string $formula, ?string $style = null): void
    {
        $cell = $this->ensureCell($ref);
        $this->removeChildrenByName($cell, ['f', 'v', 'is']);
        $cell->removeAttribute('t');
        if ($style !== null && !$cell->hasAttribute('s')) {
            $cell->setAttribute('s', $style);
        }

        $f = $this->activeDom->createElementNS(self::MAIN_NS, 'f');
        $f->appendChild($this->activeDom->createTextNode($formula));
        $cell->appendChild($f);
    }

    private function clearCell(DOMElement $cell, bool $dropFormulaToo = false): void
    {
        $this->removeChildrenByName($cell, $dropFormulaToo ? ['f', 'v', 'is'] : ['v', 'is']);
        $cell->removeAttribute('t');
    }

    private function firstChildByName(DOMElement $parent, string $localName): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                return $child;
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $names
     */
    private function removeChildrenByName(DOMElement $parent, array $names): void
    {
        $remove = [];
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && in_array($child->localName, $names, true)) {
                $remove[] = $child;
            }
        }
        foreach ($remove as $node) {
            $parent->removeChild($node);
        }
    }

    private function appendStyledStringCell(DOMDocument $dom, DOMElement $rowEl, string $ref, string $value, string $style): void
    {
        $c = $dom->createElementNS(self::MAIN_NS, 'c');
        $c->setAttribute('r', $ref);
        $c->setAttribute('s', $style);
        $c->setAttribute('t', 's');
        $c->appendChild($dom->createElementNS(self::MAIN_NS, 'v', (string) $this->internString($value)));
        $rowEl->appendChild($c);
    }

    private function appendStyledNumberCell(DOMDocument $dom, DOMElement $rowEl, string $ref, float|int $value, string $style): void
    {
        $c = $dom->createElementNS(self::MAIN_NS, 'c');
        $c->setAttribute('r', $ref);
        $c->setAttribute('s', $style);
        $numStr = is_int($value) ? (string) $value : rtrim(rtrim(sprintf('%.2F', $value), '0'), '.');
        if ($numStr === '' || $numStr === '-0') {
            $numStr = '0';
        }
        $c->appendChild($dom->createElementNS(self::MAIN_NS, 'v', $numStr));
        $rowEl->appendChild($c);
    }

    private function colBetween(string $col, string $from, string $to): bool
    {
        $idx = self::colToIndex($col);

        return $idx >= self::colToIndex($from) && $idx <= self::colToIndex($to);
    }

    private static function colToIndex(string $col): int
    {
        $col = strtoupper($col);
        $val = 0;
        for ($i = 0; $i < strlen($col); $i++) {
            $val = $val * 26 + (ord($col[$i]) - 64);
        }

        return $val;
    }

    public static function dateToExcelSerial(string $dateStr): int
    {
        $dt = Carbon::createFromFormat('Y-m-d', substr($dateStr, 0, 10), 'UTC')->startOfDay();
        $epoch = Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC');

        return (int) $epoch->diffInDays($dt);
    }

    /**
     * Format jam HH:MM:SS menjadi desimal HH.MM khas sheet VBA owner (contoh: 07:30 -> 7.3).
     */
    private function timeStringToExcelHm(?string $timeStr): ?float
    {
        if (!$timeStr || !preg_match('/^(\d{1,2}):(\d{2})/', trim($timeStr), $m)) {
            return null;
        }

        return (float) sprintf('%d.%02d', (int) $m[1], (int) $m[2]);
    }
}
