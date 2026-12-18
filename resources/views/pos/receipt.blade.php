@extends('layouts.app')

@section('title', 'Nota & Struk Pembayaran')

@section('content')
@php
    $methodRaw = $sale->payments->first()?->method ?? '-';
    $methodLabel = \App\Models\Payment::methodLabel($methodRaw);
    $paidAmt = (float) ($sale->payments->first()?->amount ?? 0);
    $notaRecipient = $sale->customer?->name ?: ($sale->customer_name ?: 'Umum');
    $notaPhone = $sale->customer?->phone ?? null;
    $totalDiscount = (float) ($sale->discount_amount ?? 0) + (float) ($sale->manual_discount ?? 0);

    $notaRows = [];
    foreach ($sale->items as $it) {
        $notaRows[] = [
            'qty' => $it->qty . ' ' . ($it->unit_label ?? $it->product?->unit ?? ''),
            'name' => $it->product?->name ?? $it->manual_name ?? 'Produk Terhapus',
            'price' => number_format((float) $it->price_snapshot, 0, ',', '.'),
            'subtotal' => number_format((float) $it->subtotal, 0, ',', '.'),
            'is_discount' => false,
        ];
    }
    if ($totalDiscount > 0) {
        $notaRows[] = [
            'qty' => '-',
            'name' => 'Potongan / Diskon' . ($sale->discount_note ? ' (' . $sale->discount_note . ')' : ''),
            'price' => '-',
            'subtotal' => '-' . number_format($totalDiscount, 0, ',', '.'),
            'is_discount' => true,
        ];
    }
    $minRows = 15;
    $emptyRowCount = max(0, $minRows - count($notaRows));
@endphp

<div x-data="{ receiptMode: 'nota', inkColor: 'blue' }">
    <!-- Bar Kontrol (Tidak Ikut Tercetak) -->
    <div class="d-print-none mx-auto mb-3" style="max-width: 720px;">
        <div class="card">
            <div class="card-body p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Pilih Format Nota">
                        <button type="button"
                                class="btn"
                                :class="receiptMode === 'nota' ? 'btn-primary' : 'btn-light border'"
                                @click="receiptMode = 'nota'">
                            <i class="ph ph-note-pencil"></i> Nota Resmi (Tulisan Tangan)
                        </button>
                        <button type="button"
                                class="btn"
                                :class="receiptMode === 'struk' ? 'btn-dark' : 'btn-light border'"
                                @click="receiptMode = 'struk'">
                            <i class="ph ph-receipt"></i> Struk Ringkas &amp; Thermal
                        </button>
                    </div>

                    <div class="sb-toolbar-group">
                        <a href="{{ route('pos.index') }}" class="btn btn-light border btn-sm">
                            <i class="ph ph-arrow-left"></i> Kembali ke POS
                        </a>
                        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm px-3">
                            <i class="ph ph-printer"></i> Cetak Nota / PDF
                        </button>
                    </div>
                </div>

                <div x-show="receiptMode === 'nota'" class="mt-2 pt-2 border-top">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="small text-muted fw-semibold"><i class="ph ph-pen-nib text-accent me-1"></i>Warna Tinta Pena Nota:</span>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Pilih Warna Tinta">
                            <button type="button"
                                    class="btn"
                                    :class="inkColor === 'blue' ? 'btn-outline-primary active' : 'btn-light border'"
                                    @click="inkColor = 'blue'">
                                Tinta Biru
                            </button>
                            <button type="button"
                                    class="btn"
                                    :class="inkColor === 'black' ? 'btn-outline-dark active' : 'btn-light border'"
                                    @click="inkColor = 'black'">
                                Tinta Hitam
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODE 1: NOTA RESMI SENTOSA BANGUNAN (DESAIN NOTA FISIK + ISI TULISAN TANGAN) -->
    <div x-show="receiptMode === 'nota'" :class="{ 'd-print-none': receiptMode !== 'nota' }">
        <div class="sb-nota-sheet mb-4" :class="inkColor === 'black' ? 'sb-nota-ink-black' : ''">
            @if($sale->status === 'cancelled')
                <div class="sb-nota-cancelled-stamp">DIBATALKAN / RETUR</div>
            @endif

            <!-- Baris Header: Logo + Nama Toko (Kiri) & Tanggal / Tuan / Toko (Kanan) -->
            <div class="row g-2 align-items-start mb-2">
                <div class="col-sm-7">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ asset('images/logo.png?v=2') }}" alt="Logo Sentosa Bangunan" style="height: 54px; width: auto; object-fit: contain;" class="flex-shrink-0">
                        <div class="sb-nota-brand-title">
                            SENTOSA<br>BANGUNAN
                        </div>
                    </div>
                </div>
                <div class="col-sm-5 pt-1" style="font-size: 0.84rem;">
                    <div class="d-flex align-items-end gap-1 mb-1">
                        <span class="fw-bold text-nowrap">TANGGAL,</span>
                        <span class="sb-nota-dotted flex-grow-1 sb-handwriting tabular-nums" style="font-size: 0.96rem;">
                            {{ $sale->created_at->format('d / m / Y') }}
                        </span>
                    </div>
                    <div class="d-flex align-items-end gap-1 mb-1">
                        <span class="fw-bold text-nowrap" style="font-size: 0.72rem; line-height: 1.05; border-bottom: 1px solid #18181b;">TUAN<br>TOKO</span>
                        <span class="sb-nota-dotted flex-grow-1 sb-handwriting" style="font-size: 1rem;">
                            {{ $notaRecipient }}
                        </span>
                    </div>
                    <div class="d-flex align-items-end">
                        <span class="sb-nota-dotted w-100 sb-handwriting" style="font-size: 0.86rem; min-height: 1.15rem;">
                            {{ $notaPhone ? 'Telp/WA: ' . $notaPhone : '' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Alamat & Kontak Resmi Toko -->
            <div class="text-center mb-2" style="font-size: 0.78rem; line-height: 1.3; font-family: 'Plus Jakarta Sans', sans-serif;">
                <div class="fw-semibold text-dark">
                    {{ $storeSetting->store_address ?: 'Km. 6 Ngabang, Dusun Ampar Saga 1, RT : 001 / RW. 001, Desa Amboyo Inti, Kecamatan Ngabang, Kabupaten Landak' }}
                </div>
                <div class="d-flex flex-wrap justify-content-center align-items-center gap-3 mt-1">
                    <span>Telepon : <strong class="tabular-nums">{{ $storeSetting->store_phone ?: '0852 4503 4116' }}</strong></span>
                    <span class="d-inline-flex align-items-center gap-1">
                        Find us :
                        <i class="ph-fill ph-instagram-logo"></i>
                        <i class="ph-fill ph-facebook-logo"></i>
                        <i class="ph-fill ph-tiktok-logo"></i>
                        <i class="ph-fill ph-storefront"></i>
                        <span>: <strong>Sentosa_Bangunan</strong></span>
                    </span>
                </div>
            </div>

            <!-- Nomor Nota & Status Serah Barang -->
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-2">
                <div class="d-flex align-items-end gap-2 flex-grow-1" style="max-width: 340px;">
                    <span class="fw-bold" style="font-size: 0.92rem; letter-spacing: 0.02em;">NOTA No.</span>
                    <span class="sb-nota-dotted flex-grow-1 sb-handwriting tabular-nums" style="font-size: 1rem;">
                        {{ $sale->invoice_number }}
                    </span>
                </div>
                <div class="small text-end" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 0.72rem;">
                    <span class="badge bg-light text-dark border">Serah: {{ $sale->deliveryStatusLabel() }}</span>
                    @if($sale->project)
                        <span class="badge bg-light text-dark border ms-1">Project: {{ $sale->project->name }} ({{ $sale->project_sub_activity ?: 'UMUM' }})</span>
                    @endif
                </div>
            </div>

            <!-- Tabel Pill-Row 15 Baris + Watermark Samar -->
            <div class="sb-nota-grid-wrap mb-2">
                <div class="sb-nota-watermark" aria-hidden="true">
                    <svg viewBox="0 0 320 220" width="290" height="200" fill="none" stroke="#a16207" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="24" y="40" width="58" height="72" rx="8"/>
                        <path d="M24 60h58M53 20v20"/>
                        <path d="M135 28v165M126 42h18"/>
                        <path d="M210 34l68 38-18 32-68-38z"/>
                        <path d="M238 88l-46 95"/>
                        <circle cx="105" cy="145" r="24"/>
                    </svg>
                </div>

                <!-- Header Tabel -->
                <div class="sb-nota-pill-row sb-nota-pill-head">
                    <div class="sb-nota-pill-cell">QTY</div>
                    <div class="sb-nota-pill-cell">NAMA BARANG</div>
                    <div class="sb-nota-pill-cell">HARGA</div>
                    <div class="sb-nota-pill-cell">JUMLAH</div>
                </div>

                <!-- Baris Data Terisi (Gaya Tulisan Tangan) -->
                @foreach($notaRows as $row)
                <div class="sb-nota-pill-row">
                    <div class="sb-nota-pill-cell justify-content-center">
                        <span class="sb-handwriting tabular-nums text-center {{ $row['is_discount'] ? 'text-danger' : '' }}">{{ $row['qty'] }}</span>
                    </div>
                    <div class="sb-nota-pill-cell">
                        <span class="sb-handwriting {{ $row['is_discount'] ? 'text-danger' : '' }}">{{ $row['name'] }}</span>
                    </div>
                    <div class="sb-nota-pill-cell justify-content-end">
                        <span class="sb-handwriting tabular-nums {{ $row['is_discount'] ? 'text-danger' : '' }}">{{ $row['price'] }}</span>
                    </div>
                    <div class="sb-nota-pill-cell justify-content-end">
                        <span class="sb-handwriting tabular-nums {{ $row['is_discount'] ? 'text-danger' : '' }}">{{ $row['subtotal'] }}</span>
                    </div>
                </div>
                @endforeach

                <!-- Baris Kosong Pelengkap (Hingga 15 Baris) -->
                @for($emptyIdx = 0; $emptyIdx < $emptyRowCount; $emptyIdx++)
                <div class="sb-nota-pill-row" aria-hidden="true">
                    <div class="sb-nota-pill-cell"></div>
                    <div class="sb-nota-pill-cell"></div>
                    <div class="sb-nota-pill-cell"></div>
                    <div class="sb-nota-pill-cell"></div>
                </div>
                @endfor
            </div>

            <!-- Subtotal (Rp.) -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="small text-muted" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 0.74rem;">
                    <span>Bayar: <strong>{{ $methodLabel }}</strong></span>
                    <span class="ms-2 tabular-nums">Diterima: <strong>Rp {{ number_format($paidAmt, 0, ',', '.') }}</strong></span>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <span class="fw-bold" style="font-size: 0.96rem; font-family: 'Plus Jakarta Sans', sans-serif;">Subtotal (Rp.) :</span>
                    <div class="sb-nota-subtotal-box">
                        <span class="sb-handwriting tabular-nums" style="font-size: 1.18rem;">
                            Rp {{ number_format($sale->total_amount, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Tanda Terima, Kotak Peringatan Merah, Hormat Kami -->
            <div class="row g-2 align-items-end pt-1">
                <div class="col-3 text-center">
                    <div style="font-size: 0.88rem;">Tanda Terima,</div>
                    <div class="mt-4 pt-1 sb-handwriting small" style="min-height: 1.2rem; font-size: 0.88rem;">
                        {{ $notaRecipient !== 'Umum' ? $notaRecipient : '' }}
                    </div>
                </div>
                <div class="col-6">
                    <div class="sb-nota-warning-box">
                        <div class="fw-bold" style="font-size: 0.62rem; font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: 0.02em;">
                            BARANG - BARANG YANG SUDAH<br>
                            DIBELI TIDAK DAPAT<br>
                            DITUKAR/DIKEMBALIKAN
                        </div>
                        <div class="fst-italic fw-bold mt-1" style="font-size: 0.92rem;">Selamat Berbelanja</div>
                        <div class="fw-bold" style="font-size: 0.82rem; font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: 0.04em;">TERIMA KASIH</div>
                    </div>
                </div>
                <div class="col-3 text-center">
                    <div style="font-size: 0.88rem;">Hormat Kami,</div>
                    <div class="mt-4 pt-1 sb-handwriting small" style="min-height: 1.2rem; font-size: 0.88rem;">
                        {{ $sale->cashier?->name ?? 'Kasir' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODE 2: STRUK RINGKAS & PANEL PRINTER THERMAL -->
    <div class="row justify-content-center" x-show="receiptMode === 'struk'" :class="{ 'd-print-none': receiptMode !== 'struk' }">
        <div class="col-md-5">
            <div class="card">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <img src="{{ asset('images/logo.png?v=2') }}" alt="Logo Sentosa" style="height: 52px; object-fit: contain;" class="mb-2">
                        <h5 class="fw-bold mb-1">{{ $storeSetting->store_name }}</h5>
                        <small class="text-muted d-block">{{ $storeSetting->store_address }}</small>
                        @if($storeSetting->store_phone)
                            <small class="text-muted d-block">Telp/WA: {{ $storeSetting->store_phone }}</small>
                        @endif
                        @if($sale->status === 'cancelled')
                            <div class="mt-2">
                                <span class="badge bg-danger text-white">STRUK DIBATALKAN / RETUR</span>
                            </div>
                        @endif
                        <hr>
                    </div>

                    <div class="d-flex justify-content-between mb-1 small">
                        <span>No. Invoice:</span>
                        <span class="fw-semibold font-monospace">{{ $sale->invoice_number }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1 small">
                        <span>Tanggal:</span>
                        <span>{{ $sale->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1 small">
                        <span>Kasir:</span>
                        <span>{{ $sale->cashier?->name ?? '-' }}</span>
                    </div>
                    @if($notaRecipient !== 'Umum')
                    <div class="d-flex justify-content-between mb-3 small">
                        <span>Pelanggan:</span>
                        <span class="fw-semibold">{{ $notaRecipient }}</span>
                    </div>
                    @else
                    <div class="mb-3"></div>
                    @endif

                    <hr style="border-style: dashed;">

                    @foreach($sale->items as $item)
                    <div class="mb-2">
                        <div class="fw-medium">{{ $item->product?->name ?? $item->manual_name ?? 'Produk Terhapus' }}</div>
                        <div class="d-flex justify-content-between text-muted tabular-nums">
                            <small>{{ $item->qty }} {{ $item->unit_label ?? $item->product?->unit ?? '' }} x Rp {{ number_format($item->price_snapshot, 0, ',', '.') }}</small>
                            <small>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</small>
                        </div>
                    </div>
                    @endforeach

                    <hr style="border-style: dashed;">

                    @if((float) ($sale->discount_amount ?? 0) > 0)
                    <div class="d-flex justify-content-between mb-1 small tabular-nums text-danger">
                        <span>Diskon Karyawan:</span>
                        <span>- Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    @if((float) ($sale->manual_discount ?? 0) > 0)
                    <div class="d-flex justify-content-between mb-1 small tabular-nums text-danger">
                        <span>Potongan{{ $sale->discount_note ? ' (' . $sale->discount_note . ')' : '' }}:</span>
                        <span>- Rp {{ number_format($sale->manual_discount, 0, ',', '.') }}</span>
                    </div>
                    @endif

                    <div class="d-flex justify-content-between mb-1 tabular-nums">
                        <span class="fw-bold">Total Tagihan:</span>
                        <span class="fw-bold fs-5">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1 small">
                        <span>Metode Bayar:</span>
                        <span class="fw-semibold">{{ $methodLabel }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 small tabular-nums">
                        <span>Uang Diterima:</span>
                        <span>Rp {{ number_format($paidAmt, 0, ',', '.') }}</span>
                    </div>

                    <div class="text-center mt-4">
                        <p class="mb-1 fw-semibold">Terima Kasih!</p>
                        <small class="text-muted">Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel Aksi Printer Thermal & Pembatalan Struk (Tampil Selalu di Layar, Tidak Ikut Cetak) -->
    <div class="mx-auto mt-3 d-print-none" style="max-width: 720px;">
        @if($storeSetting->thermal_enabled ?? true)
        <div class="card mb-3">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-1">
                    <span class="small fw-bold text-dark">
                        <i class="ph ph-printer text-accent me-1"></i>Printer Thermal ({{ (int) ($storeSetting->thermal_paper_width ?? 58) }}mm)
                    </span>
                    <span id="receipt-thermal-status" class="badge bg-white text-dark border" style="font-size: 0.7rem;">Cek Printer...</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" id="btn-thermal-print-receipt" class="btn btn-primary btn-sm flex-grow-1">
                        <i class="ph ph-printer"></i> Cetak Thermal 1-Klik{{ ($storeSetting->thermal_open_drawer ?? true) && $methodRaw === 'cash' ? ' & Buka Laci' : '' }}
                    </button>
                    <button type="button" id="btn-thermal-open-drawer" class="btn btn-dark btn-sm">
                        <i class="ph ph-tray-arrow-up"></i> Buka Laci Uang
                    </button>
                    <button type="button" id="btn-thermal-preview" class="btn btn-light border btn-sm" data-bs-toggle="modal" data-bs-target="#thermalPreviewModal">
                        <i class="ph ph-eye"></i> Preview Teks
                    </button>
                    @if(in_array($storeSetting->thermal_print_mode ?? 'browser_serial', ['browser_serial', 'browser_usb'], true))
                    <button type="button" id="btn-thermal-pair" class="btn btn-light border btn-sm">
                        <i class="ph ph-plugs-connected"></i> Hubungkan
                    </button>
                    @endif
                </div>
            </div>
        </div>
        @endif

        @if($sale->status === 'completed' && in_array(auth()->user()->role, ['owner', 'admin', 'kasir']))
        <div class="text-end">
            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#voidSaleModal">
                <i class="ph ph-arrow-u-up-left"></i> Batalkan / Retur Struk Ini
            </button>
        </div>
        @endif
    </div>
</div>

@if($sale->status === 'completed' && in_array(auth()->user()->role, ['owner', 'admin', 'kasir']))
<div class="modal fade d-print-none" id="voidSaleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Batalkan / Retur Struk {{ $sale->invoice_number }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pos.void', $sale->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-warning border-0 small mb-3">
                        Pembatalan struk akan otomatis <strong>mengembalikan stok barang</strong> dan <strong>mengembalikan saldo kas / deposit</strong> sebesar <strong>Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</strong>.
                    </div>
                    <label class="form-label">Alasan Pembatalan / Retur</label>
                    <input type="text" name="reason" class="form-control" placeholder="Contoh: Pembeli batal / salah input item" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger">Ya, Batalkan &amp; Retur</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<div class="modal fade d-print-none" id="thermalPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Preview Struk Thermal ({{ (int) ($storeSetting->thermal_paper_width ?? 58) }}mm)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 bg-dark">
                <pre class="text-white mb-0 small" style="font-family: monospace; line-height: 1.35; white-space: pre-wrap;">{{ $thermalPreview['preview'] ?? '' }}</pre>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        @page { margin: 8mm; }
        body { background-color: white !important; }
        .app-sidebar, .sidebar-backdrop, .app-topbar, .navbar, .d-print-none { display: none !important; }
        .app-main, .page-content, main.container-fluid { width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .card { border: none !important; box-shadow: none !important; }
        .col-md-5 { width: 100% !important; max-width: 100% !important; flex: 0 0 100% !important; }
        .sb-nota-sheet {
            border: 1px solid #d4d4d8 !important;
            border-top: 2px dashed #52525b !important;
            box-shadow: none !important;
            max-width: 100% !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
@include('partials.thermal-printer-js')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async function () {
    if (!window.SentosaThermal) return;

    const mode = @json($storeSetting->thermal_print_mode ?? 'browser_serial');
    const baudRate = @json((int) ($storeSetting->thermal_baud_rate ?? 9600));
    const autoPrint = @json((bool) ($storeSetting->thermal_auto_print ?? false));
    const thermalEnabled = @json((bool) ($storeSetting->thermal_enabled ?? true));
    const printUrl = @json(route('pos.receipt.thermal-print', $sale->id));
    const drawerUrl = @json(route('pos.open-drawer'));

    const statusBadge = document.getElementById('receipt-thermal-status');
    const printBtn = document.getElementById('btn-thermal-print-receipt');
    const drawerBtn = document.getElementById('btn-thermal-open-drawer');
    const pairBtn = document.getElementById('btn-thermal-pair');

    async function refreshReceiptPrinterStatus() {
        if (!statusBadge) return;
        const st = await window.SentosaThermal.getDeviceStatus(mode);
        statusBadge.textContent = st.label;
        statusBadge.className = 'badge ' + (st.connected ? 'bg-success bg-opacity-10 text-success border border-success-subtle' : 'bg-white text-dark border');
    }

    if (pairBtn) {
        pairBtn.addEventListener('click', async function () {
            await window.SentosaThermal.connectPrinter(mode, baudRate);
            refreshReceiptPrinterStatus();
        });
    }

    if (printBtn) {
        printBtn.addEventListener('click', async function () {
            printBtn.disabled = true;
            try {
                await window.SentosaThermal.printReceipt(printUrl, false);
                refreshReceiptPrinterStatus();
            } finally {
                printBtn.disabled = false;
            }
        });
    }

    if (drawerBtn) {
        drawerBtn.addEventListener('click', async function () {
            drawerBtn.disabled = true;
            try {
                await window.SentosaThermal.openCashDrawer(drawerUrl);
            } finally {
                drawerBtn.disabled = false;
            }
        });
    }

    await refreshReceiptPrinterStatus();

    if (thermalEnabled && autoPrint) {
        await window.SentosaThermal.printReceipt(printUrl, true);
    }
});
</script>
@endpush
@endsection
