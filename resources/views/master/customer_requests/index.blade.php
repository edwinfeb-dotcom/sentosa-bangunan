@extends('layouts.app')

@section('title', 'Permintaan Pelanggan')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Permintaan Barang Pelanggan</h2>
        <p class="page-subtitle">Catat pesanan barang khusus atau material yang sedang kosong untuk ditindaklanjuti ke PO/Supplier.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRequestModal">
        <i class="ph ph-plus"></i> Catat Permintaan
    </button>
</div>

@include('partials.customer-project-tabs')

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-label">Permintaan Menunggu Tindak Lanjut</div>
            <div class="stat-value text-accent tabular-nums">{{ $openCount }} Permintaan</div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card h-100">
            <div class="card-body p-3 d-flex align-items-end">
                <form action="{{ route('master.customer-requests.index') }}" method="GET" class="row g-2 w-100 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label">Cari Barang / Pelanggan</label>
                        <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Nama barang / pelanggan...">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Menunggu</option>
                            <option value="ordered" {{ request('status') === 'ordered' ? 'selected' : '' }}>Sudah Dipesan (PO/JIT)</option>
                            <option value="fulfilled" {{ request('status') === 'fulfilled' ? 'selected' : '' }}>Sudah Terpenuhi</option>
                            <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                        <a href="{{ route('master.customer-requests.index') }}" class="btn btn-light border">Reset</a>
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
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Barang Diminta</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Est. Budget</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                    <tr>
                        <td class="tabular-nums" data-label="Tanggal">
                            <div class="fw-semibold">{{ $req->created_at->format('d/m/Y') }}</div>
                            <small class="text-muted">{{ $req->user->name ?? '-' }}</small>
                        </td>
                        <td data-label="Pelanggan">
                            <div class="fw-bold text-dark">{{ $req->customer_name }}</div>
                            @if($req->phone)<small class="text-muted">{{ $req->phone }}</small>@endif
                        </td>
                        <td data-label="Barang Diminta">
                            <div class="fw-semibold text-dark">{{ $req->item_name }}</div>
                            @if($req->notes)<small class="text-muted">{{ $req->notes }}</small>@endif
                        </td>
                        <td class="text-center tabular-nums fw-semibold" data-label="Qty">{{ $req->qty }} {{ $req->unit }}</td>
                        <td class="text-end tabular-nums" data-label="Est. Budget">
                            {{ $req->estimated_budget ? 'Rp ' . number_format($req->estimated_budget, 0, ',', '.') : '-' }}
                        </td>
                        <td data-label="Status">
                            @if($req->status === 'open')
                                <span class="badge bg-warning bg-opacity-10 text-warning">Menunggu</span>
                            @elseif($req->status === 'ordered')
                                <span class="badge bg-info bg-opacity-10 text-info">Sudah Dipesan</span>
                            @elseif($req->status === 'fulfilled')
                                <span class="badge bg-success bg-opacity-10 text-success">Terpenuhi</span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger">Batal</span>
                            @endif
                        </td>
                        <td class="text-end" data-label="Aksi">
                            <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                <form action="{{ route('master.customer-requests.status', $req->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <select name="status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()" aria-label="Ubah status permintaan">
                                        <option value="open" {{ $req->status === 'open' ? 'selected' : '' }}>Menunggu</option>
                                        <option value="ordered" {{ $req->status === 'ordered' ? 'selected' : '' }}>Sudah Dipesan</option>
                                        <option value="fulfilled" {{ $req->status === 'fulfilled' ? 'selected' : '' }}>Terpenuhi</option>
                                        <option value="cancelled" {{ $req->status === 'cancelled' ? 'selected' : '' }}>Batal</option>
                                    </select>
                                </form>
                                @if(!auth()->user()->isSuperAdmin() && $req->status === 'open')
                                    <a href="{{ route('inventory.jit.index') }}" class="btn btn-sm btn-outline-primary" title="Tindak Lanjuti ke JIT / Titip Beli">
                                        <i class="ph ph-bag"></i> JIT
                                    </a>
                                @endif
                                <form action="{{ route('master.customer-requests.destroy', $req->id) }}" method="POST" class="d-inline" data-sb-confirm="Hapus catatan permintaan ini?" data-sb-item="{{ $req->item_name }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus">
                                        <i class="ph ph-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted sb-empty-cell">
                            <i class="ph ph-chat-centered-text fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada permintaan barang pelanggan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($requests->hasPages())
        <div class="card-footer bg-white">{{ $requests->links() }}</div>
    @endif
</div>

<!-- Modal Catat Permintaan -->
<div class="modal fade" id="addRequestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Catat Permintaan Barang Pelanggan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('master.customer-requests.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Pelanggan Terdaftar (Opsional)</label>
                        <select name="customer_id" class="form-select">
                            <option value="">-- Pelanggan Umum / Tulis Manual --</option>
                            @foreach($customers as $cust)
                                <option value="{{ $cust->id }}">{{ $cust->name }} {{ $cust->phone ? '(' . $cust->phone . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label">Nama Pelanggan / Pemesan</label>
                            <input type="text" name="customer_name" class="form-control" placeholder="Contoh: Pak Budi / Proyek Maju">
                        </div>
                        <div class="col-5">
                            <label class="form-label">No. WA / HP</label>
                            <input type="text" name="phone" class="form-control" placeholder="0812...">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama / Spesifikasi Barang yang Diminta</label>
                        <input type="text" name="item_name" class="form-control" placeholder="Contoh: Besi WF 150, Cat Dulux Warna Khusus..." required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label">Qty</label>
                            <input type="number" name="qty" class="form-control tabular-nums" value="1" min="1" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label">Satuan</label>
                            <input type="text" name="unit" class="form-control" value="Pcs" placeholder="Batang/Sak">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Est. Budget (Rp)</label>
                            <input type="number" name="estimated_budget" class="form-control tabular-nums" min="0" placeholder="Opsional">
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Catatan Tambahan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Keterangan merek, ukuran, atau tenggat waktu..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Permintaan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
