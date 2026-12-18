@extends('layouts.app')

@section('title', 'Profil Toko & Rekening')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Profil Toko &amp; Rekening Transfer</h2>
        <p class="page-subtitle">Atur nama, alamat resmi toko (tampil di struk &amp; surat jalan), serta kelola nomor rekening transfer pembeli.</p>
    </div>
    <a href="{{ route('finance.wallets.index') }}" class="btn btn-light border">
        <i class="ph ph-bank text-accent"></i> Kelola Semua Dompet &amp; Saldo
    </a>
</div>

@include('partials.management-tabs')

<div class="row g-4">
    <!-- Profil Toko -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="ph ph-storefront text-accent me-2"></i>Identitas Resmi Toko</div>
            <div class="card-body p-4">
                <form action="{{ route('setting.store.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Nama Toko</label>
                        <input type="text" name="store_name" class="form-control" value="{{ old('store_name', $setting->store_name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat Lengkap Toko</label>
                        <textarea name="store_address" class="form-control" rows="3" required>{{ old('store_address', $setting->store_address) }}</textarea>
                        <div class="form-text small">Otomatis tercetak di Struk Kasir (POS) dan Surat Jalan Armada.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nomor Telepon / WhatsApp Toko</label>
                        <input type="text" name="store_phone" class="form-control" value="{{ old('store_phone', $setting->store_phone) }}" placeholder="Contoh: 0812-xxxx-xxxx">
                    </div>

                    <div class="border rounded-3 p-3 bg-light mb-3">
                        <input type="hidden" name="catalog_wa_form_present" value="1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold small text-dark"><i class="ph ph-whatsapp-logo text-success me-1"></i>WhatsApp Katalog Publik</span>
                            @if($setting->canShowCatalogWhatsapp())
                                <span class="badge bg-success bg-opacity-10 text-success">WA Katalog Aktif</span>
                            @else
                                <span class="badge bg-secondary bg-opacity-10 text-secondary">Nonaktif / No. Kosong</span>
                            @endif
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="catalog_wa_enabled" value="1" id="catalogWaEnabled" {{ old('catalog_wa_enabled', $setting->catalog_wa_enabled ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold text-dark" for="catalogWaEnabled">Tampilkan tombol Hubungi &amp; Pesan via WhatsApp di Katalog</label>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Nomor WhatsApp Khusus Katalog (Opsional)</label>
                            <input type="text" name="catalog_wa_number" class="form-control form-control-sm" value="{{ old('catalog_wa_number', $setting->catalog_wa_number) }}" placeholder="Contoh: 0852-xxxx-xxxx">
                            <div class="form-text small">
                                Kosongkan untuk memakai Nomor Telepon / WA Toko (bawaan sementara: <strong>{{ \App\Models\StoreSetting::DEFAULT_PHONE }}</strong>). Nomor aktif saat ini: <strong class="text-success">{{ $setting->resolvedWhatsappDisplayNumber() }}</strong>.
                            </div>
                        </div>
                        <div>
                            <label class="form-label small mb-1">Pesan Pembuka Otomatis Pelanggan</label>
                            <input type="text" name="catalog_wa_greeting" class="form-control form-control-sm" value="{{ old('catalog_wa_greeting', $setting->catalog_wa_greeting) }}" placeholder="Halo Sentosa Bangunan, saya ingin bertanya ke admin/kasir atau memesan material:">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan Instruksi Transfer Pembeli</label>
                        <input type="text" name="bank_transfer_note" class="form-control" value="{{ old('bank_transfer_note', $setting->bank_transfer_note) }}" placeholder="Contoh: Mohon cantumkan kode pesanan saat transfer">
                    </div>

                    <div class="border rounded-3 p-3 bg-light mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold small text-dark"><i class="ph ph-qr-code text-accent me-1"></i>QRIS Pembayaran Toko</span>
                            @if($setting->qris_image)
                                <span class="badge bg-success bg-opacity-10 text-success">QRIS Aktif</span>
                            @else
                                <span class="badge bg-secondary bg-opacity-10 text-secondary">Belum Upload</span>
                            @endif
                        </div>
                        @if($setting->qris_image)
                            <div class="mb-2 text-center bg-white border rounded p-2">
                                <img src="{{ asset('storage/' . $setting->qris_image) }}" alt="QRIS Toko" class="img-fluid rounded" style="max-height: 180px;">
                                <div class="form-check mt-2 d-inline-block text-start">
                                    <input class="form-check-input" type="checkbox" name="remove_qris_image" value="1" id="removeQrisImg">
                                    <label class="form-check-label small text-danger" for="removeQrisImg">Hapus gambar QRIS</label>
                                </div>
                            </div>
                        @endif
                        <div class="mb-2">
                            <label class="form-label small mb-1">Upload Gambar QRIS Statis (JPG/PNG/WEBP)</label>
                            <input type="file" name="qris_image" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Nama Merchant / NMID QRIS</label>
                            <input type="text" name="qris_label" class="form-control form-control-sm" value="{{ old('qris_label', $setting->qris_label) }}" placeholder="Contoh: QRIS Sentosa Bangunan (ID1020...)">
                        </div>
                        <div>
                            <label class="form-label small mb-1">Dompet Tujuan Dana QRIS</label>
                            <select name="qris_wallet_id" class="form-select form-select-sm">
                                <option value="">Otomatis (E-Wallet / Bank Aktif)</option>
                                @foreach($bankWallets as $bank)
                                    <option value="{{ $bank->id }}" {{ (string) old('qris_wallet_id', $setting->qris_wallet_id) === (string) $bank->id ? 'selected' : '' }}>
                                        {{ $bank->name }} ({{ strtoupper($bank->type) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" name="show_customer_accounts" value="1" id="showCustAcc" {{ old('show_customer_accounts', $setting->show_customer_accounts) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="showCustAcc">Tampilkan tombol Daftar / Masuk Akun di Katalog Pembeli</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="ph ph-floppy-disk"></i> Simpan Profil Toko
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Rekening Transfer Dinamis (Editable oleh Owner kapan saja jika terjadi error bank) -->
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span><i class="ph ph-bank text-accent me-2"></i>Daftar Rekening Bank &amp; E-Wallet Toko</span>
                <button type="button" class="btn btn-sm btn-primary" onclick="openQuickBankModal('', 'bank')">
                    <i class="ph ph-plus"></i> Tambah Rekening
                </button>
            </div>
            @php
                $bankPresets = [
                    ['name' => 'Bank BRI', 'type' => 'bank'],
                    ['name' => 'Bank Mandiri', 'type' => 'bank'],
                    ['name' => 'Bank BNI', 'type' => 'bank'],
                    ['name' => 'Bank Kalbar', 'type' => 'bank'],
                    ['name' => 'Bank BCA', 'type' => 'bank'],
                    ['name' => 'BSI (Bank Syariah Indonesia)', 'type' => 'bank'],
                    ['name' => 'CIMB Niaga', 'type' => 'bank'],
                    ['name' => 'SeaBank', 'type' => 'bank'],
                    ['name' => 'QRIS Toko', 'type' => 'ewallet'],
                    ['name' => 'GoPay / OVO / DANA', 'type' => 'ewallet'],
                ];
            @endphp
            <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap align-items-center gap-1">
                <span class="small text-muted fw-semibold me-1">Pilih Cepat Bank:</span>
                @foreach($bankPresets as $preset)
                    <button type="button"
                            class="btn btn-sm btn-white border bg-white py-0 px-2"
                            style="font-size: 0.74rem;"
                            onclick="openQuickBankModal(@json($preset['name']), @json($preset['type']))">
                        + {{ $preset['name'] }}
                    </button>
                @endforeach
                <button type="button"
                        class="btn btn-sm btn-outline-secondary py-0 px-2"
                        style="font-size: 0.74rem;"
                        onclick="openQuickBankModal('', 'bank')">
                    + Bank Lainnya
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nama Bank / E-Wallet</th>
                                <th>No. Rekening &amp; Atas Nama</th>
                                <th>Status &amp; Katalog</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($bankWallets as $bank)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $bank->name }}</div>
                                        <small class="text-muted text-uppercase">{{ $bank->type }}</small>
                                    </td>
                                    <td>
                                        @if($bank->account_number)
                                            <div class="fw-bold font-monospace text-dark">{{ $bank->account_number }}</div>
                                            <small class="text-muted">a.n. {{ $bank->account_holder ?: $setting->store_name }}</small>
                                        @else
                                            <span class="badge bg-warning bg-opacity-10 text-warning">Nomor belum diisi</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $bank->is_active ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' }}">
                                            {{ $bank->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                        @if($bank->is_active && $bank->show_on_catalog && $bank->account_number)
                                            <span class="badge bg-dark text-white ms-1">Tampil di Katalog</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1 align-items-center">
                                            <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#editBankModal{{ $bank->id }}">
                                                <i class="ph ph-pencil-simple text-accent"></i> Edit / Nonaktifkan
                                            </button>
                                            @if(!$bank->cashLedgers()->exists())
                                                <form action="{{ route('finance.wallets.destroy', $bank->id) }}" method="POST" class="d-inline"
                                                      data-confirm="Hapus rekening {{ $bank->name }} karena tidak digunakan?"
                                                      data-confirm-title="Hapus Rekening Bank?"
                                                      data-confirm-target="{{ $bank->name }}"
                                                      data-confirm-btn="Ya, Hapus">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Rekening Tidak Dipakai">
                                                        <i class="ph ph-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada rekening bank. Klik Tambah Rekening di atas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white small text-muted">
                <i class="ph ph-info me-1"></i> Jika salah satu rekening bank mengalami gangguan/error, klik <strong>Edit / Nonaktifkan</strong> lalu matikan centang aktif/tampil agar tidak muncul ke pembeli.
            </div>
        </div>

        <!-- Pengaturan Printer Thermal ESC/POS & Laci Uang -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span><i class="ph ph-printer text-accent me-2"></i>Printer Thermal Kasir &amp; Laci Uang (ESC/POS)</span>
                <span id="setting-thermal-status" class="badge bg-light text-dark border">Memeriksa perangkat...</span>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('setting.store.thermal') }}" method="POST" id="thermal-setting-form">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="thermal_enabled" value="1" id="thermalEnabled" {{ old('thermal_enabled', $setting->thermal_enabled ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="thermalEnabled">Aktifkan Cetak Struk Thermal 1-Klik &amp; Auto Buka Laci Uang</label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Metode Koneksi Printer Thermal</label>
                            <select name="thermal_print_mode" id="thermalPrintMode" class="form-select" required>
                                <option value="browser_serial" {{ old('thermal_print_mode', $setting->thermal_print_mode ?? 'browser_serial') === 'browser_serial' ? 'selected' : '' }}>Browser WebSerial (Bluetooth COM / Kabel USB Serial)</option>
                                <option value="browser_usb" {{ old('thermal_print_mode', $setting->thermal_print_mode) === 'browser_usb' ? 'selected' : '' }}>Browser WebUSB (Printer USB Direct Tanpa Driver)</option>
                                <option value="windows_share" {{ old('thermal_print_mode', $setting->thermal_print_mode) === 'windows_share' ? 'selected' : '' }}>Windows Printer Share Lokal (\\PC\NamaShare)</option>
                                <option value="rawbt_android" {{ old('thermal_print_mode', $setting->thermal_print_mode) === 'rawbt_android' ? 'selected' : '' }}>Tablet/HP Android via App RawBT</option>
                            </select>
                            <div class="form-text small">Chrome/Edge mendukung cetak diam-diam tanpa dialog print di mode WebSerial, WebUSB, maupun Windows Share.</div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Lebar Kertas</label>
                            <select name="thermal_paper_width" class="form-select" required>
                                <option value="58" {{ (int) old('thermal_paper_width', $setting->thermal_paper_width ?? 58) === 58 ? 'selected' : '' }}>58 mm (32 kolom)</option>
                                <option value="80" {{ (int) old('thermal_paper_width', $setting->thermal_paper_width) === 80 ? 'selected' : '' }}>80 mm (42 kolom)</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Baud Rate Serial</label>
                            <select name="thermal_baud_rate" id="thermalBaudRate" class="form-select" required>
                                @foreach([9600, 19200, 38400, 115200] as $baud)
                                    <option value="{{ $baud }}" {{ (int) old('thermal_baud_rate', $setting->thermal_baud_rate ?? 9600) === $baud ? 'selected' : '' }}>{{ $baud }} bps</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Nama Share Printer Windows <span class="text-muted fw-normal">(Khusus Mode Windows Share)</span></label>
                            <input type="text" name="thermal_printer_target" class="form-control font-monospace" value="{{ old('thermal_printer_target', $setting->thermal_printer_target) }}" placeholder="Contoh: POS58 atau \\localhost\POS58">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Catatan Kaki Struk Thermal</label>
                            <input type="text" name="thermal_footer_note" class="form-control" value="{{ old('thermal_footer_note', $setting->thermal_footer_note) }}" placeholder="Contoh: Barang yang sudah dibeli tidak dapat ditukar">
                        </div>

                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="thermal_auto_print" value="1" id="thermalAutoPrint" {{ old('thermal_auto_print', $setting->thermal_auto_print ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="thermalAutoPrint">Auto-Cetak Otomatis saat Struk Dibuka</label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="thermal_open_drawer" value="1" id="thermalOpenDrawer" {{ old('thermal_open_drawer', $setting->thermal_open_drawer ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="thermalOpenDrawer">Otomatis Buka Laci Uang (RJ-11) untuk Bayar Tunai</label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary">
                            <i class="ph ph-floppy-disk"></i> Simpan Pengaturan Printer
                        </button>
                        <button type="button" id="btn-pair-thermal" class="btn btn-light border">
                            <i class="ph ph-plugs-connected"></i> Hubungkan Printer (Browser)
                        </button>
                        <button type="button" id="btn-test-thermal" class="btn btn-dark">
                            <i class="ph ph-receipt"></i> Test Print &amp; Buka Laci
                        </button>
                    </div>
                </form>

                <div id="thermal-test-preview-wrap" class="mt-3 d-none">
                    <div class="small fw-semibold text-muted mb-1">Pratinjau Output ESC/POS:</div>
                    <pre id="thermal-test-preview" class="p-3 bg-dark text-white rounded-3 mb-0 small" style="font-family: monospace; line-height: 1.35; overflow-x: auto;"></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Rekening -->
<div class="modal fade" id="addBankModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Rekening Bank / QRIS</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('finance.wallets.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Pilih Bank / E-Wallet</label>
                        <select id="addBankPresetSelect" class="form-select mb-2" onchange="applyBankPreset(this.value)">
                            <option value="">-- Pilih Bank Populer atau Ketik Sendiri --</option>
                            @foreach($bankPresets as $preset)
                                <option value="{{ $preset['name'] }}|{{ $preset['type'] }}">{{ $preset['name'] }} ({{ $preset['type'] === 'bank' ? 'Rekening Bank' : 'E-Wallet / QRIS' }})</option>
                            @endforeach
                            <option value="__custom__|bank">Bank / E-Wallet Lainnya (Ketik Manual)</option>
                        </select>
                        <label class="form-label small text-muted mb-1">Nama Bank / E-Wallet yang Ditampilkan</label>
                        <input type="text" id="addBankNameInput" name="name" class="form-control" placeholder="Contoh: Bank BRI / Bank Mandiri / Bank Kalbar" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tipe</label>
                        <select id="addBankTypeSelect" name="type" class="form-select" required>
                            <option value="bank">Rekening Bank</option>
                            <option value="ewallet">E-Wallet / QRIS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nomor Rekening</label>
                        <input type="text" name="account_number" class="form-control font-monospace" placeholder="Contoh: 1234567890" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Atas Nama Pemilik Rekening</label>
                        <input type="text" name="account_holder" class="form-control" value="{{ $setting->store_name }}" required>
                    </div>
                    <input type="hidden" name="initial_balance" value="0">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="show_on_catalog" value="1" id="addShowCatalog" checked>
                        <label class="form-check-label small" for="addShowCatalog">Tampilkan ke pembeli saat Checkout Transfer</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Rekening</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Rekening -->
@foreach($bankWallets as $bank)
<div class="modal fade" id="editBankModal{{ $bank->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Rekening: {{ $bank->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('finance.wallets.update', $bank->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Ganti Cepat Bank (Opsional)</label>
                        <select class="form-select form-select-sm mb-2" onchange="applyEditBankPreset({{ $bank->id }}, this.value)">
                            <option value="">-- Biarkan / Pilih Bank Pengganti --</option>
                            @foreach($bankPresets as $preset)
                                <option value="{{ $preset['name'] }}|{{ $preset['type'] }}">{{ $preset['name'] }}</option>
                            @endforeach
                        </select>
                        <label class="form-label">Nama Bank / E-Wallet</label>
                        <input type="text" id="editBankName{{ $bank->id }}" name="name" class="form-control" value="{{ $bank->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tipe</label>
                        <select id="editBankType{{ $bank->id }}" name="type" class="form-select" required>
                            <option value="bank" {{ $bank->type === 'bank' ? 'selected' : '' }}>Rekening Bank</option>
                            <option value="ewallet" {{ $bank->type === 'ewallet' ? 'selected' : '' }}>E-Wallet / QRIS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nomor Rekening</label>
                        <input type="text" name="account_number" class="form-control font-monospace" value="{{ $bank->account_number }}" placeholder="Isi nomor rekening asli">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Atas Nama</label>
                        <input type="text" name="account_holder" class="form-control" value="{{ $bank->account_holder ?: $setting->store_name }}">
                    </div>
                    <input type="hidden" name="initial_balance" value="{{ $bank->initial_balance }}">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="bankActive{{ $bank->id }}" {{ $bank->is_active ? 'checked' : '' }}>
                        <label class="form-check-label small" for="bankActive{{ $bank->id }}">Rekening Aktif (matikan jika sedang gangguan/error)</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="show_on_catalog" value="1" id="bankCatalog{{ $bank->id }}" {{ $bank->show_on_catalog ? 'checked' : '' }}>
                        <label class="form-check-label small" for="bankCatalog{{ $bank->id }}">Tampilkan ke pembeli saat Checkout Transfer</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@include('partials.thermal-printer-js')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeSelect = document.getElementById('thermalPrintMode');
    const baudSelect = document.getElementById('thermalBaudRate');
    const statusBadge = document.getElementById('setting-thermal-status');
    const pairBtn = document.getElementById('btn-pair-thermal');
    const testBtn = document.getElementById('btn-test-thermal');
    const previewWrap = document.getElementById('thermal-test-preview-wrap');
    const previewEl = document.getElementById('thermal-test-preview');

    async function refreshStatus() {
        if (!statusBadge || !window.SentosaThermal) return;
        const st = await window.SentosaThermal.getDeviceStatus(modeSelect ? modeSelect.value : 'browser_serial');
        statusBadge.textContent = st.label;
        statusBadge.className = 'badge ' + (st.connected ? 'bg-success bg-opacity-10 text-success border border-success-subtle' : 'bg-light text-dark border');
    }

    if (modeSelect) {
        modeSelect.addEventListener('change', refreshStatus);
    }

    if (pairBtn) {
        pairBtn.addEventListener('click', async function () {
            await window.SentosaThermal.connectPrinter(modeSelect.value, baudSelect.value);
            refreshStatus();
        });
    }

    if (testBtn) {
        testBtn.addEventListener('click', async function () {
            const data = await window.SentosaThermal.testPrint(@json(route('setting.store.thermal-test')), true);
            if (data && data.preview && previewWrap && previewEl) {
                previewEl.textContent = data.preview;
                previewWrap.classList.remove('d-none');
            }
            refreshStatus();
        });
    }

    refreshStatus();
});

function openQuickBankModal(name, type) {
    const nameInput = document.getElementById('addBankNameInput');
    const typeSelect = document.getElementById('addBankTypeSelect');
    const presetSelect = document.getElementById('addBankPresetSelect');
    if (nameInput) nameInput.value = name || '';
    if (typeSelect) typeSelect.value = type || 'bank';
    if (presetSelect) {
        const key = name ? (name + '|' + (type || 'bank')) : '';
        presetSelect.value = Array.from(presetSelect.options).some(o => o.value === key) ? key : '';
    }
    const modalEl = document.getElementById('addBankModal');
    if (modalEl && window.bootstrap) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        setTimeout(() => {
            if (!name && nameInput) {
                nameInput.focus();
            } else {
                modalEl.querySelector('input[name="account_number"]')?.focus();
            }
        }, 250);
    }
}

function applyBankPreset(val) {
    const nameInput = document.getElementById('addBankNameInput');
    const typeSelect = document.getElementById('addBankTypeSelect');
    if (!val) return;
    const [bankName, bankType] = val.split('|');
    if (bankName === '__custom__') {
        if (nameInput) { nameInput.value = ''; nameInput.focus(); }
        if (typeSelect) typeSelect.value = 'bank';
        return;
    }
    if (nameInput) nameInput.value = bankName || '';
    if (typeSelect && bankType) typeSelect.value = bankType;
}

function applyEditBankPreset(bankId, val) {
    if (!val) return;
    const [bankName, bankType] = val.split('|');
    const nameInput = document.getElementById('editBankName' + bankId);
    const typeSelect = document.getElementById('editBankType' + bankId);
    if (nameInput && bankName) nameInput.value = bankName;
    if (typeSelect && bankType) typeSelect.value = bankType;
}
</script>
@endpush
@endsection
