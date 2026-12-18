@php
    $userRole = auth()->user()->role;
    $canSeeAssets = in_array($userRole, ['owner', 'admin', 'super_admin'], true);
@endphp
<nav class="sb-module-tabs" aria-label="Navigasi Cepat Armada &amp; Aset">
    @if($canSeeAssets)
    <a href="{{ route('fleet.assets.index') }}" class="sb-module-tab {{ request()->routeIs('fleet.assets.*') && request()->get('tab') !== 'checklist' ? 'is-active' : '' }}">
        <i class="ph ph-buildings"></i> <span>Register Aset</span>
    </a>
    <a href="{{ route('fleet.assets.index', ['tab' => 'checklist']) }}" class="sb-module-tab {{ request()->routeIs('fleet.assets.*') && request()->get('tab') === 'checklist' ? 'is-active' : '' }}">
        <i class="ph ph-list-checks"></i> <span>Checklist Rutin Aset</span>
    </a>
    @endif
    <a href="{{ route('fleet.vehicles.index') }}" class="sb-module-tab {{ request()->routeIs('fleet.vehicles.*') ? 'is-active' : '' }}">
        <i class="ph ph-truck"></i> <span>Armada</span>
    </a>
    <a href="{{ route('fleet.jobs.index') }}" class="sb-module-tab {{ request()->routeIs('fleet.jobs.*') ? 'is-active' : '' }}">
        <i class="ph ph-map-pin"></i> <span>Perjalanan Armada</span>
    </a>
</nav>
