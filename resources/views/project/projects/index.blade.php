@extends('layouts.app')

@section('title', 'Proyek & Material Kontraktor')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Proyek Kontraktor & Material</h2>
        <p class="page-subtitle">Pantau pagu anggaran kontraktor dan realisasi pemakaian material toko.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#importProjectsModal">
            <i class="ph ph-upload-simple"></i> Import Excel Proyek
        </button>
        <a href="{{ route('project.projects.create') }}" class="btn btn-primary">
            <i class="ph ph-plus"></i> Tambah Proyek
        </a>
    </div>
</div>

@include('partials.customer-project-tabs')

<!-- Ringkasan KPI Proyek -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Proyek Aktif</div>
                <div class="stat-value text-accent tabular-nums">{{ $activeProjectsCount ?? 0 }}</div>
            </div>
            <div class="stat-icon text-accent"><i class="ph ph-briefcase" aria-hidden="true"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Total Pagu Anggaran</div>
                <div class="stat-value text-dark fs-5 tabular-nums">Rp {{ number_format($totalProjectBudget ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="stat-icon text-dark"><i class="ph ph-coins" aria-hidden="true"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Realisasi Material</div>
                <div class="stat-value text-primary fs-5 tabular-nums">Rp {{ number_format($totalProjectRealization ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="stat-icon text-primary"><i class="ph ph-bricks" aria-hidden="true"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Sisa Pagu Berjalan</div>
                <div class="stat-value text-success fs-5 tabular-nums">Rp {{ number_format($totalProjectRemainingBudget ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="stat-icon text-success"><i class="ph ph-check-circle" aria-hidden="true"></i></div>
        </div>
    </div>
</div>

<div x-data="{ projTab: '{{ $activeTab ?? 'projects' }}' }">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <button type="button" class="btn btn-sm" :class="projTab === 'projects' ? 'btn-dark' : 'btn-light border'" @click="projTab = 'projects'">
            <i class="ph ph-briefcase"></i> Daftar Proyek &amp; Material
        </button>
        <button type="button" class="btn btn-sm" :class="projTab === 'loans' ? 'btn-dark' : 'btn-light border'" @click="projTab = 'loans'">
            <i class="ph ph-hand-coins"></i> Kasbon &amp; Pinjaman Tukang ({{ $loans->total() }})
        </button>
    </div>

<div x-show="projTab === 'projects'" x-transition.opacity>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Proyek</th>
                        <th>Kontraktor</th>
                        <th>Pagu Anggaran</th>
                        <th>Realisasi Material</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($projects as $project)
                    @php
                        $used = (float) ($project->materials_sum_subtotal ?? 0);
                        $pct = $project->budget > 0 ? min(100, round(($used / $project->budget) * 100, 1)) : 0;
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-bold text-dark">{{ $project->name }}</div>
                            <small class="text-muted">Mulai: {{ $project->start_date->format('d/m/Y') }}</small>
                        </td>
                        <td>
                            @if($project->customer)
                                <span class="fw-medium">{{ $project->customer->name }}</span>
                            @else
                                <span class="badge bg-dark text-white">Proyek Internal Owner</span>
                            @endif
                        </td>
                        <td class="fw-semibold">Rp {{ number_format($project->budget, 0, ',', '.') }}</td>
                        <td style="min-width: 190px;">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold text-primary">Rp {{ number_format($used, 0, ',', '.') }}</span>
                                <span class="text-muted">{{ $pct }}%</span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar {{ $pct >= 90 ? 'bg-danger' : 'bg-primary' }}" style="width: {{ $pct }}%;"></div>
                            </div>
                        </td>
                        <td>
                            @if($project->status === 'active')
                                <span class="badge bg-success bg-opacity-10 text-success">Berjalan</span>
                            @elseif($project->status === 'completed')
                                <span class="badge bg-primary bg-opacity-10 text-primary">Selesai</span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger">Batal</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('project.projects.show', $project->id) }}" class="btn btn-sm btn-primary" title="Realisasi Material">
                                <i class="ph ph-bricks"></i> Material
                            </a>
                            <a href="{{ route('project.projects.edit', $project->id) }}" class="btn btn-sm btn-light border" title="Edit">
                                <i class="ph ph-pencil-simple text-primary"></i>
                            </a>
                            <form action="{{ route('project.projects.destroy', $project->id) }}" method="POST" class="d-inline" data-sb-confirm="Yakin ingin menghapus proyek ini?" data-sb-item="{{ $project->name }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border" title="Hapus">
                                    <i class="ph ph-trash text-danger"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="ph ph-briefcase fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada data proyek.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($projects->hasPages())
        <div class="card-footer bg-white">{{ $projects->links() }}</div>
    @endif
</div>
</div>

<!-- Tab Kasbon & Pinjaman Tukang -->
<div x-show="projTab === 'loans'" x-transition.opacity>
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="ph ph-hand-coins text-accent me-2"></i>Daftar Kasbon &amp; Pinjaman Tukang Proyek</span>
            <small class="text-muted">Pilih proyek pada tab Daftar Proyek untuk mencairkan kasbon tukang baru.</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table sb-responsive-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama Tukang &amp; Proyek</th>
                            <th class="text-end">Kasbon</th>
                            <th class="text-end">Dibayar</th>
                            <th class="text-end">Sisa</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($loans as $loan)
                        @php $rem = max(0, (float) $loan->amount - (float) $loan->paid_amount); @endphp
                        <tr>
                            <td class="tabular-nums" data-label="Tanggal">{{ $loan->loan_date->format('d/m/Y') }}</td>
                            <td data-label="Tukang & Proyek">
                                <div class="fw-bold text-dark">{{ $loan->worker_name }}</div>
                                <small class="text-muted">{{ $loan->project->name ?? '-' }}</small>
                            </td>
                            <td class="text-end tabular-nums" data-label="Kasbon">Rp {{ number_format($loan->amount, 0, ',', '.') }}</td>
                            <td class="text-end text-success tabular-nums" data-label="Dibayar">Rp {{ number_format($loan->paid_amount, 0, ',', '.') }}</td>
                            <td class="text-end fw-bold {{ $rem > 0 ? 'text-danger' : 'text-success' }} tabular-nums" data-label="Sisa">Rp {{ number_format($rem, 0, ',', '.') }}</td>
                            <td data-label="Status">
                                @if($loan->status === 'paid')
                                    <span class="badge bg-success bg-opacity-10 text-success">Lunas</span>
                                @elseif($loan->status === 'partial')
                                    <span class="badge bg-info bg-opacity-10 text-info">Sebagian</span>
                                @else
                                    <span class="badge bg-warning bg-opacity-10 text-warning">Belum Lunas</span>
                                @endif
                            </td>
                            <td class="text-end" data-label="Aksi">
                                @if($loan->project)
                                    <a href="{{ route('project.projects.show', $loan->project->id) }}#kasbon-tukang" class="btn btn-sm btn-light border">
                                        <i class="ph ph-arrow-right"></i> Detail / Bayar
                                    </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted sb-empty-cell">
                                Belum ada catatan kasbon tukang proyek.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($loans->hasPages())
            <div class="card-footer bg-white">{{ $loans->links() }}</div>
        @endif
    </div>
</div>
</div>

<div class="modal fade" id="importProjectsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Import Master Proyek dari Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('project.projects.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-info border-0 small mb-3">
                        <div class="fw-bold mb-1">Mendukung File <code>MASTER PROJECT SENTOSA (.xlsx)</code>:</div>
                        Sistem hanya mem-parsing sheet <code>MASTER</code> (<code>NAMA</code>, <code>SUMBER</code>, <code>DEPO</code>, <code>DEBET</code>, <code>SALDO</code>) sehingga tetap ringan dan tidak membebani memori server.
                    </div>
                    <label class="form-label fw-semibold">Pilih File Excel (.xlsx, .xlsm, .xls, .csv)</label>
                    <input type="file" name="file" class="form-control" accept=".xlsx,.xlsm,.xls,.csv" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="ph ph-upload-simple"></i> Upload &amp; Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
