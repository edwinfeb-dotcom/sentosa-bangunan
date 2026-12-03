@extends('layouts.app')

@section('title', 'User Pembeli Online')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">User Pembeli Online (E-Commerce)</h2>
        <p class="page-subtitle">Daftar akun pembeli yang mendaftar lewat web katalog (<code>/daftar</code>), terpisah dari data karyawan toko.</p>
    </div>
    <a href="{{ route('public-orders.index') }}" class="btn btn-light border">
        <i class="ph ph-globe text-accent"></i> Lihat Pesanan Online
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="stat-card">
            <div class="stat-label">Total Akun Pembeli Terdaftar</div>
            <div class="stat-value">{{ number_format($totalBuyers, 0, ',', '.') }} Akun</div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="stat-card">
            <div class="stat-label">Status Akun Aktif</div>
            <div class="stat-value text-success">{{ number_format($activeBuyers, 0, ',', '.') }} Aktif</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <form action="{{ route('master.online-users.index') }}" method="GET" class="input-group w-100">
                    <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Cari nama, email, atau no HP...">
                    <button type="submit" class="btn btn-dark"><i class="ph ph-magnifying-glass"></i> Cari</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th class="ps-4">Nama Pembeli &amp; Email</th>
                        <th>No. HP / WhatsApp</th>
                        <th>Alamat Pengiriman</th>
                        <th class="text-center">Order Online</th>
                        <th>Status Login</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($buyers as $buyer)
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 38px; height: 38px;">
                                    {{ strtoupper(substr($buyer->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">{{ $buyer->name }}</div>
                                    <small class="text-muted font-monospace">{{ $buyer->email }}</small>
                                </div>
                            </div>
                        </td>
                        <td>{{ $buyer->phone ?: '-' }}</td>
                        <td class="small text-muted" style="max-width: 240px;">{{ $buyer->address ?: '-' }}</td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border tabular-nums">{{ $buyer->public_orders_count }} Pesanan</span>
                        </td>
                        <td>
                            @if($buyer->employee_status === 'nonaktif')
                                <span class="badge bg-danger bg-opacity-10 text-danger">Nonaktif</span>
                            @else
                                <span class="badge bg-success bg-opacity-10 text-success">Aktif</span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex gap-1 align-items-center">
                                <form action="{{ route('master.online-users.toggle', $buyer->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-light border {{ $buyer->employee_status === 'nonaktif' ? 'text-success' : 'text-warning' }}">
                                        {{ $buyer->employee_status === 'nonaktif' ? 'Aktifkan' : 'Nonaktifkan' }}
                                    </button>
                                </form>
                                <form action="{{ route('master.online-users.destroy', $buyer->id) }}" method="POST" class="d-inline"
                                      data-sb-confirm="Yakin ingin menghapus akun pembeli ini?"
                                      data-sb-item="{{ $buyer->name }} ({{ $buyer->email }})">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border" title="Hapus Akun Pembeli">
                                        <i class="ph ph-trash text-danger"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="ph ph-user-circle fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada akun pembeli yang mendaftar melalui web katalog.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($buyers->hasPages())
        <div class="card-footer bg-white">{{ $buyers->links() }}</div>
    @endif
</div>
@endsection
