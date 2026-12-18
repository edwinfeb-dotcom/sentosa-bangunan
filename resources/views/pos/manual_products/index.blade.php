@extends('layouts.app')

@section('title', 'List Barang Manual (POS)')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">List Barang Manual Kasir</h2>
        <p class="page-subtitle">Daftar item cepat non-SKU (jasa potong, barang ecer lepas, material curah) yang langsung bisa dipilih di POS.</p>
    </div>
    <div class="d-flex gap-2">
        @if(in_array(auth()->user()->role, ['owner', 'admin', 'super_admin', 'kasir']))
            <a href="{{ route('pos.session.index') }}" class="btn btn-outline-dark">
                <i class="ph ph-desktop"></i> Buka Kasir (POS)
            </a>
        @endif
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addManualModal">
            <i class="ph ph-plus"></i> Tambah Item Manual
        </button>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Preset Barang Manual di Kasir</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table sb-responsive-table">
                        <thead>
                            <tr>
                                <th>Nama Item</th>
                                <th>Satuan</th>
                                <th class="text-end">Harga Baku</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($manualProducts as $mp)
                            <tr>
                                <td data-label="Nama Item">
                                    <div class="fw-bold text-dark">{{ $mp->name }}</div>
                                    @if($mp->notes)<small class="text-muted">{{ $mp->notes }}</small>@endif
                                </td>
                                <td data-label="Satuan">{{ $mp->unit }}</td>
                                <td class="text-end fw-semibold tabular-nums" data-label="Harga">Rp {{ number_format($mp->default_price, 0, ',', '.') }}</td>
                                <td data-label="Status">
                                    <span class="badge {{ $mp->is_active ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' }}">
                                        {{ $mp->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end" data-label="Aksi">
                                    <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#editManualModal{{ $mp->id }}">
                                        <i class="ph ph-pencil-simple text-accent"></i>
                                    </button>
                                    <form action="{{ route('pos.manual-products.destroy', $mp->id) }}" method="POST" class="d-inline" data-sb-confirm="Hapus preset item manual ini?" data-sb-item="{{ $mp->name }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger">
                                            <i class="ph ph-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted sb-empty-cell">
                                    Belum ada preset barang manual.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($manualProducts->hasPages())
                <div class="card-footer bg-white">{{ $manualProducts->links() }}</div>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Riwayat Item Manual Terjual di POS</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table sb-responsive-table">
                        <thead>
                            <tr>
                                <th>Struk &amp; Tgl</th>
                                <th>Item Manual</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentManualSales as $row)
                            <tr>
                                <td data-label="Struk">
                                    @if($row->sale)
                                        <a href="{{ route('pos.receipt', $row->sale->id) }}" class="fw-bold text-accent font-monospace text-decoration-none">{{ $row->sale->invoice_number }}</a>
                                    @endif
                                    <div class="small text-muted tabular-nums">{{ $row->created_at->format('d/m/Y H:i') }}</div>
                                </td>
                                <td data-label="Item Manual">
                                    <div class="fw-semibold text-dark">{{ $row->manual_name }}</div>
                                    <small class="text-muted">Kasir: {{ $row->sale->cashier->name ?? '-' }}</small>
                                </td>
                                <td class="text-center tabular-nums" data-label="Qty">{{ $row->qty }} {{ $row->unit_label }}</td>
                                <td class="text-end fw-bold tabular-nums" data-label="Subtotal">Rp {{ number_format($row->subtotal, 0, ',', '.') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted sb-empty-cell">
                                    Belum ada penjualan barang manual.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($recentManualSales->hasPages())
                <div class="card-footer bg-white">{{ $recentManualSales->links() }}</div>
            @endif
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="addManualModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Item Manual POS</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pos.manual-products.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Nama Item / Jasa</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Ongkos Potong Kayu, Pasir Lepas..." required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-5">
                            <label class="form-label">Satuan</label>
                            <input type="text" name="unit" class="form-control" value="Pcs" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label">Harga Baku (Rp)</label>
                            <input type="number" name="default_price" class="form-control tabular-nums" min="0" value="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan Singkat (Opsional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="Harga dapat disesuaikan lagi saat transaksi">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addMpActive" checked>
                        <label class="form-check-label" for="addMpActive">Tampilkan di Pilihan POS</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($manualProducts as $mp)
<div class="modal fade" id="editManualModal{{ $mp->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Item Manual: {{ $mp->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pos.manual-products.update', $mp->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Nama Item / Jasa</label>
                        <input type="text" name="name" class="form-control" value="{{ $mp->name }}" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-5">
                            <label class="form-label">Satuan</label>
                            <input type="text" name="unit" class="form-control" value="{{ $mp->unit }}" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label">Harga Baku (Rp)</label>
                            <input type="number" name="default_price" class="form-control tabular-nums" min="0" value="{{ (float) $mp->default_price }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan</label>
                        <input type="text" name="notes" class="form-control" value="{{ $mp->notes }}">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editMpActive{{ $mp->id }}" {{ $mp->is_active ? 'checked' : '' }}>
                        <label class="form-check-label" for="editMpActive{{ $mp->id }}">Tampilkan di Pilihan POS</label>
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
