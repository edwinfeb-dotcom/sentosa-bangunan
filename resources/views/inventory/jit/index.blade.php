@extends('layouts.app')

@section('title', 'JIT / Titip Beli Barang')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">JIT (Just-In-Time) / Titip Beli</h2>
        <p class="page-subtitle">Catat pengadaan barang mendadak atau pesanan khusus pelanggan di luar Purchase Order reguler.</p>
    </div>
    @if(!auth()->user()->isSuperAdmin())
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addJitModal">
        <i class="ph ph-plus"></i> Catat JIT / Titip Beli
    </button>
    @endif
</div>

@include('partials.inventory-tabs')

<div class="row g-3 mb-4">
    @if(!auth()->user()->isSuperAdmin())
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-label">Total Belanja JIT Aktif</div>
            <div class="stat-value text-accent tabular-nums">Rp {{ number_format($totalActiveJit, 0, ',', '.') }}</div>
        </div>
    </div>
    @endif
    <div class="{{ auth()->user()->isSuperAdmin() ? 'col-12' : 'col-md-8' }}">
        <div class="card h-100">
            <div class="card-body p-3 d-flex align-items-end">
                <form action="{{ route('inventory.jit.index') }}" method="GET" class="row g-2 w-100 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label">Cari Kode / Barang / Pemasok</label>
                        <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="JIT-..., nama barang...">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu Beli</option>
                            <option value="purchased" {{ request('status') === 'purchased' ? 'selected' : '' }}>Sudah Dibeli</option>
                            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai Diserahkan</option>
                            <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Batal</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                        <a href="{{ route('inventory.jit.index') }}" class="btn btn-light border">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table sb-responsive-table">
                <thead>
                    <tr>
                        <th>Kode &amp; Tgl</th>
                        <th>Barang Titip Beli</th>
                        <th>Pemasok / Sumber</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Total Biaya</th>
                        <th>Status</th>
                        @if(!auth()->user()->isSuperAdmin())
                        <th class="text-end">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($jitPurchases as $jit)
                    <tr>
                        <td data-label="Kode & Tgl">
                            <div class="fw-bold text-accent font-monospace">{{ $jit->code }}</div>
                            <small class="text-muted tabular-nums">{{ $jit->purchase_date->format('d/m/Y') }}</small>
                        </td>
                        <td data-label="Barang">
                            <div class="fw-semibold text-dark">{{ $jit->item_name }}</div>
                            @if($jit->notes)<small class="text-muted">{{ $jit->notes }}</small>@endif
                        </td>
                        <td data-label="Pemasok">
                            <div>{{ $jit->supplier->name ?? $jit->supplier_name ?? '-' }}</div>
                            @if($jit->wallet)<small class="text-muted">Kas: {{ $jit->wallet->name }}</small>@endif
                        </td>
                        <td class="text-center tabular-nums" data-label="Qty">{{ $jit->qty }} {{ $jit->unit }}</td>
                        <td class="text-end fw-bold tabular-nums" data-label="Total Biaya">
                            @if(!auth()->user()->isSuperAdmin())
                                Rp {{ number_format($jit->total_amount, 0, ',', '.') }}
                            @else
                                -
                            @endif
                        </td>
                        <td data-label="Status">
                            @if($jit->status === 'pending')
                                <span class="badge bg-warning bg-opacity-10 text-warning">Menunggu Beli</span>
                            @elseif($jit->status === 'purchased')
                                <span class="badge bg-info bg-opacity-10 text-info">Sudah Dibeli</span>
                            @elseif($jit->status === 'completed')
                                <span class="badge bg-success bg-opacity-10 text-success">Selesai</span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger">Batal</span>
                            @endif
                        </td>
                        @if(!auth()->user()->isSuperAdmin())
                        <td class="text-end" data-label="Aksi">
                            <div class="sb-row-actions">
                                <form action="{{ route('inventory.jit.status', $jit->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <select name="status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()" aria-label="Ubah status JIT">
                                        <option value="pending" {{ $jit->status === 'pending' ? 'selected' : '' }}>Menunggu</option>
                                        <option value="purchased" {{ $jit->status === 'purchased' ? 'selected' : '' }}>Sudah Dibeli</option>
                                        <option value="completed" {{ $jit->status === 'completed' ? 'selected' : '' }}>Selesai</option>
                                        <option value="cancelled" {{ $jit->status === 'cancelled' ? 'selected' : '' }}>Batal</option>
                                    </select>
                                </form>
                                <form action="{{ route('inventory.jit.destroy', $jit->id) }}" method="POST" class="d-inline" data-sb-confirm="Hapus catatan JIT ini? Mutasi kas terkait ikut dibatalkan." data-sb-item="{{ $jit->code }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus JIT">
                                        <i class="ph ph-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isSuperAdmin() ? 6 : 7 }}" class="text-center py-5 text-muted sb-empty-cell">
                            <i class="ph ph-bag fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada transaksi JIT / Titip Beli.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($jitPurchases->hasPages())
        <div class="card-footer bg-white">{{ $jitPurchases->links() }}</div>
    @endif
</div>

@if(!auth()->user()->isSuperAdmin())
<div class="modal fade" id="addJitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Catat Pembelian JIT / Titip Beli</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('inventory.jit.store') }}" method="POST" x-data="{ qty: 1, price: 0 }">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Nama Barang Titip Beli</label>
                        <input type="text" name="item_name" class="form-control" placeholder="Contoh: Keran khusus pesanan proyek..." required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Supplier Terdaftar (Opsional)</label>
                            <select name="supplier_id" class="form-select">
                                <option value="">-- Toko / Vendor Luar --</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Atau Nama Toko Beli</label>
                            <input type="text" name="supplier_name" class="form-control" placeholder="Contoh: Toko Jaya">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-3">
                            <label class="form-label">Qty</label>
                            <input type="number" name="qty" x-model.number="qty" class="form-control tabular-nums" min="1" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label">Satuan</label>
                            <input type="text" name="unit" class="form-control" value="Pcs" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label">Harga Beli Satuan (Rp)</label>
                            <input type="number" name="unit_price" x-model.number="price" class="form-control tabular-nums" min="0" required>
                        </div>
                    </div>
                    <div class="p-2 px-3 rounded border mb-3 d-flex justify-content-between small" style="background-color: var(--sb-card-header);">
                        <span class="text-muted">Total Pembayaran JIT:</span>
                        <strong class="text-accent tabular-nums" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format((Number(qty)||0)*(Number(price)||0))"></strong>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="purchase_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="purchased">Sudah Dibeli (Potong Kas)</option>
                                <option value="pending">Rencana Beli</option>
                                <option value="completed">Selesai Diserahkan</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sumber Dompet / Kas (Opsional)</label>
                        <select name="wallet_id" class="form-select">
                            <option value="">-- Tanpa Potong Kas Otomatis --</option>
                            @foreach($wallets as $w)
                                <option value="{{ $w->id }}">{{ $w->name }} (Rp {{ number_format($w->current_balance, 0, ',', '.') }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Keterangan pemesan / nota..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan JIT</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
