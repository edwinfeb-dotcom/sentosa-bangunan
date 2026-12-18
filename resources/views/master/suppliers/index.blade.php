@extends('layouts.app')

@section('title', 'Master Supplier')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Master Supplier</h2>
        <p class="page-subtitle">Kelola data pemasok barang toko Anda.</p>
    </div>
    <a href="{{ route('master.suppliers.create') }}" class="btn btn-primary">
        <i class="ph ph-plus"></i> Tambah Supplier
    </a>
</div>

@include('partials.inventory-tabs')

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table sb-responsive-table">
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th>Nama Supplier</th>
                        <th>Telepon</th>
                        <th>Status</th>
                        <th width="15%" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $index => $supplier)
                    <tr>
                        <td class="text-muted" data-label="No">{{ $suppliers->firstItem() + $index }}</td>
                        <td class="fw-semibold text-dark" data-label="Nama Supplier">{{ $supplier->name }}</td>
                        <td data-label="Telepon">{{ $supplier->phone ?? '-' }}</td>
                        <td data-label="Status">
                            @if($supplier->is_active)
                                <span class="badge bg-success bg-opacity-10 text-success">Aktif</span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end" data-label="Aksi">
                            <div class="sb-row-actions">
                                <a href="{{ route('master.suppliers.show', $supplier->id) }}" class="btn btn-sm btn-light border" title="Detail &amp; Riwayat">
                                    <i class="ph ph-eye text-dark"></i>
                                </a>
                                <a href="{{ route('master.suppliers.edit', $supplier->id) }}" class="btn btn-sm btn-light border" title="Edit">
                                    <i class="ph ph-pencil-simple text-primary"></i>
                                </a>
                                <div class="sb-btn-divider" aria-hidden="true"></div>
                                <form action="{{ route('master.suppliers.destroy', $supplier->id) }}" method="POST" class="d-inline" data-sb-confirm="Yakin ingin menghapus supplier ini?" data-sb-item="{{ $supplier->name }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border" title="Hapus">
                                        <i class="ph ph-trash text-danger"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted sb-empty-cell">
                            <i class="ph ph-truck fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            Belum ada data supplier.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($suppliers->hasPages())
    <div class="card-footer bg-white border-top pt-3">
        {{ $suppliers->links() }}
    </div>
    @endif
</div>
@endsection