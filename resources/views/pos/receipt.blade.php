@extends('layouts.app')

@section('title', 'Struk Pembayaran')

@section('content')
<div class="row justify-content-center">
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
                @if($sale->customer)
                <div class="d-flex justify-content-between mb-3 small">
                    <span>Pelanggan:</span>
                    <span class="fw-semibold">{{ $sale->customer->name }}</span>
                </div>
                @else
                <div class="mb-3"></div>
                @endif

                <hr style="border-style: dashed;">

                <!-- Daftar Barang -->
                @foreach($sale->items as $item)
                <div class="mb-2">
                    <div class="fw-medium">{{ $item->product?->name ?? 'Produk Terhapus' }}</div>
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
                @php
                    $methodRaw = $sale->payments->first()?->method ?? '-';
                    $methodLabel = \App\Models\Payment::methodLabel($methodRaw);
                @endphp
                <div class="d-flex justify-content-between mb-1 small">
                    <span>Metode Bayar:</span>
                    <span class="fw-semibold">{{ $methodLabel }}</span>
                </div>
                <div class="d-flex justify-content-between mb-3 small tabular-nums">
                    <span>Uang Diterima:</span>
                    <span>Rp {{ number_format($sale->payments->first()?->amount ?? 0, 0, ',', '.') }}</span>
                </div>

                <div class="text-center mt-4">
                    <p class="mb-1 fw-semibold">Terima Kasih!</p>
                    <small class="text-muted">Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.</small>
                </div>

                @if($storeSetting->thermal_enabled ?? true)
                <div class="mt-4 p-3 rounded-3 border bg-light d-print-none">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-1">
                        <span class="small fw-bold text-dark">
                            <i class="ph ph-printer text-accent me-1"></i>Printer Thermal ({{ (int) ($storeSetting->thermal_paper_width ?? 58) }}mm)
                        </span>
                        <span id="receipt-thermal-status" class="badge bg-white text-dark border" style="font-size: 0.7rem;">Cek Printer...</span>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="button" id="btn-thermal-print-receipt" class="btn btn-primary w-100">
                            <i class="ph ph-lightning"></i> Cetak Thermal 1-Klik{{ ($storeSetting->thermal_open_drawer ?? true) && $methodRaw === 'cash' ? ' & Buka Laci' : '' }}
                        </button>
                        <div class="d-flex gap-2">
                            <button type="button" id="btn-thermal-open-drawer" class="btn btn-dark btn-sm w-100">
                                <i class="ph ph-tray-arrow-up"></i> Buka Laci Uang
                            </button>
                            <button type="button" id="btn-thermal-preview" class="btn btn-light border btn-sm w-100" data-bs-toggle="modal" data-bs-target="#thermalPreviewModal">
                                <i class="ph ph-eye"></i> Preview Teks
                            </button>
                            @if(in_array($storeSetting->thermal_print_mode ?? 'browser_serial', ['browser_serial', 'browser_usb'], true))
                            <button type="button" id="btn-thermal-pair" class="btn btn-light border btn-sm w-100">
                                <i class="ph ph-plugs-connected"></i> Hubungkan
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                <div class="d-flex gap-2 mt-3 d-print-none">
                    <a href="{{ route('pos.index') }}" class="btn btn-light border w-100">Kembali ke POS</a>
                    <button type="button" onclick="window.print()" class="btn btn-outline-secondary w-100">
                        <i class="ph ph-printer"></i> Dialog Browser / PDF
                    </button>
                </div>

                @if($sale->status === 'completed' && in_array(auth()->user()->role, ['owner', 'admin', 'kasir']))
                <div class="mt-2 d-print-none">
                    <button type="button" class="btn btn-outline-danger btn-sm w-100" data-bs-toggle="modal" data-bs-target="#voidSaleModal">
                        <i class="ph ph-arrow-u-up-left"></i> Batalkan / Retur Struk Ini
                    </button>
                </div>
                @endif
            </div>
        </div>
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
        body { background-color: white !important; }
        .app-sidebar, .app-topbar, .navbar, .d-print-none { display: none !important; }
        .app-main, .page-content { width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .card { border: none !important; box-shadow: none !important; }
        .col-md-5 { width: 100% !important; max-width: 100% !important; flex: 0 0 100% !important; }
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
