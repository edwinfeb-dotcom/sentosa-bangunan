@extends('layouts.app')

@section('title', 'Realisasi Material Proyek')

@section('content')
<div class="page-header">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('project.projects.index') }}" class="btn btn-light border btn-sm d-print-none"><i class="ph ph-arrow-left"></i></a>
        <div>
            <div class="d-flex align-items-center gap-2">
                <h2 class="page-title mb-0">{{ $project->name }}</h2>
                @if(!$project->customer)
                    <span class="badge bg-dark text-white">Proyek Internal Owner</span>
                @endif
            </div>
            <p class="page-subtitle">
                {{ $project->customer ? 'Kontraktor / Pemilik: ' . $project->customer->name : 'Proyek Pembangunan Internal Owner' }} • Realisasi pengambilan &amp; retur material.
            </p>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 d-print-none">
        <a href="{{ route('project.projects.invoice', $project->id) }}" class="btn btn-outline-primary">
            <i class="ph ph-receipt"></i> Invoice Tagihan Proyek
        </a>
        <button type="button" onclick="window.print()" class="btn btn-outline-dark">
            <i class="ph ph-printer"></i> Cetak Rekap Material
        </button>
    </div>
</div>

<!-- Budget Progress -->
@php
    $used = $project->total_material_cost;
    $paidAmt = (float) ($project->paid_amount ?? 0);
    $outstandingBill = max(0, $used - $paidAmt);
    $remaining = max(0, (float) $project->budget - $used);
    $pct = $project->budget_usage_percent;
@endphp
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Pagu Anggaran</div>
            <div class="stat-value">Rp {{ number_format($project->budget, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Realisasi Material</div>
            <div class="stat-value text-accent">Rp {{ number_format($used, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Sudah Dibayar / Termin</div>
            <div class="stat-value text-success">Rp {{ number_format($paidAmt, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Sisa Tagihan / Sisa Pagu</div>
            <div class="stat-value {{ $outstandingBill > 0 ? 'text-danger' : 'text-success' }}">Rp {{ number_format($outstandingBill, 0, ',', '.') }}</div>
            <small class="text-muted">Sisa Pagu: Rp {{ number_format($remaining, 0, ',', '.') }} ({{ $pct }}%)</small>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Form Catat Pengambilan & Retur Material -->
    <div class="col-lg-4 d-print-none">
        <div class="card mb-4">
            <div class="card-header">Catat Pengambilan Material</div>
            <div class="card-body p-4">
                <form action="{{ route('project.projects.materials.store', $project->id) }}" method="POST" x-data="{ price: 0 }">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Pilih Produk Material</label>
                        <select name="product_id" class="form-select" required @change="price = $event.target.options[$event.target.selectedIndex].getAttribute('data-price') || 0">
                            <option value="">-- Pilih Produk --</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}" data-price="{{ $product->selling_price }}">
                                    {{ $product->name }} (Stok: {{ $product->current_stock }} {{ $product->unit }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Qty</label>
                            <input type="number" name="qty" class="form-control tabular-nums" min="1" value="1" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Harga Satuan (Rp)</label>
                            <input type="number" name="unit_price" class="form-control tabular-nums" x-model="price" min="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Pengambilan</label>
                        <input type="date" name="used_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sub Kegiatan (Opsional)</label>
                        <input type="text" name="sub_activity" class="form-control" placeholder="UMUM / PONDASI / ATAP / FINISHING" value="UMUM">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Catatan (Opsional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="Contoh: Tahap cor lantai 1">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="ph ph-check-circle"></i> Simpan &amp; Potong Stok
                    </button>
                </form>
            </div>
        </div>

        @if($netTakenMaterials->isNotEmpty())
        <div class="card">
            <div class="card-header"><i class="ph ph-arrow-u-up-left text-accent me-2"></i>Retur Sisa Material ke Toko</div>
            <div class="card-body p-4">
                <form action="{{ route('project.projects.materials.return', $project->id) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Material yang Dikembalikan</label>
                        <select name="product_id" class="form-select" required>
                            <option value="">-- Pilih Material --</option>
                            @foreach($netTakenMaterials as $matItem)
                                <option value="{{ $matItem['product_id'] }}">
                                    {{ $matItem['product_name'] }} (Terpakai: {{ $matItem['net_qty'] }} {{ $matItem['unit'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Qty Retur</label>
                            <input type="number" name="qty" class="form-control tabular-nums" min="1" value="1" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Tgl Retur</label>
                            <input type="date" name="used_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan Retur</label>
                        <input type="text" name="notes" class="form-control" placeholder="Contoh: Sisa semen utuh">
                    </div>
                    <button type="submit" class="btn btn-outline-success w-100">
                        <i class="ph ph-arrow-u-up-left"></i> Kembalikan ke Stok Toko
                    </button>
                </form>
            </div>
        </div>
        @endif
    </div>

    <!-- Tabel Riwayat Material -->
    <div class="col-lg-8">
        @if(($subActivitySummary ?? collect())->isNotEmpty())
        <div class="card mb-4">
            <div class="card-header"><i class="ph ph-layers text-accent me-2"></i>Ringkasan Realisasi Per Sub-Kegiatan</div>
            <div class="card-body p-3">
                <div class="row g-2">
                    @foreach($subActivitySummary as $subRow)
                    <div class="col-6 col-md-4">
                        <div class="border rounded-3 p-2 px-3" style="background-color: var(--sb-sidebar-bg);">
                            <div class="small fw-bold text-dark text-truncate">{{ $subRow['sub_activity'] }}</div>
                            <div class="fw-bold text-accent tabular-nums">Rp {{ number_format($subRow['total_subtotal'], 0, ',', '.') }}</div>
                            <small class="text-muted">{{ $subRow['items_count'] }} catatan item</small>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        <div class="card">
            <div class="card-header">Riwayat Realisasi &amp; Retur Material</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Material</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Subtotal</th>
                                <th>Petugas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($project->materials as $mat)
                                <tr>
                                    <td>{{ $mat->used_date->format('d/m/Y') }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">
                                            {{ $mat->product->name ?? '-' }}
                                            <span class="badge bg-secondary bg-opacity-10 text-dark ms-1">{{ $mat->sub_activity ?: 'UMUM' }}</span>
                                            @if($mat->qty < 0)
                                                <span class="badge bg-success bg-opacity-10 text-success ms-1">Retur</span>
                                            @endif
                                        </div>
                                        @if($mat->notes)<small class="text-muted">{{ $mat->notes }}</small>@endif
                                    </td>
                                    <td class="text-end {{ $mat->qty < 0 ? 'text-success fw-semibold' : '' }}">{{ $mat->qty }} {{ $mat->product->unit ?? '' }}</td>
                                    <td class="text-end">Rp {{ number_format($mat->unit_price, 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold {{ $mat->subtotal < 0 ? 'text-success' : 'text-dark' }}">
                                        {{ $mat->subtotal < 0 ? '-' : '' }}Rp {{ number_format(abs($mat->subtotal), 0, ',', '.') }}
                                    </td>
                                    <td class="text-muted small">{{ $mat->user->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">Belum ada realisasi material untuk proyek ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if(auth()->user()->isOwnerOrHead())
        <div class="card mt-4 d-print-none">
            <div class="card-header"><i class="ph ph-wallet text-success me-2"></i>Catat Pembayaran / Termin Proyek</div>
            <div class="card-body p-4">
                <form action="{{ route('project.projects.payments.store', $project->id) }}" method="POST" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-6 col-md-3">
                        <label class="form-label small">Nominal (Rp)</label>
                        <input type="number" name="amount" class="form-control form-control-sm tabular-nums" min="1" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small">Tanggal</label>
                        <input type="date" name="payment_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small">Masuk Dompet</label>
                        <select name="wallet_id" class="form-select form-select-sm">
                            @foreach($wallets ?? [] as $w)
                                <option value="{{ $w->id }}">{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small">Catatan Termin</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="DP / Termin 1">
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-success btn-sm"><i class="ph ph-check-circle"></i> Simpan Pembayaran &amp; Masuk Kas</button>
                    </div>
                </form>

                @if($project->payments->isNotEmpty())
                <hr>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th>Dompet</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($project->payments as $pay)
                            <tr>
                                <td class="small">{{ $pay->payment_date->format('d/m/Y') }}</td>
                                <td class="small">{{ $pay->notes ?? 'Pembayaran Proyek' }}</td>
                                <td class="small">{{ $pay->wallet->name ?? '-' }}</td>
                                <td class="text-end fw-bold text-success tabular-nums">Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
        @endif

        @if(auth()->user()->isOwnerOrHead())
        <div class="card mt-4 d-print-none" id="kasbon-tukang">
            <div class="card-header"><i class="ph ph-hand-coins text-accent me-2"></i>Kasbon &amp; Pinjaman Tukang Proyek</div>
            <div class="card-body p-4">
                <form action="{{ route('project.projects.loans.store', $project->id) }}" method="POST" class="row g-2 align-items-end mb-3">
                    @csrf
                    <div class="col-6 col-md-3">
                        <label class="form-label small">Nama Tukang / Mandor</label>
                        <input type="text" name="worker_name" class="form-control form-control-sm" placeholder="Contoh: Pak Slamet" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small">Nominal (Rp)</label>
                        <input type="number" name="amount" class="form-control form-control-sm tabular-nums" min="1" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small">Tanggal</label>
                        <input type="date" name="loan_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small">Sumber Kas</label>
                        <select name="wallet_id" class="form-select form-select-sm">
                            @foreach($wallets ?? [] as $w)
                                <option value="{{ $w->id }}">{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="ph ph-plus"></i> Catat Kasbon</button>
                    </div>
                </form>

                @if($project->loans->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-sm mb-0 sb-responsive-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Tukang</th>
                                <th class="text-end">Kasbon</th>
                                <th class="text-end">Sisa</th>
                                <th>Status</th>
                                <th class="text-end">Pelunasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($project->loans as $loan)
                            @php $loanRem = max(0, (float) $loan->amount - (float) $loan->paid_amount); @endphp
                            <tr>
                                <td class="small tabular-nums" data-label="Tanggal">{{ $loan->loan_date->format('d/m/Y') }}</td>
                                <td class="small fw-semibold" data-label="Tukang">{{ $loan->worker_name }}</td>
                                <td class="text-end small tabular-nums" data-label="Kasbon">Rp {{ number_format($loan->amount, 0, ',', '.') }}</td>
                                <td class="text-end small fw-bold {{ $loanRem > 0 ? 'text-danger' : 'text-success' }} tabular-nums" data-label="Sisa">Rp {{ number_format($loanRem, 0, ',', '.') }}</td>
                                <td data-label="Status">
                                    <span class="badge {{ $loan->status === 'paid' ? 'bg-success bg-opacity-10 text-success' : 'bg-warning bg-opacity-10 text-warning' }}">
                                        {{ $loan->status === 'paid' ? 'Lunas' : ($loan->status === 'partial' ? 'Sebagian' : 'Belum Lunas') }}
                                    </span>
                                </td>
                                <td class="text-end" data-label="Pelunasan">
                                    @if($loanRem > 0)
                                        <form action="{{ route('project.projects.loans.pay', $loan->id) }}" method="POST" class="d-inline-flex gap-1 align-items-center">
                                            @csrf
                                            <input type="hidden" name="payment_date" value="{{ date('Y-m-d') }}">
                                            <input type="number" name="amount" class="form-control form-control-sm tabular-nums" style="width: 105px;" min="1" max="{{ $loanRem }}" value="{{ $loanRem }}" required>
                                            <button type="submit" class="btn btn-success btn-sm">Bayar</button>
                                        </form>
                                    @else
                                        <span class="small text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
