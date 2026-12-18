@extends('layouts.app')

@section('title', 'Buat Laporan Harian')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('daily-reports.index') }}" class="btn btn-light border btn-sm">
                    <i class="ph ph-arrow-left"></i>
                </a>
                <div>
                    <h4 class="fw-bold mb-0 text-dark">Form Laporan Harian</h4>
                    <p class="text-muted small mb-0">
                        Disesuaikan untuk peran <strong class="text-dark">{{ $roleDisplayName }}</strong> ({{ $visibleSectionCount }} bagian tugas).
                    </p>
                </div>
            </div>
            @if(in_array(auth()->user()->role, ['owner', 'admin']))
            <a href="{{ route('setting.checklists.index') }}" class="btn btn-light border btn-sm d-none d-sm-inline-flex">
                <i class="ph ph-gear"></i> Kelola Master Ceklis
            </a>
            @endif
        </div>

        <form id="dailyReportForm" action="{{ route('daily-reports.store') }}" method="POST" enctype="multipart/form-data" x-data="laporanKasir()">
            @csrf

            <div x-show="restoredDraft" x-cloak class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="small">
                    <strong>Draft Laporan Harian dipulihkan.</strong> Isian Anda sebelumnya masih tersimpan agar bisa dilanjutkan.
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger" @click="discardDraft(true)">Hapus Draft</button>
            </div>

            <div class="card mb-3 border shadow-sm" style="background-color: var(--sb-card-header); border-color: var(--sb-border-strong) !important;">
                <div class="card-body p-3 d-flex flex-wrap align-items-center gap-3">
                    <div class="bg-warning bg-opacity-25 text-warning-emphasis rounded p-2 d-flex align-items-center justify-content-center">
                        <i class="ph ph-calendar-blank fs-4"></i>
                    </div>
                    <div class="flex-grow-1">
                        <label class="form-label fw-bold mb-1">Tanggal Laporan</label>
                        <input type="date" class="form-control" name="date" value="{{ old('date', date('Y-m-d')) }}" required>
                    </div>
                </div>
            </div>

            <div class="accordion" id="reportAccordion">
                @if(!empty($sectionRules['piket']))
                <!-- Step 1 -->
                <div class="accordion-item border-0 shadow-sm mb-2 rounded overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button {{ $firstOpenSection === 'piket' ? '' : 'collapsed' }} fw-bold justify-content-between" type="button" data-bs-toggle="collapse" data-bs-target="#step1">
                            <span><i class="ph ph-broom me-2 text-primary"></i> 1. Piket, Kebersihan &amp; Display</span>
                            <span class="badge ms-2 {{ $sectionRules['piket'] === 'required' ? 'bg-danger bg-opacity-10 text-danger' : 'bg-secondary bg-opacity-10 text-secondary' }}" style="font-size: 0.7rem;">
                                {{ $sectionRules['piket'] === 'required' ? 'Wajib' : 'Opsional' }}
                            </span>
                        </button>
                    </h2>
                    <div id="step1" class="accordion-collapse collapse {{ $firstOpenSection === 'piket' ? 'show' : '' }}" data-bs-parent="#reportAccordion">
                        <div class="accordion-body">
                            @if(($carriedOverTasks ?? collect())->isNotEmpty())
                                <div class="alert border mb-3" style="background-color: var(--sb-accent-soft); border-color: var(--sb-accent-border) !important;">
                                    <div class="small fw-bold text-accent mb-2">
                                        <i class="ph ph-clock-counter-clockwise me-1"></i>Tugas Terbawa (Belum Selesai Hari Sebelumnya)
                                    </div>
                                    @foreach($carriedOverTasks as $cIdx => $task)
                                        <div class="form-check mb-1">
                                            <input class="form-check-input" type="checkbox" name="carried_over_checked[]" value="{{ $task['label'] }}" id="carried_task_{{ $cIdx }}">
                                            <label class="form-check-label small" for="carried_task_{{ $cIdx }}">
                                                <span class="badge bg-warning text-dark me-1">{{ $task['section'] }}</span>
                                                <strong>{{ $task['title'] }}</strong>
                                                <span class="text-muted">(dari {{ $task['from_date'] }})</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            @if(!empty($templates['piket']))
                                <div class="bg-light rounded p-3 mb-3">
                                    <div class="small fw-bold text-muted mb-2">Daftar Tugas Piket:</div>
                                    @foreach($templates['piket'] as $tpl)
                                        <div class="form-check mb-1">
                                            <input class="form-check-input" type="checkbox" name="checked_items[]" value="[Piket] {{ $tpl->title }}" id="tpl_piket_{{ $tpl->id }}">
                                            <label class="form-check-label small" for="tpl_piket_{{ $tpl->id }}">
                                                <strong>{{ $tpl->title }}</strong>
                                                @if($tpl->description) <span class="text-muted">({{ $tpl->description }})</span> @endif
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            <label class="form-label small text-muted">Catatan Piket &amp; Display</label>
                            <textarea class="form-control" name="piket" rows="2" placeholder="Contoh: Lantai sudah disapu, display semen &amp; cat rapi..." @if($sectionRules['piket'] === 'required') required @endif>{{ old('piket') }}</textarea>
                        </div>
                    </div>
                </div>
                @endif

                @if(!empty($sectionRules['kasir']))
                <!-- Step 2 -->
                <div class="accordion-item border-0 shadow-sm mb-2 rounded overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button {{ $firstOpenSection === 'kasir' ? '' : 'collapsed' }} fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#step2">
                            <span><i class="ph ph-cash-register me-2 text-success"></i> 2. Laporan Uang Kasir</span>
                            <span class="badge ms-2 bg-danger bg-opacity-10 text-danger" style="font-size: 0.7rem;">Wajib</span>
                        </button>
                    </h2>
                    <div id="step2" class="accordion-collapse collapse {{ $firstOpenSection === 'kasir' ? 'show' : '' }}" data-bs-parent="#reportAccordion">
                        <div class="accordion-body bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                                <span class="small text-muted">Isi manual sesuai fisik kasir atau tarik otomatis dari POS hari ini:</span>
                                <button type="button" class="btn btn-sm btn-outline-primary" @click="fetchPosSummary()">
                                    <i class="ph ph-arrows-clockwise"></i> Isi Otomatis dari POS
                                </button>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small">Uang Kecil (Rp)</label>
                                    <input type="number" class="form-control" name="uang_kecil" x-model.number="uangKecil" min="0" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">Uang Besar (Rp)</label>
                                    <input type="number" class="form-control" name="uang_besar" x-model.number="uangBesar" min="0" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">Transfer / QRIS (Rp)</label>
                                    <input type="number" class="form-control" name="transfer" x-model.number="transfer" min="0" required>
                                </div>
                            </div>
                            <div class="mt-3 p-3 bg-success bg-opacity-10 rounded border border-success border-opacity-25 d-flex justify-content-between align-items-center mb-3">
                                <span class="fw-bold text-success">Total Kasir (Otomatis):</span>
                                <span class="fs-5 fw-bold text-success" x-text="'Rp ' + formatRupiah(totalKasir)"></span>
                                <input type="hidden" name="total_kasir" :value="totalKasir">
                            </div>

                            <div class="border-top pt-3 mt-2">
                                <div class="small fw-bold text-muted mb-2">Komponen Pembukuan Internal Toko (K1, K2, Modal -1 &amp; Agen):</div>
                                <div class="row g-2">
                                    <div class="col-6 col-md-2">
                                        <label class="form-label small">K1 (Rp)</label>
                                        <input type="number" class="form-control form-control-sm tabular-nums" name="k1_amount" value="{{ old('k1_amount', 0) }}" min="0">
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label small">K2 (Rp)</label>
                                        <input type="number" class="form-control form-control-sm tabular-nums" name="k2_amount" value="{{ old('k2_amount', 0) }}" min="0">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label small">Modal (-1) (Rp)</label>
                                        <input type="number" class="form-control form-control-sm tabular-nums" name="modal_minus_one" value="{{ old('modal_minus_one', 0) }}" min="0">
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label small">Operasional (Rp)</label>
                                        <input type="number" class="form-control form-control-sm tabular-nums" name="operasional_amount" value="{{ old('operasional_amount', 0) }}" min="0">
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="form-label small">Tarik Tunai Agen (Rp)</label>
                                        <input type="number" class="form-control form-control-sm tabular-nums" name="tarik_tunai_agen" value="{{ old('tarik_tunai_agen', 0) }}" min="0">
                                    </div>
                                </div>
                                <div class="form-check mt-3">
                                    <input class="form-check-input" type="checkbox" id="carryOverPettyCash" name="carry_over_petty_cash" value="1" checked>
                                    <label class="form-check-label small fw-semibold" for="carryOverPettyCash">
                                        Jadikan Uang Kecil sebagai kas sesi berikutnya (Carry-Over Kas Kecil, bukan pendapatan baru)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                @if(!empty($sectionRules['barang_datang']))
                <!-- Step 3 -->
                <div class="accordion-item border-0 shadow-sm mb-2 rounded overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button {{ $firstOpenSection === 'barang_datang' ? '' : 'collapsed' }} fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#step3">
                            <span><i class="ph ph-truck me-2 text-warning"></i> 3. Barang Datang &amp; Supplier</span>
                            <span class="badge ms-2 {{ $sectionRules['barang_datang'] === 'required' ? 'bg-danger bg-opacity-10 text-danger' : 'bg-secondary bg-opacity-10 text-secondary' }}" style="font-size: 0.7rem;">
                                {{ $sectionRules['barang_datang'] === 'required' ? 'Wajib' : 'Opsional' }}
                            </span>
                        </button>
                    </h2>
                    <div id="step3" class="accordion-collapse collapse {{ $firstOpenSection === 'barang_datang' ? 'show' : '' }}" data-bs-parent="#reportAccordion">
                        <div class="accordion-body">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Retase Pasir / Batu (Jumlah Trip Hari Ini)</label>
                                <input type="number" class="form-control form-control-sm tabular-nums" style="max-width: 220px;" name="retase_pasir_batu" value="{{ old('retase_pasir_batu', 0) }}" min="0" step="1">
                            </div>
                            <label class="form-label small text-muted">Catatan pesanan, penerimaan barang &amp; nota supplier</label>
                            <textarea class="form-control" name="barang_datang" rows="2" placeholder="Contoh: Semen 50 sak diterima dari PT ABC, atau Tidak ada barang datang..." @if($sectionRules['barang_datang'] === 'required') required @endif>{{ old('barang_datang') }}</textarea>
                        </div>
                    </div>
                </div>
                @endif

                @if(!empty($sectionRules['cek_aset']))
                <!-- Step 4 -->
                <div class="accordion-item border-0 shadow-sm mb-2 rounded overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button {{ $firstOpenSection === 'cek_aset' ? '' : 'collapsed' }} fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#step4">
                            <span><i class="ph ph-shield-check me-2 text-info"></i> 4. Pemeriksaan Aset &amp; Kendaraan</span>
                            <span class="badge ms-2 {{ $sectionRules['cek_aset'] === 'required' ? 'bg-danger bg-opacity-10 text-danger' : 'bg-secondary bg-opacity-10 text-secondary' }}" style="font-size: 0.7rem;">
                                {{ $sectionRules['cek_aset'] === 'required' ? 'Wajib' : 'Opsional' }}
                            </span>
                        </button>
                    </h2>
                    <div id="step4" class="accordion-collapse collapse {{ $firstOpenSection === 'cek_aset' ? 'show' : '' }}" data-bs-parent="#reportAccordion">
                        <div class="accordion-body">
                            @if(!empty($templates['cek_aset']))
                                <div class="bg-light rounded p-3 mb-3">
                                    <div class="small fw-bold text-muted mb-2">Ceklis Pemeriksaan Aset:</div>
                                    @foreach($templates['cek_aset'] as $tpl)
                                        <div class="form-check mb-1">
                                            <input class="form-check-input" type="checkbox" name="checked_items[]" value="[Aset] {{ $tpl->title }}" id="tpl_aset_{{ $tpl->id }}">
                                            <label class="form-check-label small" for="tpl_aset_{{ $tpl->id }}">
                                                <strong>{{ $tpl->title }}</strong>
                                                @if($tpl->description) <span class="text-muted">({{ $tpl->description }})</span> @endif
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            <label class="form-label small text-muted">
                                @if(auth()->user()->role === 'driver')
                                    Kondisi Kendaraan Armada (BBM, Ban, Oli, Kilometer)
                                @elseif(auth()->user()->role === 'kasir')
                                    Kondisi Perangkat Kasir (PC, Scanner Barcode, Printer Thermal, Laci Uang)
                                @else
                                    Kondisi Kendaraan &amp; Aset Toko
                                @endif
                            </label>
                            <textarea class="form-control" name="cek_aset" rows="2" placeholder="Contoh: Semua peralatan dan unit dalam kondisi aman..." @if($sectionRules['cek_aset'] === 'required') required @endif>{{ old('cek_aset') }}</textarea>
                        </div>
                    </div>
                </div>
                @endif

                @if(!empty($sectionRules['absensi']))
                <!-- Step 5 -->
                <div class="accordion-item border-0 shadow-sm mb-2 rounded overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button {{ $firstOpenSection === 'absensi' ? '' : 'collapsed' }} fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#step5">
                            <span>
                                <i class="ph ph-users me-2 text-danger"></i>
                                {{ auth()->user()->role === 'driver' ? '5. Ringkasan Retase, Jam Jalan & Lembur Driver' : '5. Ringkasan Absensi & Lembur' }}
                            </span>
                            <span class="badge ms-2 {{ $sectionRules['absensi'] === 'required' ? 'bg-danger bg-opacity-10 text-danger' : 'bg-secondary bg-opacity-10 text-secondary' }}" style="font-size: 0.7rem;">
                                {{ $sectionRules['absensi'] === 'required' ? 'Wajib' : 'Opsional' }}
                            </span>
                        </button>
                    </h2>
                    <div id="step5" class="accordion-collapse collapse {{ $firstOpenSection === 'absensi' ? 'show' : '' }}" data-bs-parent="#reportAccordion">
                        <div class="accordion-body">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Retase Pasir / Batu (Jumlah Trip Hari Ini)</label>
                                <input type="number" class="form-control form-control-sm tabular-nums" style="max-width: 220px;" name="retase_pasir_batu" value="{{ old('retase_pasir_batu', 0) }}" min="0" step="1">
                            </div>
                            <label class="form-label small text-muted">
                                {{ auth()->user()->role === 'driver' ? 'Catatan jumlah ritase pengiriman, rute tujuan, jam pulang & lembur bongkar' : 'Kehadiran staf, jam pulang, retase driver, atau catatan izin/lembur' }}
                            </label>
                            <textarea class="form-control" name="absensi" rows="2" placeholder="{{ auth()->user()->role === 'driver' ? 'Contoh: 3 trip area Ngabang selesai jam 16.30, aman...' : 'Contoh: Hadir lengkap, semua tepat waktu...' }}" @if($sectionRules['absensi'] === 'required') required @endif>{{ old('absensi') }}</textarea>
                        </div>
                    </div>
                </div>
                @endif

                @if(!empty($sectionRules['foto']))
                <!-- Step 6 -->
                <div class="accordion-item border-0 shadow-sm mb-2 rounded overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button {{ $firstOpenSection === 'foto' ? '' : 'collapsed' }} fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#step6">
                            <span><i class="ph ph-camera me-2 text-secondary"></i> 6. Dokumentasi Foto (Maks 3 Foto)</span>
                            <span class="badge ms-2 bg-secondary bg-opacity-10 text-secondary" style="font-size: 0.7rem;">Opsional</span>
                        </button>
                    </h2>
                    <div id="step6" class="accordion-collapse collapse {{ $firstOpenSection === 'foto' ? 'show' : '' }}" data-bs-parent="#reportAccordion">
                        <div class="accordion-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small">Foto 1</label>
                                    <input type="file" class="form-control form-control-sm" name="foto1" accept="image/*">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">Foto 2</label>
                                    <input type="file" class="form-control form-control-sm" name="foto2" accept="image/*">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">Foto 3</label>
                                    <input type="file" class="form-control form-control-sm" name="foto3" accept="image/*">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                @if(!empty($sectionRules['ceklis_sore']))
                <!-- Step 7 -->
                <div class="accordion-item border-0 shadow-sm mb-2 rounded overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button {{ $firstOpenSection === 'ceklis_sore' ? '' : 'collapsed' }} fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#step7">
                            <span><i class="ph ph-check-square-offset me-2 text-dark"></i> 7. Daftar Ceklis Pagi &amp; Sore</span>
                            <span class="badge ms-2 {{ $sectionRules['ceklis_sore'] === 'required' ? 'bg-danger bg-opacity-10 text-danger' : 'bg-secondary bg-opacity-10 text-secondary' }}" style="font-size: 0.7rem;">
                                {{ $sectionRules['ceklis_sore'] === 'required' ? 'Wajib' : 'Opsional' }}
                            </span>
                        </button>
                    </h2>
                    <div id="step7" class="accordion-collapse collapse {{ $firstOpenSection === 'ceklis_sore' ? 'show' : '' }}" data-bs-parent="#reportAccordion">
                        <div class="accordion-body">
                            @if(!empty($templates['ceklis_pagi']) || !empty($templates['ceklis_sore']))
                                <div class="row g-3 mb-3">
                                    @foreach(['ceklis_pagi' => 'Ceklis Pagi', 'ceklis_sore' => 'Ceklis Sore'] as $secKey => $secTitle)
                                        @if(!empty($templates[$secKey]))
                                            <div class="col-md-6">
                                                <div class="bg-light rounded p-3 h-100">
                                                    <div class="small fw-bold text-muted mb-2">{{ $secTitle }}:</div>
                                                    @foreach($templates[$secKey] as $tpl)
                                                        <div class="form-check mb-1">
                                                            <input class="form-check-input" type="checkbox" name="checked_items[]" value="[{{ $secTitle }}] {{ $tpl->title }}" id="tpl_{{ $secKey }}_{{ $tpl->id }}">
                                                            <label class="form-check-label small" for="tpl_{{ $secKey }}_{{ $tpl->id }}">
                                                                {{ $tpl->title }}
                                                            </label>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                            <label class="form-label small text-muted">Catatan Standar Penutupan Toko</label>
                            <textarea class="form-control" name="ceklis_sore" rows="2" placeholder="Contoh: Rolling door terkunci, AC dan lampu sudah dimatikan..." @if($sectionRules['ceklis_sore'] === 'required') required @endif>{{ old('ceklis_sore') }}</textarea>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Step 8 -->
            <div class="card border shadow-sm mt-4" style="background-color: var(--sb-accent-soft); border-color: var(--sb-accent-border) !important;">
                <div class="card-body p-4 text-center">
                    <h5 class="fw-bold text-accent mb-2"><i class="ph ph-paper-plane-right me-2"></i>8. Kirim Laporan Harian</h5>
                    <p class="text-muted small mb-4">Setelah disimpan, sistem menghasilkan kode verifikasi unik untuk validasi Admin/Owner.</p>
                    <div class="d-flex justify-content-center gap-2">
                        <a href="{{ route('daily-reports.index') }}" class="btn btn-light border">Batal</a>
                        <button type="submit" class="btn btn-success px-4">Simpan & Kirim Laporan</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function laporanKasir() {
        const draftKey = 'sb_draft_daily_report_{{ auth()->id() }}';
        const hasServerOldInput = @json(session()->hasOldInput());

        return {
            uangKecil: {{ old('uang_kecil', 0) }},
            uangBesar: {{ old('uang_besar', 0) }},
            transfer: {{ old('transfer', 0) }},
            hasChanges: false,
            restoredDraft: false,
            init() {
                const formEl = document.getElementById('dailyReportForm');
                if (!formEl) return;

                if (!hasServerOldInput) {
                    this.restoreDraft(formEl);
                }

                const markDirty = (event) => {
                    if (event && event.isTrusted === false) return;
                    this.hasChanges = true;
                };
                formEl.addEventListener('input', markDirty);
                formEl.addEventListener('change', markDirty);

                formEl.addEventListener('submit', () => {
                    this.hasChanges = false;
                    this.restoredDraft = false;
                    try {
                        localStorage.removeItem(draftKey);
                    } catch (e) {}
                    if (typeof window.sbClearFormGuardBypass === 'function') {
                        window.sbClearFormGuardBypass();
                    }
                });

                if (typeof window.sbRegisterFormGuard === 'function') {
                    window.sbRegisterFormGuard({
                        key: 'daily_report',
                        label: 'Laporan Harian',
                        isDirty: () => this.hasChanges,
                        saveDraft: () => this.saveDraft(formEl),
                        discardDraft: () => this.discardDraft(false),
                    });
                }
            },
            collectFormValues(formEl) {
                const fields = {};
                const elements = formEl.querySelectorAll('input, textarea, select');
                elements.forEach((el) => {
                    const name = el.getAttribute('name');
                    if (!name || name === '_token' || el.type === 'file') return;

                    if (el.type === 'checkbox') {
                        if (!Array.isArray(fields[name])) {
                            fields[name] = [];
                        }
                        if (el.checked) {
                            fields[name].push(el.value || 'on');
                        }
                    } else if (el.type === 'radio') {
                        if (el.checked) {
                            fields[name] = el.value;
                        }
                    } else {
                        fields[name] = el.value;
                    }
                });
                return fields;
            },
            saveDraft(formEl) {
                const targetForm = formEl || document.getElementById('dailyReportForm');
                if (!targetForm) return;
                const payload = {
                    saved_at: Date.now(),
                    uangKecil: Number(this.uangKecil) || 0,
                    uangBesar: Number(this.uangBesar) || 0,
                    transfer: Number(this.transfer) || 0,
                    fields: this.collectFormValues(targetForm),
                };
                try {
                    localStorage.setItem(draftKey, JSON.stringify(payload));
                } catch (e) {}
                this.hasChanges = false;
            },
            restoreDraft(formEl) {
                let raw = null;
                try {
                    raw = localStorage.getItem(draftKey);
                } catch (e) {
                    raw = null;
                }
                if (!raw) return;

                let parsed = null;
                try {
                    parsed = JSON.parse(raw);
                } catch (e) {
                    return;
                }
                if (!parsed || typeof parsed !== 'object' || !parsed.fields) return;

                const fields = parsed.fields;
                const elements = formEl.querySelectorAll('input, textarea, select');
                elements.forEach((el) => {
                    const name = el.getAttribute('name');
                    if (!name || name === '_token' || el.type === 'file') return;
                    if (!Object.prototype.hasOwnProperty.call(fields, name)) return;

                    const val = fields[name];
                    if (el.type === 'checkbox') {
                        const arr = Array.isArray(val) ? val : [];
                        el.checked = arr.includes(el.value || 'on');
                    } else if (el.type === 'radio') {
                        el.checked = el.value === val;
                    } else {
                        el.value = val ?? '';
                    }
                });

                this.uangKecil = Number(parsed.uangKecil ?? fields.uang_kecil ?? 0) || 0;
                this.uangBesar = Number(parsed.uangBesar ?? fields.uang_besar ?? 0) || 0;
                this.transfer = Number(parsed.transfer ?? fields.transfer ?? 0) || 0;
                this.restoredDraft = true;
                this.hasChanges = true;
            },
            discardDraft(resetForm) {
                try {
                    localStorage.removeItem(draftKey);
                } catch (e) {}
                this.hasChanges = false;
                this.restoredDraft = false;
                if (resetForm) {
                    const formEl = document.getElementById('dailyReportForm');
                    if (formEl) {
                        formEl.reset();
                    }
                    this.uangKecil = 0;
                    this.uangBesar = 0;
                    this.transfer = 0;
                }
            },
            get totalKasir() {
                return (Number(this.uangKecil) || 0) + (Number(this.uangBesar) || 0) + (Number(this.transfer) || 0);
            },
            formatRupiah(value) {
                return new Intl.NumberFormat('id-ID').format(value || 0);
            },
            async fetchPosSummary() {
                const dateEl = document.querySelector('input[name="date"]');
                const d = dateEl ? dateEl.value : '';
                try {
                    const res = await fetch(`{{ route('daily-reports.pos-summary') }}?date=${encodeURIComponent(d)}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.uangKecil = Number(data.uang_kecil || 0);
                    this.uangBesar = Number(data.uang_besar || 0);
                    this.transfer = Number(data.transfer || 0);
                    this.hasChanges = true;
                } catch (e) {}
            }
        }
    }
</script>
@endpush
