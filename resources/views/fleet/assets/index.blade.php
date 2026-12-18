@extends('layouts.app')

@section('title', 'Register Aset & Depresiasi')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Register Aset & Penyusutan</h2>
        <p class="page-subtitle">Catat aset tetap toko (gedung, kendaraan, komputer) dan hitung nilai penyusutan garis lurus.</p>
    </div>
    <a href="{{ route('fleet.assets.create') }}" class="btn btn-primary">
        <i class="ph ph-plus"></i> Tambah Aset
    </a>
</div>

<div x-data="{ assetTab: '{{ $activeTab ?? 'assets' }}' }">
    <nav class="sb-module-tabs" aria-label="Menu Armada &amp; Aset">
        <button type="button" class="sb-module-tab" :class="assetTab === 'assets' ? 'is-active' : ''" @click="assetTab = 'assets'">
            <i class="ph ph-buildings"></i> <span>Register Aset</span>
        </button>
        <button type="button" class="sb-module-tab" :class="assetTab === 'checklist' ? 'is-active' : ''" @click="assetTab = 'checklist'">
            <i class="ph ph-list-checks"></i> <span>Checklist Rutin Aset ({{ $checklists->total() }})</span>
        </button>
        <a href="{{ route('fleet.vehicles.index') }}" class="sb-module-tab">
            <i class="ph ph-truck"></i> <span>Armada</span>
        </a>
        <a href="{{ route('fleet.jobs.index') }}" class="sb-module-tab">
            <i class="ph ph-map-pin"></i> <span>Perjalanan Armada</span>
        </a>
    </nav>

<div x-show="assetTab === 'assets'" x-transition.opacity>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Total Harga Perolehan</div>
            <div class="stat-value">Rp {{ number_format($summary['total_acquisition'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Akumulasi Penyusutan</div>
            <div class="stat-value text-danger">Rp {{ number_format($summary['total_accumulated_depreciation'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Total Nilai Buku Saat Ini</div>
            <div class="stat-value text-primary">Rp {{ number_format($summary['total_book_value'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Beban Penyusutan / Bulan</div>
            <div class="stat-value text-warning">Rp {{ number_format($summary['monthly_depreciation'], 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode & Nama Aset</th>
                        <th>Kategori</th>
                        <th>Tgl Beli</th>
                        <th>Harga Perolehan</th>
                        <th>Penyusutan / Bln</th>
                        <th>Nilai Buku</th>
                        <th>Kondisi</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assets as $asset)
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $asset->name }}</div>
                                <small class="text-muted font-monospace">{{ $asset->code }} • Umur {{ $asset->useful_life_years }} thn</small>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $asset->category }}</span></td>
                            <td>{{ $asset->purchase_date->format('d/m/Y') }}</td>
                            <td class="fw-semibold">Rp {{ number_format($asset->purchase_price, 0, ',', '.') }}</td>
                            <td class="text-danger">Rp {{ number_format($asset->monthly_depreciation, 0, ',', '.') }}</td>
                            <td class="fw-bold text-primary">Rp {{ number_format($asset->book_value, 0, ',', '.') }}</td>
                            <td>
                                @if($asset->condition === 'baik')
                                    <span class="badge bg-success bg-opacity-10 text-success">Baik</span>
                                @elseif($asset->condition === 'perlu_perbaikan')
                                    <span class="badge bg-warning bg-opacity-10 text-warning">Perlu Perbaikan</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger">Rusak</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('fleet.assets.edit', $asset->id) }}" class="btn btn-sm btn-light border"><i class="ph ph-pencil-simple text-primary"></i></a>
                                <form action="{{ route('fleet.assets.destroy', $asset->id) }}" method="POST" class="d-inline" data-sb-confirm="Hapus aset ini?" data-sb-item="{{ $asset->name }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border"><i class="ph ph-trash text-danger"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="ph ph-buildings fs-1 d-block mb-2 opacity-50"></i>
                                Belum ada aset terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($assets->hasPages())
        <div class="card-footer bg-white">{{ $assets->links() }}</div>
    @endif
</div>
</div>

<!-- Tab Checklist Rutin Aset -->
<div x-show="assetTab === 'checklist'" x-transition.opacity>
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><i class="ph ph-clipboard-text text-accent me-2"></i>Catat Pemeriksaan Aset</div>
                <div class="card-body p-4">
                    <form action="{{ route('fleet.assets.checklists.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Pilih Aset</label>
                            <select name="asset_id" class="form-select" required>
                                <option value="">-- Pilih Aset Toko --</option>
                                @foreach($allAssets as $a)
                                    <option value="{{ $a->id }}">{{ $a->code }} - {{ $a->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Tgl Pemeriksaan</label>
                                <input type="date" name="check_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Cek Berikutnya</label>
                                <input type="date" name="next_check_date" class="form-control">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Hasil Kondisi</label>
                            <select name="condition_result" class="form-select" required>
                                <option value="baik">Baik / Layak Pakai</option>
                                <option value="perlu_perbaikan">Perlu Perbaikan / Servis</option>
                                <option value="rusak">Rusak</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Catatan Pemeriksaan</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Ganti oli, cek ban, kondisi bangunan..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Simpan Checklist Aset</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Riwayat Checklist Rutin Aset</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table sb-responsive-table">
                            <thead>
                                <tr>
                                    <th>Tgl Cek</th>
                                    <th>Aset</th>
                                    <th>Hasil Kondisi</th>
                                    <th>Catatan</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($checklists as $chk)
                                <tr>
                                    <td class="tabular-nums" data-label="Tgl Cek">
                                        <div class="fw-semibold">{{ $chk->check_date->format('d/m/Y') }}</div>
                                        @if($chk->next_check_date)
                                            <small class="text-muted">Next: {{ $chk->next_check_date->format('d/m/Y') }}</small>
                                        @endif
                                    </td>
                                    <td data-label="Aset">
                                        <div class="fw-bold text-dark">{{ $chk->asset->name ?? '-' }}</div>
                                        <small class="text-muted">{{ $chk->user->name ?? '-' }}</small>
                                    </td>
                                    <td data-label="Kondisi">
                                        @if($chk->condition_result === 'baik')
                                            <span class="badge bg-success bg-opacity-10 text-success">Baik</span>
                                        @elseif($chk->condition_result === 'perlu_perbaikan')
                                            <span class="badge bg-warning bg-opacity-10 text-warning">Perlu Perbaikan</span>
                                        @else
                                            <span class="badge bg-danger bg-opacity-10 text-danger">Rusak</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted" data-label="Catatan">{{ $chk->notes ?: '-' }}</td>
                                    <td class="text-end" data-label="Aksi">
                                        <form action="{{ route('fleet.assets.checklists.destroy', $chk->id) }}" method="POST" class="d-inline" data-sb-confirm="Hapus riwayat checklist aset ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light border text-danger"><i class="ph ph-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted sb-empty-cell">
                                        Belum ada riwayat pemeriksaan aset.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($checklists->hasPages())
                    <div class="card-footer bg-white">{{ $checklists->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
</div>
@endsection
