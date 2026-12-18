@php
    $authUser = auth()->user();
    $userRole = $authUser->role;
@endphp
@if(in_array($userRole, ['owner', 'admin', 'super_admin'], true))
<nav class="sb-module-tabs d-print-none" aria-label="Navigasi Cepat Pusat Kendali">
    @if($authUser->canAccessMenu('dashboard'))
    <a href="{{ route('dashboard') }}" class="sb-module-tab {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
        <i class="ph ph-squares-four"></i> <span>Ringkasan Dashboard</span>
    </a>
    @endif
    @if($authUser->canAccessMenu('sales_reports'))
    <a href="{{ route('reports.sales.index') }}" class="sb-module-tab {{ request()->routeIs('reports.sales.*') ? 'is-active' : '' }}">
        <i class="ph ph-chart-line-up"></i> <span>Laporan Penjualan</span>
    </a>
    @endif
    @if(in_array($userRole, ['owner', 'admin'], true) && $authUser->canAccessMenu('finance_wallets'))
    <a href="{{ route('finance.cash-flow.index') }}" class="sb-module-tab {{ request()->routeIs('finance.cash-flow.*') ? 'is-active' : '' }}">
        <i class="ph ph-arrows-left-right"></i> <span>Laporan Arus Kas</span>
    </a>
    @endif
    @if(in_array($userRole, ['owner', 'admin'], true) && $authUser->canAccessMenu('targets_store'))
    <a href="{{ route('setting.targets.index') }}" class="sb-module-tab {{ request()->routeIs('setting.targets.*') ? 'is-active' : '' }}">
        <i class="ph ph-target"></i> <span>Strategi &amp; Target</span>
    </a>
    @endif
</nav>
@endif
