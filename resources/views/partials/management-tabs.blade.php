@php
    $authUser = auth()->user();
    $userRole = $authUser->role;
    $showMgmtTabs = in_array($userRole, ['owner', 'admin', 'super_admin'], true);
@endphp
@if($showMgmtTabs)
<nav class="sb-module-tabs" aria-label="Navigasi Cepat Management">
    @if($authUser->canAccessMenu('employees'))
    <a href="{{ route('hr.employees.index') }}" class="sb-module-tab {{ request()->routeIs('hr.employees.*') ? 'is-active' : '' }}">
        <i class="ph ph-identification-card"></i> <span>Management Karyawan</span>
    </a>
    @endif
    @if($authUser->canAccessMenu('checklists'))
    <a href="{{ route('setting.checklists.index') }}" class="sb-module-tab {{ request()->routeIs('setting.checklists.*') ? 'is-active' : '' }}">
        <i class="ph ph-list-checks"></i> <span>Form Tugas &amp; Ceklis</span>
    </a>
    @endif
    @if($authUser->canAccessMenu('access_control'))
    <a href="{{ route('setting.access.index') }}" class="sb-module-tab {{ request()->routeIs('setting.access.*') ? 'is-active' : '' }}">
        <i class="ph ph-shield-check"></i> <span>Akses &amp; Sandi</span>
    </a>
    @endif
    @if(in_array($userRole, ['owner', 'admin'], true) && $authUser->canAccessMenu('finance_wallets'))
    <a href="{{ route('finance.wallets.index') }}" class="sb-module-tab {{ request()->routeIs('finance.wallets.*') ? 'is-active' : '' }}">
        <i class="ph ph-bank"></i> <span>Dompet &amp; Kas</span>
    </a>
    <a href="{{ route('finance.cash-ledger.index') }}" class="sb-module-tab {{ request()->routeIs('finance.cash-ledger.*') ? 'is-active' : '' }}">
        <i class="ph ph-wallet"></i> <span>Buku Kas</span>
    </a>
    @endif
    @if(in_array($userRole, ['owner', 'admin'], true) && $authUser->canAccessMenu('store_backup'))
    <a href="{{ route('setting.store.index') }}" class="sb-module-tab {{ request()->routeIs('setting.store.*') ? 'is-active' : '' }}">
        <i class="ph ph-storefront"></i> <span>Profil Toko</span>
    </a>
    <a href="{{ route('setting.backup.index') }}" class="sb-module-tab {{ request()->routeIs('setting.backup.*') ? 'is-active' : '' }}">
        <i class="ph ph-cloud-arrow-down"></i> <span>Backup &amp; Export</span>
    </a>
    @endif
</nav>
@endif
