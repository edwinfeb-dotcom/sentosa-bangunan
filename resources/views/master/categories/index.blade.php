@extends('layouts.app')

@section('title', 'Master Kategori')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Master Kategori</h2>
        <p class="page-subtitle">Kelola daftar kategori produk toko Anda.</p>
    </div>
    <a href="{{ route('master.categories.create') }}" class="btn btn-primary">
        <i class="ph ph-plus"></i> Tambah Kategori
    </a>
</div>

<!-- Card Tabel -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table sb-responsive-table">
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th>Nama Kategori</th>
                        <th>Status</th>
                        <th width="15%" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $index => $category)
                    <tr>
                        <td class="text-muted" data-label="No">{{ $categories->firstItem() + $index }}</td>
                        <td class="fw-semibold text-dark" data-label="Nama Kategori">{{ $category->name }}</td>
                        <td data-label="Status">
                            @if($category->is_active)
                                <span class="badge bg-success bg-opacity-10 text-success">Aktif</span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end" data-label="Aksi">
                            <div class="sb-row-actions">
                                <a href="{{ route('master.categories.edit', $category->id) }}" class="btn btn-sm btn-light border" title="Edit">
                                    <i class="ph ph-pencil-simple text-primary"></i>
                                </a>
                                <div class="sb-btn-divider" aria-hidden="true"></div>
                                <form action="{{ route('master.categories.destroy', $category->id) }}" method="POST" class="d-inline" data-sb-confirm="Yakin ingin menghapus kategori ini?" data-sb-item="{{ $category->name }}">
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
                        <td colspan="4" class="text-center py-5 text-muted sb-empty-cell">
                            <i class="ph ph-folder-open fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            Belum ada data kategori.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($categories->hasPages())
    <div class="card-footer bg-white border-top pt-3">
        {{ $categories->links() }}
    </div>
    @endif
</div>
@endsection