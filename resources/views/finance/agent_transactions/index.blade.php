@extends('layouts.app')

@section('title', 'Layanan Agen Bank & PPOB')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Layanan Agen Bank &amp; Kasir</h2>
        <p class="page-subtitle">Catat transaksi jasa tarik tunai, transfer antar bank, top up e-wallet, dan fee admin kasir.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAgentModal">
        <i class="ph ph-plus"></i> Catat Layanan Agen
    </button>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-label">Nominal Transaksi Dilayani</div>
            <div class="stat-value text-dark tabular-nums">Rp {{ number_format($totalPrincipal, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-label">Pendapatan Biaya Admin</div>
            <div class="stat-value text-success tabular-nums">Rp {{ number_format($totalAdminFee, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-12 col-md-6">
        <div class="card h-100">
            <div class="card-body p-3 d-flex align-items-end">
                <form action="{{ route('finance.agent-transactions.index') }}" method="GET" class="row g-2 w-100 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label">Cari Provider / Pelanggan</label>
                        <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="BRILink, nama, ref...">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label">Jenis Layanan</label>
                        <select name="service_type" class="form-select">
                            <option value="">Semua Jenis</option>
                            <option value="tarik_tunai" {{ request('service_type') === 'tarik_tunai' ? 'selected' : '' }}>Tarik Tunai</option>
                            <option value="transfer" {{ request('service_type') === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                            <option value="topup" {{ request('service_type') === 'topup' ? 'selected' : '' }}>Top Up E-Wallet</option>
                            <option value="bayar_tagihan" {{ request('service_type') === 'bayar_tagihan' ? 'selected' : '' }}>Bayar Tagihan / PPOB</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                        <a href="{{ route('finance.agent-transactions.index') }}" class="btn btn-light border">Reset</a>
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
                        <th>Provider &amp; Layanan</th>
                        <th>Pelanggan / Ref</th>
                        <th class="text-end">Nominal Pokok</th>
                        <th class="text-end">Biaya Admin (Fee)</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $tx)
                    @php
                        $srvLabel = match($tx->service_type) {
                            'tarik_tunai' => 'Tarik Tunai',
                            'transfer' => 'Transfer Bank',
                            'topup' => 'Top Up E-Wallet',
                            'bayar_tagihan' => 'Bayar Tagihan',
                            default => ucfirst($tx->service_type),
                        };
                    @endphp
                    <tr>
                        <td data-label="Kode & Tgl">
                            <div class="fw-bold text-accent font-monospace">{{ $tx->code }}</div>
                            <small class="text-muted tabular-nums">{{ $tx->transaction_date->format('d/m/Y') }}</small>
                        </td>
                        <td data-label="Layanan">
                            <div class="fw-semibold text-dark">{{ $tx->provider }}</div>
                            <span class="badge bg-info bg-opacity-10 text-info">{{ $srvLabel }}</span>
                        </td>
                        <td data-label="Pelanggan / Ref">
                            <div>{{ $tx->customer_name ?: 'Umum' }}</div>
                            @if($tx->reference_number)<small class="text-muted font-monospace">Ref: {{ $tx->reference_number }}</small>@endif
                        </td>
                        <td class="text-end fw-semibold tabular-nums" data-label="Nominal Pokok">Rp {{ number_format($tx->principal_amount, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold text-success tabular-nums" data-label="Fee Admin">+ Rp {{ number_format($tx->admin_fee, 0, ',', '.') }}</td>
                        <td class="text-end" data-label="Aksi">
                            <button type="button"
                                    class="btn btn-sm btn-light border me-1"
                                    title="Lihat Bukti Nasabah (Tanpa Margin)"
                                    data-bs-toggle="modal"
                                    data-bs-target="#agentProofModal{{ $tx->id }}">
                                <i class="ph ph-receipt text-accent"></i> Bukti
                            </button>
                            <form action="{{ route('finance.agent-transactions.destroy', $tx->id) }}" method="POST" class="d-inline" data-sb-confirm="Hapus transaksi agen ini? Pencatatan fee admin di Buku Kas ikut dibatalkan." data-sb-item="{{ $tx->code }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus">
                                    <i class="ph ph-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted sb-empty-cell">
                            <i class="ph ph-bank fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada catatan transaksi Layanan Agen Bank.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($transactions->hasPages())
        <div class="card-footer bg-white">{{ $transactions->links() }}</div>
    @endif
</div>

<!-- Modal Catat Agen Bank -->
<div class="modal fade" id="addAgentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Catat Transaksi Layanan Agen Bank</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('finance.agent-transactions.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Provider / Agen</label>
                            <input type="text" name="provider" class="form-control" value="BRILink" placeholder="BRILink, Agen Mandiri, PPOB..." required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Jenis Layanan</label>
                            <select name="service_type" class="form-select" required>
                                <option value="tarik_tunai">Tarik Tunai</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="topup">Top Up E-Wallet</option>
                                <option value="bayar_tagihan">Bayar Tagihan / PPOB</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Nama Pelanggan (Opsional)</label>
                            <input type="text" name="customer_name" class="form-control" placeholder="Nama pengirim/penarik">
                        </div>
                        <div class="col-6">
                            <label class="form-label">No. Referensi / Resi</label>
                            <input type="text" name="reference_number" class="form-control font-monospace" placeholder="Opsional">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Nominal Pokok (Rp)</label>
                            <input type="number" name="principal_amount" class="form-control tabular-nums" min="1" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Biaya Admin / Fee (Rp)</label>
                            <input type="number" name="admin_fee" class="form-control tabular-nums" min="0" value="5000" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="transaction_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Dompet Penerima Fee</label>
                            <select name="wallet_id" class="form-select">
                                @foreach($wallets as $w)
                                    <option value="{{ $w->id }}">{{ $w->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Catatan (Opsional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="Keterangan nomor rekening tujuan / token listrik...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan &amp; Catat Fee ke Kas</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Bukti Nasabah (Margin Internal Disembunyikan) -->
@foreach($transactions as $tx)
@php
    $srvLabelModal = match($tx->service_type) {
        'tarik_tunai' => 'Tarik Tunai',
        'transfer' => 'Transfer Bank',
        'topup' => 'Top Up E-Wallet',
        'bayar_tagihan' => 'Bayar Tagihan / PPOB',
        default => ucfirst($tx->service_type),
    };
@endphp
<div class="modal fade" id="agentProofModal{{ $tx->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header d-print-none">
                <h6 class="modal-title fw-bold">Bukti Transaksi Nasabah</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="fw-bold text-dark">SENTOSA BANGUNAN</div>
                <div class="small text-muted mb-3">Layanan Agen {{ $tx->provider }}</div>
                <div class="border rounded-3 p-3 text-start small mb-3" style="background-color: var(--sb-sidebar-bg);">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Kode:</span>
                        <span class="fw-bold font-monospace text-dark">{{ $tx->code }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Tanggal:</span>
                        <span class="text-dark tabular-nums">{{ $tx->transaction_date->format('d/m/Y') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Layanan:</span>
                        <span class="fw-semibold text-dark">{{ $srvLabelModal }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Pelanggan:</span>
                        <span class="text-dark">{{ $tx->customer_name ?: 'Umum' }}</span>
                    </div>
                    @if($tx->reference_number)
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Ref:</span>
                        <span class="font-monospace text-dark">{{ $tx->reference_number }}</span>
                    </div>
                    @endif
                    <hr class="my-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark">Nominal:</span>
                        <span class="fw-bold fs-6 text-accent tabular-nums">Rp {{ number_format($tx->principal_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
                <div class="small text-muted">Margin internal tidak ditampilkan pada bukti pelanggan.</div>
            </div>
            <div class="modal-footer d-print-none">
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="ph ph-printer"></i> Cetak</button>
            </div>
        </div>
    </div>
</div>
@endforeach
@endsection
