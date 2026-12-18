@php
    $userRole = auth()->user()->role;
    $canSeeOnlineUsers = in_array($userRole, ['owner', 'admin', 'super_admin']);
    $canSeeCustomers = in_array($userRole, ['owner', 'admin', 'super_admin', 'kasir']);
    $canSeeRequests = in_array($userRole, ['owner', 'admin', 'super_admin', 'kasir', 'gudang']);
    $canSeeProjects = in_array($userRole, ['owner', 'admin', 'super_admin']);
@endphp
<nav class="sb-module-tabs" aria-label="Navigasi Cepat Pelanggan &amp; Proyek">
    @if($canSeeCustomers)
    <a href="{{ route('master.customers.index') }}" class="sb-module-tab {{ request()->routeIs('master.customers.*') ? 'is-active' : '' }}">
        <i class="ph ph-users"></i> <span>Data Pelanggan</span>
    </a>
    @endif
    @if($canSeeRequests)
    <a href="{{ route('master.customer-requests.index') }}" class="sb-module-tab {{ request()->routeIs('master.customer-requests.*') ? 'is-active' : '' }}">
        <i class="ph ph-chat-centered-text"></i> <span>Permintaan Pelanggan</span>
    </a>
    @endif
    @if($canSeeProjects)
    <a href="{{ route('project.projects.index') }}" class="sb-module-tab {{ request()->routeIs('project.*') ? 'is-active' : '' }}">
        <i class="ph ph-briefcase"></i> <span>Proyek &amp; Material</span>
    </a>
    @endif
    @if($canSeeOnlineUsers)
    <a href="{{ route('master.online-users.index') }}" class="sb-module-tab {{ request()->routeIs('master.online-users.*') ? 'is-active' : '' }}">
        <i class="ph ph-user-circle"></i> <span>Pembeli Online</span>
    </a>
    @endif
</nav>
