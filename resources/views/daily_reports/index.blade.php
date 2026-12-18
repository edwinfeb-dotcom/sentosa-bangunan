@extends('layouts.app')

@section('title', 'Laporan Harian')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Laporan Harian Operasional</h2>
        <p class="page-subtitle">Laporan harian kerja per peran staf beserta dokumentasi dan kode verifikasi.</p>
    </div>
    <div class="d-flex gap-2">
        @if(in_array(auth()->user()->role, ['owner', 'admin']))
        <a href="{{ route('daily-reports.export') }}" class="btn btn-outline-success">
            <i class="ph ph-file-xls"></i> Export Excel
        </a>
        @endif
        <a href="{{ route('daily-reports.create') }}" class="btn btn-primary">
            <i class="ph ph-plus"></i> Buat Laporan
        </a>
    </div>
</div>

@if(!empty($todayAuthCode))
<div class="alert border mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: var(--sb-accent-soft); border-color: var(--sb-accent-border) !important;">
    <div class="d-flex flex-wrap align-items-center gap-2 small">
        <i class="ph ph-key text-accent"></i>
        <strong>Kode Otorisasi Edit Laporan Hari Ini:</strong>
        <span class="badge bg-dark text-white font-monospace fs-6">{{ $todayAuthCode }}</span>
        <button type="button"
                class="btn btn-sm btn-light border py-0 px-2"
                onclick="navigator.clipboard?.writeText('{{ $todayAuthCode }}'); if (window.sbToast) window.sbToast('Kode {{ $todayAuthCode }} disalin ke clipboard.', 'success');">
            <i class="ph ph-copy"></i> Salin
        </button>
    </div>
    <span class="small text-muted">Berikan ke petugas hanya jika laporan perlu direvisi.</span>
</div>
@endif

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table sb-responsive-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Petugas</th>
                        @if($canViewCash)
                            <th>Total Kasir</th>
                        @endif
                        <th>Kode Verifikasi</th>
                        <th>Status</th>
                        <th class="text-end">Detail & Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reports as $report)
                    @php
                        $data = $report->report_data ?? [];
                        $submitRole = $data['submitted_role'] ?? $report->user?->role;
                        $submitRules = \App\Models\DailyReport::sectionRulesForRole($submitRole);
                    @endphp
                    <tr>
                        <td class="fw-semibold" data-label="Tanggal">{{ \Carbon\Carbon::parse($report->date)->format('d/m/Y') }}</td>
                        <td data-label="Petugas">
                            <div class="fw-semibold text-dark">{{ $report->user->name ?? '-' }}</div>
                            @if($submitRole)
                                <span class="badge bg-light text-muted border" style="font-size: 0.68rem;">{{ \App\Models\DailyReport::roleDisplayName($submitRole) }}</span>
                            @endif
                        </td>
                        @if($canViewCash)
                            <td class="fw-semibold text-primary" data-label="Total Kasir">
                                @if($submitRules['kasir'] !== false)
                                    Rp {{ number_format($data['laporan_kasir']['total_kasir'] ?? 0, 0, ',', '.') }}
                                @else
                                    <span class="text-muted fw-normal small">Tidak ada (Non-Kasir)</span>
                                @endif
                            </td>
                        @endif
                        <td data-label="Kode Verifikasi">
                            <span class="badge bg-secondary bg-opacity-10 text-dark font-monospace">{{ $report->verification_code }}</span>
                        </td>
                        <td data-label="Status">
                            @if($report->status === 'verified')
                                <span class="badge bg-success bg-opacity-10 text-success">Terverifikasi</span>
                            @else
                                <span class="badge bg-warning bg-opacity-10 text-warning">Menunggu Verifikasi</span>
                            @endif
                        </td>
                        <td class="text-end" data-label="Aksi">
                            <div class="sb-row-actions">
                                <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#detailReportModal{{ $report->id }}">
                                    <i class="ph ph-eye"></i> Detail
                                </button>
                                @if($report->status === 'submitted')
                                    @if(in_array(auth()->user()->role, ['admin', 'owner']))
                                        <form action="{{ route('daily-reports.verify', $report->id) }}" method="POST" class="d-inline-flex gap-1 align-items-center">
                                            @csrf
                                            <input type="text" name="code" class="form-control form-control-sm" placeholder="Kode" required style="width: 96px;">
                                            <button type="submit" class="btn btn-sm btn-success">Verifikasi</button>
                                        </form>
                                    @endif
                                    <div class="sb-btn-divider" aria-hidden="true"></div>
                                    <form action="{{ route('daily-reports.destroy', $report->id) }}" method="POST" class="d-inline" data-sb-confirm="Hapus draft laporan harian ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus Draft">
                                            <i class="ph ph-trash"></i>
                                        </button>
                                    </form>
                                @elseif($report->status === 'verified')
                                    <small class="text-muted">Oleh: {{ $report->verifier->name ?? '-' }}</small>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $canViewCash ? 6 : 5 }}" class="text-center py-5 text-muted sb-empty-cell">
                            <i class="ph ph-clipboard-text fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada laporan harian.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($reports->hasPages())
        <div class="card-footer bg-white">{{ $reports->links() }}</div>
    @endif
</div>

<!-- Detail Modals (di luar tabel agar HTML valid) -->
@foreach($reports as $report)
@php
    $data = $report->report_data ?? [];
    $submitRole = $data['submitted_role'] ?? $report->user?->role;
    $submitRules = \App\Models\DailyReport::sectionRulesForRole($submitRole);
@endphp
<div class="modal fade" id="detailReportModal{{ $report->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Detail Laporan: {{ $report->user->name ?? '-' }} ({{ \Carbon\Carbon::parse($report->date)->format('d/m/Y') }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                @if($canViewCash && $submitRules['kasir'] !== false)
                @php $lk = $data['laporan_kasir'] ?? []; @endphp
                <div class="row g-3 mb-3">
                    <div class="col-md-4"><div class="p-3 bg-light rounded"><strong>Uang Kecil:</strong><br>Rp {{ number_format($lk['uang_kecil'] ?? 0, 0, ',', '.') }}</div></div>
                    <div class="col-md-4"><div class="p-3 bg-light rounded"><strong>Uang Besar:</strong><br>Rp {{ number_format($lk['uang_besar'] ?? 0, 0, ',', '.') }}</div></div>
                    <div class="col-md-4"><div class="p-3 bg-light rounded"><strong>Transfer / QRIS:</strong><br>Rp {{ number_format($lk['transfer'] ?? 0, 0, ',', '.') }}</div></div>
                    <div class="col-6 col-md-3"><div class="p-2 px-3 bg-light rounded small"><strong>K1:</strong> Rp {{ number_format($lk['k1_amount'] ?? 0, 0, ',', '.') }}</div></div>
                    <div class="col-6 col-md-3"><div class="p-2 px-3 bg-light rounded small"><strong>K2:</strong> Rp {{ number_format($lk['k2_amount'] ?? 0, 0, ',', '.') }}</div></div>
                    <div class="col-6 col-md-3"><div class="p-2 px-3 bg-light rounded small"><strong>Modal (-1):</strong> Rp {{ number_format($lk['modal_minus_one'] ?? 0, 0, ',', '.') }}</div></div>
                    <div class="col-6 col-md-3"><div class="p-2 px-3 bg-light rounded small"><strong>Agen Tarik Tunai:</strong> Rp {{ number_format($lk['tarik_tunai_agen'] ?? 0, 0, ',', '.') }}</div></div>
                </div>
                @endif
                @if(!empty($data['retase_pasir_batu']))
                    <div class="mb-3"><strong>Retase Pasir / Batu:</strong> <span class="badge bg-info bg-opacity-10 text-info">{{ $data['retase_pasir_batu'] }} Trip</span></div>
                @endif
                @if(!empty($data['piket']))
                    <div class="mb-3"><strong>1. Piket:</strong><div class="text-muted small">{{ $data['piket'] }}</div></div>
                @endif
                @if(!empty($data['barang_datang']))
                    <div class="mb-3"><strong>3. Barang &amp; Supplier:</strong><div class="text-muted small">{{ $data['barang_datang'] }}</div></div>
                @endif
                @if(!empty($data['cek_aset']))
                    <div class="mb-3"><strong>4. Pemeriksaan Aset:</strong><div class="text-muted small">{{ $data['cek_aset'] }}</div></div>
                @endif
                @if(!empty($data['absensi']))
                    <div class="mb-3"><strong>5. Absensi / Retase:</strong><div class="text-muted small">{{ $data['absensi'] }}</div></div>
                @endif
                @if(!empty($data['ceklis_sore']))
                    <div class="mb-3"><strong>7. Ceklis Sore:</strong><div class="text-muted small">{{ $data['ceklis_sore'] }}</div></div>
                @endif
                @if(!empty($data['checked_items']))
                    <div class="mb-3">
                        <strong>Item Ceklis Tercentang:</strong>
                        <ul class="small text-success mb-0 mt-1">
                            @foreach($data['checked_items'] as $itemLabel)
                                <li>{{ $itemLabel }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if(!empty($data['foto']))
                    <div class="mb-3">
                        <strong>6. Dokumentasi Foto:</strong>
                        <div class="row g-2 mt-1">
                            @foreach($data['foto'] as $fotoPath)
                                <div class="col-4">
                                    <a href="{{ asset('storage/' . $fotoPath) }}" target="_blank">
                                        <img src="{{ asset('storage/' . $fotoPath) }}" class="img-fluid rounded border" style="height: 110px; width: 100%; object-fit: cover;" loading="lazy" decoding="async">
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(in_array(auth()->user()->role, ['owner', 'admin'], true) || (int) $report->user_id === (int) auth()->id())
                <div class="border-top pt-3 mt-3">
                    <div class="fw-bold small text-dark mb-2"><i class="ph ph-pencil-simple me-1 text-accent"></i>Revisi Laporan (Otorisasi Owner 6-Digit)</div>
                    <form action="{{ route('daily-reports.update', $report->id) }}" method="POST" class="row g-2">
                        @csrf
                        @method('PUT')
                        @if($canViewCash && $submitRules['kasir'] !== false)
                            <div class="col-6 col-md-4">
                                <label class="form-label small">Uang Kecil</label>
                                <input type="number" name="uang_kecil" class="form-control form-control-sm" value="{{ $data['laporan_kasir']['uang_kecil'] ?? 0 }}" min="0">
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small">Uang Besar</label>
                                <input type="number" name="uang_besar" class="form-control form-control-sm" value="{{ $data['laporan_kasir']['uang_besar'] ?? 0 }}" min="0">
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small">K1 (Rp)</label>
                                <input type="number" name="k1_amount" class="form-control form-control-sm" value="{{ $data['laporan_kasir']['k1_amount'] ?? 0 }}" min="0">
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small">K2 (Rp)</label>
                                <input type="number" name="k2_amount" class="form-control form-control-sm" value="{{ $data['laporan_kasir']['k2_amount'] ?? 0 }}" min="0">
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small">Modal (-1)</label>
                                <input type="number" name="modal_minus_one" class="form-control form-control-sm" value="{{ $data['laporan_kasir']['modal_minus_one'] ?? 0 }}" min="0">
                            </div>
                        @endif
                        <div class="col-6 col-md-4">
                            <label class="form-label small">Retase Pasir/Batu</label>
                            <input type="number" name="retase_pasir_batu" class="form-control form-control-sm" value="{{ $data['retase_pasir_batu'] ?? 0 }}" min="0">
                        </div>
                        @if(auth()->user()->role !== 'owner')
                        <div class="col-6 col-md-4">
                            <label class="form-label small text-danger fw-bold">Kode Otorisasi Edit (6-Digit)</label>
                            <input type="text" name="edit_auth_code" class="form-control form-control-sm font-monospace" placeholder="6 digit kode" required>
                        </div>
                        @endif
                        <div class="col-12">
                            <button type="submit" class="btn btn-sm btn-primary">Simpan Revisi Laporan</button>
                        </div>
                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endforeach
@endsection
