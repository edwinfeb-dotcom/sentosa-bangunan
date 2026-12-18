@extends('layouts.app')

@section('title', 'Master Satuan Barang')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Master Satuan</h2>
        <p class="page-subtitle">Kelola daftar satuan baku produk (Sak, Dus, Batang, Lembar, m³, dll.) untuk katalog dan POS.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUnitModal">
        <i class="ph ph-plus"></i> Tambah Satuan
    </button>
</div>

@include('partials.inventory-tabs')

<div class="card mb-4">
    <div class="card-body p-3">
        <form action="{{ route('master.units.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Cari Satuan</label>
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Ketik nama atau simbol satuan...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Cari</button>
                <a href="{{ route('master.units.index') }}" class="btn btn-light border">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table sb-responsive-table">
                <thead>
                    <tr>
                        <th width="6%">No</th>
                        <th>Nama Satuan</th>
                        <th>Simbol</th>
                        <th>Keterangan</th>
                        <th class="text-center">Dipakai Produk</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($units as $idx => $unit)
                    @php $usedCount = $usageCounts[strtolower($unit->name)] ?? 0; @endphp
                    <tr>
                        <td class="text-muted tabular-nums" data-label="No">{{ $units->firstItem() + $idx }}</td>
                        <td class="fw-bold text-dark" data-label="Nama Satuan">{{ $unit->name }}</td>
                        <td data-label="Simbol"><span class="badge bg-secondary bg-opacity-10 text-secondary font-monospace">{{ $unit->symbol ?: '-' }}</span></td>
                        <td class="text-muted" data-label="Keterangan">{{ $unit->description ?: '-' }}</td>
                        <td class="text-center tabular-nums" data-label="Dipakai Produk">
                            <span class="badge bg-info bg-opacity-10 text-info">{{ $usedCount }} Produk</span>
                        </td>
                        <td data-label="Status">
                            <span class="badge {{ $unit->is_active ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' }}">
                                {{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-end" data-label="Aksi">
                            <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#editUnitModal{{ $unit->id }}" title="Edit Satuan">
                                <i class="ph ph-pencil-simple text-accent"></i>
                            </button>
                            <form action="{{ route('master.units.destroy', $unit->id) }}" method="POST" class="d-inline" data-sb-confirm="Hapus satuan ini?" data-sb-item="{{ $unit->name }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border" title="Hapus Satuan">
                                    <i class="ph ph-trash text-danger"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted sb-empty-cell">
                            <i class="ph ph-ruler fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada data satuan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($units->hasPages())
        <div class="card-footer bg-white">{{ $units->links() }}</div>
    @endif
</div>

<!-- Modal Tambah Satuan -->
<div class="modal fade" id="addUnitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Satuan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('master.units.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Nama Satuan</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Kubik, Karung, Paket" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Simbol Singkat (Opsional)</label>
                        <input type="text" name="symbol" class="form-control" placeholder="Contoh: m3, krg, pkt">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="description" class="form-control" placeholder="Contoh: Satuan penjualan material curah">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addUnitActive" checked>
                        <label class="form-check-label" for="addUnitActive">Satuan Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Satuan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($units as $unit)
<div class="modal fade" id="editUnitModal{{ $unit->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Satuan: {{ $unit->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('master.units.update', $unit->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Nama Satuan</label>
                        <input type="text" name="name" class="form-control" value="{{ $unit->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Simbol Singkat</label>
                        <input type="text" name="symbol" class="form-control" value="{{ $unit->symbol }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="description" class="form-control" value="{{ $unit->description }}">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editUnitActive{{ $unit->id }}" {{ $unit->is_active ? 'checked' : '' }}>
                        <label class="form-check-label" for="editUnitActive{{ $unit->id }}">Satuan Aktif</label>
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
@endsection
