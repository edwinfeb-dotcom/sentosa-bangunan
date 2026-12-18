@extends('layouts.app')

@section('title', 'Pusat Kendali')

@section('content')
@php $isSuperAdmin = auth()->user()->isSuperAdmin(); @endphp
<div class="page-header">
    <div>
        <h2 class="page-title">{{ $isSuperAdmin ? 'Dashboard Pemantauan Operasional' : 'Pusat Kendali Toko' }}</h2>
        <p class="page-subtitle">
            {{ $isSuperAdmin ? 'Ringkasan operasional transaksi, persediaan stok, pesanan online & aktivitas toko' : 'Ringkasan omzet, arus kas dompet, stok barang, dan target penjualan' }}
            • {{ \Carbon\Carbon::now('Asia/Pontianak')->translatedFormat('l, d F Y') }}
        </p>
    </div>

    <form action="{{ route('dashboard') }}" method="GET" class="d-flex align-items-center border rounded-3 px-2 py-1" style="background-color: var(--sb-surface); border-color: var(--sb-border) !important;">
        <i class="ph ph-calendar-blank ms-2 text-accent"></i>
        <select name="filter" class="form-select form-select-sm border-0 shadow-none fw-bold text-dark bg-transparent" onchange="this.form.submit()" style="cursor: pointer; min-width: 170px;">
            <option value="today" {{ $filter == 'today' ? 'selected' : '' }}>Periode: Hari Ini</option>
            <option value="this_month" {{ $filter == 'this_month' ? 'selected' : '' }}>Periode: Bulan Ini</option>
            <option value="all" {{ $filter == 'all' ? 'selected' : '' }}>Semua Periode</option>
        </select>
    </form>
</div>

<!-- Kutipan Pengingat Operasional Harian -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 mb-3 rounded-3 border" style="background-color: var(--sb-surface); border-color: var(--sb-border) !important;">
    <div class="d-flex align-items-center gap-2 small">
        <i class="ph ph-quotes text-accent fs-5" aria-hidden="true"></i>
        <span class="fst-italic text-dark fw-medium">"Ketelitian mencatat stok, kas, dan nota setiap hari adalah pondasi bisnis yang sehat."</span>
    </div>
    <span class="small text-muted fw-semibold">{{ \Carbon\Carbon::now('Asia/Pontianak')->translatedFormat('d F Y') }}</span>
</div>

<div x-data="{ tab: '{{ $activeTab ?? ($isSuperAdmin ? 'operasional' : 'keuangan') }}' }">
    <nav class="sb-module-tabs" aria-label="Kategori Ringkasan Dashboard">
        @if(!$isSuperAdmin)
        <button type="button" class="sb-module-tab" :class="tab === 'keuangan' ? 'is-active' : ''" @click="tab = 'keuangan'">
            <i class="ph ph-currency-circle-dollar"></i> <span>Keuangan &amp; Margin</span>
        </button>
        @endif
        <button type="button" class="sb-module-tab" :class="tab === 'operasional' ? 'is-active' : ''" @click="tab = 'operasional'">
            <i class="ph ph-briefcase"></i> <span>Operasional &amp; SDM</span>
        </button>
        <button type="button" class="sb-module-tab" :class="tab === 'inventory' ? 'is-active' : ''" @click="tab = 'inventory'">
            <i class="ph ph-package"></i> <span>Persediaan &amp; Reorder</span>
        </button>
    </nav>

@if($pendingOnlineOrders > 0)
    <div class="alert border mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: var(--sb-accent-soft); border-color: var(--sb-accent-border) !important; color: var(--sb-ink);">
        <div class="d-flex align-items-center gap-2">
            <i class="ph ph-bell-ringing fs-4 text-accent"></i>
            <span>Ada <strong>{{ $pendingOnlineOrders }} pesanan online baru</strong> dari Katalog Publik menunggu konfirmasi.</span>
        </div>
        <a href="{{ route('public-orders.index', ['status' => 'pending']) }}" class="btn btn-dark btn-sm">
            Proses Sekarang <i class="ph ph-arrow-right"></i>
        </a>
    </div>
@endif

<!-- KPI Row 1: Primary Precision Metrics (Tab Keuangan) -->
@if(!$isSuperAdmin)
<div x-show="tab === 'keuangan'" x-transition.opacity>
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Total Omzet</div>
                <div class="stat-value text-dark">Rp {{ number_format($omzet, 0, ',', '.') }}</div>
            </div>
            <div class="stat-icon text-accent">
                <i class="ph ph-currency-circle-dollar"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Margin Kotor</div>
                <div class="stat-value text-accent">Rp {{ number_format($totalMargin, 0, ',', '.') }}</div>
            </div>
            <div class="stat-icon text-accent">
                <i class="ph ph-chart-line-up"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Margin Bersih</div>
                <div class="stat-value {{ $netMargin >= 0 ? 'text-success' : 'text-danger' }}">Rp {{ number_format($netMargin, 0, ',', '.') }}</div>
            </div>
            <div class="stat-icon text-success">
                <i class="ph ph-trend-up"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Total Pengeluaran</div>
                <div class="stat-value text-danger">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</div>
            </div>
            <div class="stat-icon text-danger">
                <i class="ph ph-wallet"></i>
            </div>
        </div>
    </div>
</div>

<!-- KPI Row 2: Secondary Channel & Audit Readout -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background-color: var(--sb-sidebar-bg);">
            <div class="stat-label">Penjualan Tunai (POS)</div>
            <div class="stat-value fs-5">Rp {{ number_format($kasTunai, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background-color: var(--sb-sidebar-bg);">
            <div class="stat-label">Penjualan Transfer &amp; QRIS (POS)</div>
            <div class="stat-value fs-5">Rp {{ number_format($kasBank, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background-color: var(--sb-sidebar-bg);">
            <div class="stat-label">Transaksi ({{ $recordedDays }} hari)</div>
            <div class="stat-value fs-5">{{ number_format($totalTransactions, 0, ',', '.') }} Struk</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background-color: var(--sb-sidebar-bg);">
            <div class="stat-label">Laporan Harian Valid</div>
            <div class="stat-value fs-5 text-success">{{ $verifiedReports }} Laporan</div>
        </div>
    </div>
</div>

<!-- Formula Kalkulasi Laba Internal Berurutan (K1, K2, Modal -1 & Persepuluhan 10%) -->
<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="ph ph-percent text-accent me-2" aria-hidden="true"></i>Kalkulasi Finansial &amp; Rincian Laba Internal</span>
        <a href="{{ route('daily-reports.index') }}" class="btn btn-sm btn-light border">Laporan Harian</a>
    </div>
    <div class="card-body p-3">
        <!-- Baris Atas: Alur 1 -> 2 -> 3 -->
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="p-3 rounded-3 border h-100" style="background-color: var(--sb-sidebar-bg);">
                    <div class="small fw-bold text-muted mb-1">1. TOTAL OMZET PENJUALAN</div>
                    <div class="fs-4 fw-bold text-dark tabular-nums">Rp {{ number_format($omzet, 0, ',', '.') }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">Bruto transaksi POS pada periode terpilih</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 border h-100" style="background-color: var(--sb-sidebar-bg);">
                    <div class="small fw-bold text-muted mb-1">2. TOTAL MARGIN JUAL (KOTOR)</div>
                    <div class="fs-4 fw-bold text-dark tabular-nums">Rp {{ number_format($totalMargin, 0, ',', '.') }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">Selisih harga jual &amp; HPP dikurangi diskon</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 border h-100" style="background-color: var(--sb-accent-soft); border-color: var(--sb-accent-border) !important;">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                        <span class="small fw-bold text-accent">3. MARGIN BERSIH SORE</span>
                        <span class="badge bg-success text-white">Profit Pemilik</span>
                    </div>
                    <div class="fs-4 fw-bold tabular-nums {{ ($netAfterPersepuluhan ?? 0) >= 0 ? 'text-accent' : 'text-danger' }}">
                        Rp {{ number_format($netAfterPersepuluhan ?? 0, 0, ',', '.') }}
                    </div>
                    <div class="text-muted" style="font-size: 0.74rem;">Laba bersih setelah beban kas &amp; Persepuluhan 10%</div>
                </div>
            </div>
        </div>

        <!-- Baris Bawah: Rincian Potongan & Alokasi Internal -->
        <div class="row g-2 text-center text-sm-start">
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 px-3 rounded-3 border" style="background-color: var(--sb-sidebar-bg);">
                    <div class="small text-muted">Pengeluaran Kas</div>
                    <div class="fw-bold text-danger tabular-nums">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 px-3 rounded-3 border" style="background-color: var(--sb-sidebar-bg);">
                    <div class="small text-muted">Komponen K1</div>
                    <div class="fw-bold text-dark tabular-nums">Rp {{ number_format($totalK1 ?? 0, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 px-3 rounded-3 border" style="background-color: var(--sb-sidebar-bg);">
                    <div class="small text-muted">Komponen K2</div>
                    <div class="fw-bold text-dark tabular-nums">Rp {{ number_format($totalK2 ?? 0, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 px-3 rounded-3 border" style="background-color: var(--sb-sidebar-bg);">
                    <div class="small text-muted">Modal (-1)</div>
                    <div class="fw-bold text-dark tabular-nums">Rp {{ number_format($totalModalMinusOne ?? 0, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 px-3 rounded-3 border" style="background-color: var(--sb-sidebar-bg);">
                    <div class="small text-muted">Tarik Tunai Agen</div>
                    <div class="fw-bold text-dark tabular-nums">Rp {{ number_format($totalTarikTunaiAgen ?? 0, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 px-3 rounded-3 border" style="background-color: var(--sb-accent-soft); border-color: var(--sb-accent-border) !important;">
                    <div class="small text-accent fw-semibold">Persepuluhan (10%)</div>
                    <div class="fw-bold text-accent tabular-nums">Rp {{ number_format($persepuluhan ?? 0, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Transaksi ({{ $recordedDays }} hari)</div>
                <div class="stat-value">{{ number_format($totalTransactions, 0, ',', '.') }}</div>
            </div>
            <div class="stat-icon text-dark">
                <i class="ph ph-shopping-cart"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Pesanan Online Pending</div>
                <div class="stat-value text-accent">{{ $pendingOnlineOrders }} Order</div>
            </div>
            <div class="stat-icon text-accent">
                <i class="ph ph-globe"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Produk Stok Kritis</div>
                <div class="stat-value {{ $stokKritis->count() > 0 ? 'text-danger' : 'text-success' }}">{{ $stokKritis->count() }} Item</div>
            </div>
            <div class="stat-icon text-danger">
                <i class="ph ph-warning-circle"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="stat-label">Laporan Harian Valid</div>
                <div class="stat-value text-success">{{ $verifiedReports }} Laporan</div>
            </div>
            <div class="stat-icon text-success">
                <i class="ph ph-clipboard-text"></i>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Progress Target Penjualan + Tren 7 Hari (Non-SuperAdmin) -->
@if(!$isSuperAdmin)
<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="ph ph-target text-accent me-2"></i>Strategi &amp; Target Penjualan</span>
                @if(in_array(auth()->user()->role, ['owner', 'admin']))
                    <a href="{{ route('setting.targets.index') }}" class="btn btn-light border btn-sm">Atur Target</a>
                @endif
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-end mb-2">
                        <div>
                            <div class="small text-muted">Realisasi Bulan Ini</div>
                            <div class="fs-4 fw-bold text-dark tabular-nums">Rp {{ number_format($monthlyOmzet, 0, ',', '.') }}</div>
                        </div>
                        <div class="text-end">
                            <div class="small text-muted">Target</div>
                            <div class="fw-bold text-dark tabular-nums">
                                {{ $targetAmount > 0 ? 'Rp ' . number_format($targetAmount, 0, ',', '.') : 'Belum Diatur' }}
                            </div>
                        </div>
                    </div>

                    <div class="progress mb-2" style="height: 10px; border-radius: 999px; background-color: var(--sb-surface-muted);">
                        <div class="progress-bar {{ $targetPercentage >= 100 ? 'bg-success' : 'bg-primary' }}"
                             role="progressbar"
                             style="width: {{ $targetPercentage }}%;"
                             aria-valuenow="{{ $targetPercentage }}" aria-valuemin="0" aria-valuemax="100">
                        </div>
                    </div>
                    <div class="d-flex justify-content-between small tabular-nums">
                        <span class="fw-bold {{ $targetPercentage >= 100 ? 'text-success' : 'text-accent' }}">{{ $targetPercentage }}% Tercapai</span>
                        @if($targetAmount > $monthlyOmzet)
                            <span class="text-muted">Sisa: Rp {{ number_format($targetAmount - $monthlyOmzet, 0, ',', '.') }}</span>
                        @elseif($targetAmount > 0)
                            <span class="text-success fw-semibold">Target terlampaui!</span>
                        @endif
                    </div>
                    @if($dailyTargetNeeded > 0 || ($salesTarget && $salesTarget->focusCategory))
                        <div class="mt-2 pt-2 border-top d-flex flex-wrap justify-content-between gap-1 small text-muted">
                            @if($dailyTargetNeeded > 0)
                                <span class="tabular-nums">Pace ideal: <strong class="text-dark">Rp {{ number_format($dailyTargetNeeded, 0, ',', '.') }}/hr</strong></span>
                            @endif
                            @if($salesTarget && $salesTarget->focusCategory)
                                <span class="badge bg-light text-dark border">Fokus: {{ $salesTarget->focusCategory->name }}</span>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-uppercase fw-bold text-muted" style="font-size: 0.68rem; letter-spacing: 0.08em;">Saldo Dompet &amp; Rekening</span>
                        @if(in_array(auth()->user()->role, ['owner', 'admin']))
                            <a href="{{ route('finance.wallets.index') }}" class="small text-decoration-none fw-semibold text-primary">Kelola</a>
                        @endif
                    </div>
                    <div class="d-flex flex-column gap-2">
                        @foreach($wallets as $w)
                            <div class="d-flex justify-content-between align-items-center border rounded-3 px-3 py-2 small" style="background-color: var(--sb-sidebar-bg);">
                                <span class="fw-semibold text-dark">{{ $w->name }}</span>
                                <span class="fw-bold text-dark tabular-nums">Rp {{ number_format($w->current_balance, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="ph ph-chart-bar text-accent me-2"></i>Tren Omzet 7 Hari Terakhir</span>
                <a href="{{ route('reports.sales.index') }}" class="small text-decoration-none fw-semibold text-primary">Laporan Detail</a>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-end">
                <div class="row g-2 align-items-end text-center pt-4" style="min-height: 220px;">
                    @foreach($salesTrend as $day)
                        @php $heightPct = round(($day['total'] / $maxTrend) * 100); @endphp
                        <div class="col trend-bar-col">
                            <div class="trend-tooltip">Rp {{ number_format($day['total'], 0, ',', '.') }}</div>
                            <div class="small fw-semibold text-muted mb-1 tabular-nums" style="font-size: 0.68rem;">
                                {{ $day['total'] > 0 ? number_format($day['total'] / 1000, 0, ',', '.') . 'k' : '0' }}
                            </div>
                            <div class="trend-bar-track rounded-top d-flex align-items-end justify-content-center mx-auto" style="height: 145px; width: 34px;">
                                <div class="trend-bar-fill rounded-top w-100" style="height: {{ max(6, $heightPct) }}%; opacity: {{ $day['total'] > 0 ? '1' : '0.2' }};"></div>
                            </div>
                            <div class="fw-bold small mt-2 text-dark">{{ $day['label'] }}</div>
                            <div class="text-muted tabular-nums" style="font-size: 0.7rem;">{{ $day['date'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Donut Rekapitulasi Kas + Rekap 7 Hari Terakhir -->
@php
    $donutSum = max(1, $kasTunai + $kasBank + $totalExpenses);
    $circ = 326.73;
    $lenTunai = ($kasTunai / $donutSum) * $circ;
    $lenBank = ($kasBank / $donutSum) * $circ;
    $lenExpense = ($totalExpenses / $donutSum) * $circ;
    $hasFlow = ($kasTunai + $kasBank + $totalExpenses) > 0;
@endphp
<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="ph ph-chart-donut text-accent me-2"></i>Rekapitulasi Arus Kas</span>
                <a href="{{ route('finance.cash-ledger.index') }}" class="small text-decoration-none fw-semibold text-primary">Buku Kas</a>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-center">
                <div class="d-flex flex-column flex-sm-row align-items-center gap-4">
                    <div class="position-relative flex-shrink-0" style="width: 136px; height: 136px;">
                        <svg viewBox="0 0 136 136" class="w-100 h-100" role="img" aria-label="Grafik Rekapitulasi Arus Kas">
                            <circle cx="68" cy="68" r="52" fill="none" stroke="var(--sb-surface-muted)" stroke-width="18"></circle>
                            @if($hasFlow)
                                <circle cx="68" cy="68" r="52" fill="none" stroke="#15803d" stroke-width="18"
                                        stroke-dasharray="{{ number_format($lenTunai, 2, '.', '') }} {{ $circ }}"
                                        transform="rotate(-90 68 68)"></circle>
                                <circle cx="68" cy="68" r="52" fill="none" stroke="#0369a1" stroke-width="18"
                                        stroke-dasharray="{{ number_format($lenBank, 2, '.', '') }} {{ $circ }}"
                                        stroke-dashoffset="{{ number_format(-$lenTunai, 2, '.', '') }}"
                                        transform="rotate(-90 68 68)"></circle>
                                <circle cx="68" cy="68" r="52" fill="none" stroke="#b91c1c" stroke-width="18"
                                        stroke-dasharray="{{ number_format($lenExpense, 2, '.', '') }} {{ $circ }}"
                                        stroke-dashoffset="{{ number_format(-($lenTunai + $lenBank), 2, '.', '') }}"
                                        transform="rotate(-90 68 68)"></circle>
                            @endif
                        </svg>
                        <div class="position-absolute top-50 start-50 translate-middle text-center px-1" style="max-width: 78px;">
                            <div class="text-muted text-uppercase fw-bold" style="font-size: 0.58rem; letter-spacing: 0.04em;">Transaksi</div>
                            <div class="fw-bold text-dark tabular-nums" style="font-size: 0.95rem;">{{ number_format($totalTransactions, 0, ',', '.') }}</div>
                        </div>
                    </div>

                    <div class="flex-grow-1 w-100 d-flex flex-column gap-2 small">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="d-flex align-items-center gap-2"><span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background: #15803d;"></span>Tunai POS</span>
                            <strong class="tabular-nums text-dark">Rp {{ number_format($kasTunai, 0, ',', '.') }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="d-flex align-items-center gap-2"><span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background: #0369a1;"></span>Transfer / QRIS</span>
                            <strong class="tabular-nums text-dark">Rp {{ number_format($kasBank, 0, ',', '.') }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="d-flex align-items-center gap-2"><span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background: #b91c1c;"></span>Pengeluaran</span>
                            <strong class="tabular-nums text-danger">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</strong>
                        </div>
                        <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-semibold">Belanja PO Hari Ini</span>
                            <strong class="tabular-nums text-dark">Rp {{ number_format($belanjaHariIni, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="ph ph-table text-accent me-2"></i>Rekap Harian (7 Hari Terakhir)</span>
                <a href="{{ route('daily-reports.index') }}" class="small text-decoration-none fw-semibold text-primary">Laporan Harian</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm sb-responsive-table mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th class="text-center">Struk</th>
                                <th class="text-end">Omzet</th>
                                <th class="text-end">Margin</th>
                                <th class="text-end">K1 / K2</th>
                                <th class="text-end">Pengeluaran</th>
                                <th class="text-end">10%</th>
                                <th class="text-center">Laporan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dailyRecapRows as $rec)
                                <tr>
                                    <td data-label="Tanggal">
                                        <div class="fw-semibold text-dark">{{ $rec['date_label'] }}</div>
                                        <small class="text-muted">{{ $rec['day_label'] }}</small>
                                    </td>
                                    <td class="text-center tabular-nums" data-label="Struk">{{ $rec['tx_count'] }}</td>
                                    <td class="text-end tabular-nums fw-semibold" data-label="Omzet">Rp {{ number_format($rec['omzet'], 0, ',', '.') }}</td>
                                    <td class="text-end tabular-nums text-accent fw-semibold" data-label="Margin">Rp {{ number_format($rec['margin'] ?? 0, 0, ',', '.') }}</td>
                                    <td class="text-end tabular-nums small" data-label="K1 / K2">Rp {{ number_format(($rec['k1'] ?? 0) + ($rec['k2'] ?? 0), 0, ',', '.') }}</td>
                                    <td class="text-end tabular-nums text-danger" data-label="Pengeluaran">Rp {{ number_format($rec['expense'], 0, ',', '.') }}</td>
                                    <td class="text-end tabular-nums fw-semibold text-success" data-label="Persepuluhan 10%">Rp {{ number_format($rec['persepuluhan'] ?? 0, 0, ',', '.') }}</td>
                                    <td class="text-center" data-label="Status Laporan">
                                        @if(($rec['report_status'] ?? '-') === 'Terverifikasi')
                                            <span class="badge bg-success bg-opacity-10 text-success">Valid</span>
                                        @elseif(($rec['report_status'] ?? '-') === 'Menunggu')
                                            <span class="badge bg-warning bg-opacity-10 text-warning">Menunggu</span>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endif

<!-- Tab Operasional & SDM -->
<div x-show="tab === 'operasional'" x-transition.opacity>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <div class="stat-card d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="stat-label">Kehadiran Staf Hari Ini</div>
                    <div class="stat-value text-dark">{{ $todayPresentCount }} / {{ $activeEmployeesCount }}</div>
                </div>
                <div class="stat-icon text-accent"><i class="ph ph-qr-code"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="stat-card d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="stat-label">Proyek Berjalan</div>
                    <div class="stat-value text-dark">{{ $runningProjectsCount }} Proyek</div>
                </div>
                <div class="stat-icon text-accent"><i class="ph ph-briefcase"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="stat-card d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="stat-label">Armada Dalam Trip</div>
                    <div class="stat-value text-dark">{{ $activeTripsCount }} Jalan</div>
                </div>
                <div class="stat-icon text-dark"><i class="ph ph-truck"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="stat-card d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="stat-label">Pesanan Online Pending</div>
                    <div class="stat-value text-accent">{{ $pendingOnlineOrders }} Order</div>
                </div>
                <div class="stat-icon text-accent"><i class="ph ph-globe"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="stat-card d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="stat-label">Nota Supplier Tempo</div>
                    <div class="stat-value {{ $unpaidInvoicesCount > 0 ? 'text-danger' : 'text-success' }}">
                        @if(!$isSuperAdmin)
                            Rp {{ number_format($unpaidInvoicesDebt, 0, ',', '.') }}
                        @else
                            {{ $unpaidInvoicesCount }} Nota
                        @endif
                    </div>
                </div>
                <div class="stat-icon text-danger"><i class="ph ph-receipt"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="stat-card d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="stat-label">Register Aset Tercatat</div>
                    <div class="stat-value text-dark">
                        @if(!$isSuperAdmin)
                            Rp {{ number_format($totalAssetsValue, 0, ',', '.') }}
                        @else
                            {{ $totalAssetsCount }} Unit
                        @endif
                    </div>
                </div>
                <div class="stat-icon text-dark"><i class="ph ph-buildings"></i></div>
            </div>
        </div>
    </div>

    <!-- Panel Deteksi Anomali & Kesehatan Operasional -->
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="ph ph-shield-warning text-accent me-2" aria-hidden="true"></i>Deteksi Anomali &amp; Kesehatan Operasional</span>
            <span class="badge {{ ($operationalHealthPct ?? 100) >= 90 ? 'bg-success text-white' : (($operationalHealthPct ?? 100) >= 75 ? 'bg-warning text-dark' : 'bg-danger text-white') }} tabular-nums">
                {{ $operationalHealthPct ?? 100 }}% Kesehatan
            </span>
        </div>
        <div class="card-body p-3">
            <div class="row g-2">
                <div class="col-6 col-lg-3">
                    <a href="{{ route('daily-reports.index') }}" class="d-block p-3 rounded-3 border text-decoration-none h-100" style="background-color: var(--sb-sidebar-bg);">
                        <div class="small text-muted mb-1">Laporan Belum Verifikasi</div>
                        <div class="fw-bold fs-5 tabular-nums {{ ($unverifiedReportsCount ?? 0) > 0 ? 'text-warning' : 'text-success' }}">
                            {{ $unverifiedReportsCount ?? 0 }} Laporan
                        </div>
                    </a>
                </div>
                <div class="col-6 col-lg-3">
                    <a href="{{ route('master.products.index') }}" class="d-block p-3 rounded-3 border text-decoration-none h-100" style="background-color: var(--sb-sidebar-bg);">
                        <div class="small text-muted mb-1">Produk Stok Kosong</div>
                        <div class="fw-bold fs-5 tabular-nums {{ ($zeroStockCount ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                            {{ $zeroStockCount ?? 0 }} Item
                        </div>
                    </a>
                </div>
                <div class="col-6 col-lg-3">
                    <a href="{{ route('inventory.invoices.index', ['status' => 'unpaid']) }}" class="d-block p-3 rounded-3 border text-decoration-none h-100" style="background-color: var(--sb-sidebar-bg);">
                        <div class="small text-muted mb-1">Nota Tempo Belum Bayar</div>
                        <div class="fw-bold fs-5 tabular-nums {{ $unpaidInvoicesCount > 0 ? 'text-danger' : 'text-success' }}">
                            {{ $unpaidInvoicesCount }} Nota
                        </div>
                    </a>
                </div>
                <div class="col-6 col-lg-3">
                    <a href="{{ route('public-orders.index', ['status' => 'pending']) }}" class="d-block p-3 rounded-3 border text-decoration-none h-100" style="background-color: var(--sb-sidebar-bg);">
                        <div class="small text-muted mb-1">Pesanan Online Menunggu</div>
                        <div class="fw-bold fs-5 tabular-nums {{ $pendingOnlineOrders > 0 ? 'text-accent' : 'text-success' }}">
                            {{ $pendingOnlineOrders }} Order
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <i class="ph ph-squares-four me-2 text-accent"></i>Akses Cepat Operasional
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-6 col-sm-4">
                            @if(in_array(auth()->user()->role, ['owner', 'admin', 'kasir']))
                                <a href="{{ route('pos.session.index') }}" class="quick-tile">
                                    <i class="ph ph-desktop fs-2 text-accent mb-2 d-block"></i>
                                    <div class="fw-semibold text-dark small">Buka POS</div>
                                </a>
                            @else
                                <a href="{{ route('master.products.index') }}" class="quick-tile">
                                    <i class="ph ph-package fs-2 text-accent mb-2 d-block"></i>
                                    <div class="fw-semibold text-dark small">Data Produk</div>
                                </a>
                            @endif
                        </div>
                        <div class="col-6 col-sm-4">
                            <a href="{{ route('inventory.po.create') }}" class="quick-tile">
                                <i class="ph ph-shopping-cart fs-2 text-dark mb-2 d-block"></i>
                                <div class="fw-semibold text-dark small">Buat PO</div>
                            </a>
                        </div>
                        <div class="col-6 col-sm-4">
                            <a href="{{ route('daily-reports.create') }}" class="quick-tile">
                                <i class="ph ph-clipboard-text fs-2 text-dark mb-2 d-block"></i>
                                <div class="fw-semibold text-dark small">Laporan Harian</div>
                            </a>
                        </div>
                        <div class="col-6 col-sm-4">
                            <a href="{{ route('public-orders.index') }}" class="quick-tile">
                                <i class="ph ph-globe fs-2 text-dark mb-2 d-block"></i>
                                <div class="fw-semibold text-dark small">Pesanan Online</div>
                            </a>
                        </div>
                        <div class="col-6 col-sm-4">
                            @if(!$isSuperAdmin)
                                <a href="{{ route('finance.cash-ledger.create') }}" class="quick-tile">
                                    <i class="ph ph-wallet fs-2 text-dark mb-2 d-block"></i>
                                    <div class="fw-semibold text-dark small">Catat Kas</div>
                                </a>
                            @else
                                <a href="{{ route('master.online-users.index') }}" class="quick-tile">
                                    <i class="ph ph-user-circle fs-2 text-dark mb-2 d-block"></i>
                                    <div class="fw-semibold text-dark small">Pembeli Online</div>
                                </a>
                            @endif
                        </div>
                        <div class="col-6 col-sm-4">
                            @if(in_array(auth()->user()->role, ['owner', 'admin']))
                                <a href="{{ route('hr.payroll.index') }}" class="quick-tile">
                                    <i class="ph ph-money fs-2 text-dark mb-2 d-block"></i>
                                    <div class="fw-semibold text-dark small">Payroll</div>
                                </a>
                            @else
                                <a href="{{ route('hr.attendance.index') }}" class="quick-tile">
                                    <i class="ph ph-qr-code fs-2 text-dark mb-2 d-block"></i>
                                    <div class="fw-semibold text-dark small">Absensi QR</div>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="ph ph-star text-warning me-2"></i>Pelanggan Favorit (Bintang Gold)</span>
                    <a href="{{ route('master.customers.index') }}" class="small text-decoration-none fw-semibold text-primary">Lihat Pelanggan</a>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-center gap-3">
                    @forelse($topCustomers as $cust)
                        <div class="d-flex align-items-center justify-content-between gap-3 p-3 border rounded-3" style="background-color: var(--sb-sidebar-bg);">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-dark text-white rounded-3 d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 40px; height: 40px;">
                                    {{ strtoupper(substr($cust->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">{{ $cust->name }}</div>
                                    <small class="text-muted text-capitalize">{{ $cust->type }}</small>
                                </div>
                            </div>
                            <div class="text-warning-emphasis fw-bold small tabular-nums">
                                <i class="ph-fill ph-star text-warning"></i> {{ $cust->points }} Bintang
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">Belum ada pelanggan dengan poin loyalitas.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tab Persediaan & Reorder -->
<div x-show="tab === 'inventory'" x-transition.opacity>
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="ph ph-package me-2 text-accent"></i>Informasi Persediaan &amp; Reorder Cepat</span>
            <div class="d-flex gap-2">
                <a href="{{ route('inventory.stock.index') }}" class="btn btn-sm btn-light border">Kartu Stok &amp; Opname</a>
                <a href="{{ route('master.products.index') }}" class="btn btn-sm btn-primary">Master Produk</a>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="row g-3 text-center mb-4">
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border" style="background-color: var(--sb-sidebar-bg);">
                        <div class="text-muted small">Total Supplier</div>
                        <div class="fs-4 fw-bold text-dark tabular-nums">{{ $totalSuppliers }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border" style="background-color: var(--sb-sidebar-bg);">
                        <div class="text-muted small">Total Produk</div>
                        <div class="fs-4 fw-bold text-dark tabular-nums">{{ $totalProducts }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border" style="background-color: var(--sb-sidebar-bg);">
                        <div class="text-muted small">Stok Kritis</div>
                        <div class="fs-4 fw-bold {{ $stokKritis->count() > 0 ? 'text-danger' : 'text-success' }} tabular-nums">{{ $stokKritis->count() }} Item</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border" style="background-color: var(--sb-sidebar-bg);">
                        <div class="text-muted small">Belanja PO Hari Ini</div>
                        <div class="fs-5 fw-bold text-dark tabular-nums">
                            @if(!$isSuperAdmin)
                                Rp {{ number_format($belanjaHariIni, 0, ',', '.') }}
                            @else
                                -
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <h6 class="fw-bold text-danger mb-3 text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.06em;">
                <i class="ph ph-warning-circle me-1"></i>Stok Menipis / Perlu Reorder
            </h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                        @forelse($stokKritis as $product)
                            <tr>
                                <td class="ps-0 fw-medium">{{ $product->name }}</td>
                                <td class="text-center">
                                    <span class="badge bg-danger bg-opacity-10 text-danger tabular-nums">{{ $product->current_stock }} {{ $product->unit }}</span>
                                </td>
                                <td class="text-end text-muted small tabular-nums">Min: {{ $product->stock_minimum }}</td>
                                <td class="text-end pe-0">
                                    @if(in_array(auth()->user()->role, ['owner', 'admin', 'super_admin', 'kasir', 'gudang']))
                                        <a href="{{ route('inventory.po.create', ['product_id' => $product->id]) }}"
                                           class="btn btn-sm btn-outline-primary py-0 px-2"
                                           title="Buat PO untuk {{ $product->name }}">
                                            <i class="ph ph-shopping-cart"></i> PO
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-success py-3">Semua stok dalam kondisi aman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <hr class="my-4">

            <h6 class="fw-bold text-accent mb-3" style="font-size: 0.84rem;">
                <i class="ph ph-clipboard-text me-1"></i>Rekomendasi Pembelian Otomatis (Stok Min, Penjualan 30 Hari &amp; PO Aktif)
            </h6>
            <div class="table-responsive">
                <table class="table table-sm sb-responsive-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Supplier</th>
                            <th class="text-center">Stok</th>
                            <th class="text-center">Terjual 30 Hr</th>
                            <th class="text-center">PO Berjalan</th>
                            <th class="text-center">Saran Order</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($reorderRecommendations ?? collect()) as $rec)
                            @php $recProd = $rec['product']; @endphp
                            <tr>
                                <td data-label="Produk" class="fw-semibold text-dark">{{ $recProd->name }}</td>
                                <td data-label="Supplier" class="small text-muted">{{ $recProd->supplier->name ?? '-' }}</td>
                                <td data-label="Stok" class="text-center tabular-nums">
                                    <span class="badge {{ $rec['current_stock'] <= $rec['stock_minimum'] ? 'bg-danger bg-opacity-10 text-danger' : 'bg-secondary bg-opacity-10 text-dark' }}">
                                        {{ $rec['current_stock'] }} {{ $recProd->unit }}
                                    </span>
                                </td>
                                <td data-label="Terjual 30 Hr" class="text-center tabular-nums">{{ $rec['sold_30d'] }} {{ $recProd->unit }}</td>
                                <td data-label="PO Berjalan" class="text-center tabular-nums">{{ $rec['incoming_po'] }} {{ $recProd->unit }}</td>
                                <td data-label="Saran Order" class="text-center tabular-nums fw-bold text-accent">+{{ $rec['recommended_qty'] }} {{ $recProd->unit }}</td>
                                <td data-label="Aksi" class="text-end">
                                    @if(in_array(auth()->user()->role, ['owner', 'admin', 'super_admin', 'kasir', 'gudang']))
                                        <a href="{{ route('inventory.po.create', ['product_id' => $recProd->id, 'qty' => $rec['recommended_qty']]) }}"
                                           class="btn btn-sm btn-primary py-1 px-2">
                                            <i class="ph ph-shopping-cart"></i> Buat PO (+{{ $rec['recommended_qty'] }})
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3 sb-empty-cell">Belum ada produk yang mendesak untuk dipesan ulang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
