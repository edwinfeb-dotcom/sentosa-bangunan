<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sentosa Bangunan') | Sentosa Bangunan</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    @include('partials.theme-init')
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
@php
    $authUser = auth()->user();
    $userRole = $authUser->role;
    $hasCustomMenus = is_array($authUser->allowed_menus);
    $activeMenuGroup = match (true) {
        request()->routeIs('hr.employees.*', 'setting.checklists.*', 'setting.access.*', 'setting.store.*', 'setting.backup.*', 'finance.wallets.*', 'finance.cash-ledger.*') => 'management',
        request()->routeIs('hr.attendance.*', 'hr.payroll.*') => 'sdm',
        request()->routeIs('master.products.*', 'master.categories.*', 'master.units.*', 'master.suppliers.*', 'inventory.*', 'catalog.qr') => 'barang',
        request()->routeIs('pos.*', 'public-orders.*', 'finance.agent-transactions.*') => 'kasir_online',
        request()->routeIs('master.customers.*', 'master.customer-requests.*', 'master.online-users.*', 'project.*') => 'pelanggan_project',
        request()->routeIs('fleet.*') => 'armada',
        request()->routeIs('reports.sales.*', 'finance.cash-flow.*', 'setting.targets.*') => 'pusat_kendali',
        default => 'utama',
    };
@endphp
<body class="@yield('body-class')"
      x-data="appShell('{{ $activeMenuGroup }}')"
      @keydown.window.ctrl.k.prevent="openCmd()"
      @keydown.window.meta.k.prevent="openCmd()"
      @keydown.window.escape="cmdOpen ? (cmdOpen = false) : (sidebarOpen = false)">

    <div class="app-shell">
        <!-- Mobile Backdrop -->
        <div class="sidebar-backdrop d-print-none" :class="{ 'is-open': sidebarOpen }" @click="sidebarOpen = false"></div>

        <!-- SIDEBAR -->
        <aside id="appSidebar" class="app-sidebar d-print-none" :class="{ 'is-open': sidebarOpen }">
            <div class="sidebar-brand">
                <a href="{{ route('dashboard') }}" class="d-flex align-items-center text-decoration-none gap-2">
                    <div class="bg-white sb-logo-box border rounded-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 60px; height: 40px; padding: 3px 5px;">
                        <img src="{{ asset('images/logo.png?v=2') }}" alt="Logo Sentosa" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                    </div>
                    <div style="line-height: 1.2;">
                        <div class="fw-bold text-white" style="font-size: 0.94rem; letter-spacing: -0.02em;">Sentosa Bangunan</div>
                        <div class="text-uppercase fw-semibold" style="font-size: 0.63rem; letter-spacing: 0.08em; color: #fb923c;">
                            {{ $userRole === 'kasir' ? 'Panel Kasir Toko' : 'ERP Manajemen Toko' }}
                        </div>
                    </div>
                </a>
                <button type="button" class="btn btn-sm btn-outline-light border-secondary d-lg-none" @click="sidebarOpen = false" aria-label="Tutup Menu">
                    <i class="ph ph-x"></i>
                </button>
            </div>

            <nav class="sidebar-nav">
                @if($userRole === 'kasir' && !$hasCustomMenus)
                    <div class="sidebar-section-label pt-1">Menu Kasir</div>
                    <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="ph ph-house-line"></i> <span>Beranda Kasir</span>
                    </a>
                    <a href="{{ route('pos.session.index') }}" class="sidebar-link {{ request()->routeIs('pos.session.*', 'pos.index', 'pos.receipt*') ? 'active' : '' }}">
                        <i class="ph ph-desktop"></i> <span>Kasir (POS)</span>
                    </a>
                    <a href="{{ route('pos.manual-products.index') }}" class="sidebar-link {{ request()->routeIs('pos.manual-products.*') ? 'active' : '' }}">
                        <i class="ph ph-note-pencil"></i> <span>List Barang Manual</span>
                    </a>
                    <a href="{{ route('finance.agent-transactions.index') }}" class="sidebar-link {{ request()->routeIs('finance.agent-transactions.*') ? 'active' : '' }}">
                        <i class="ph ph-bank"></i> <span>Layanan Agen Bank</span>
                    </a>
                    <a href="{{ route('public-orders.index') }}" class="sidebar-link justify-content-between {{ request()->routeIs('public-orders.*') ? 'active' : '' }}">
                        <span class="d-flex align-items-center gap-2">
                            <i class="ph ph-globe"></i> <span>Pesanan Online</span>
                        </span>
                        <span data-pending-orders-badge class="badge bg-warning text-dark {{ ($pendingOnlineOrdersCount ?? 0) > 0 ? '' : 'd-none' }}">{{ $pendingOnlineOrdersCount ?? 0 }}</span>
                    </a>
                    <a href="{{ route('catalog.qr') }}" class="sidebar-link {{ request()->routeIs('catalog.qr') ? 'active' : '' }}">
                        <i class="ph ph-qr-code"></i> <span>QR Web Pelanggan</span>
                    </a>

                    <div class="sidebar-section-label">Produk & Pelanggan</div>
                    <a href="{{ route('master.categories.index') }}" class="sidebar-link {{ request()->routeIs('master.categories.*') ? 'active' : '' }}">
                        <i class="ph ph-tag"></i> <span>Kategori</span>
                    </a>
                    <a href="{{ route('master.products.index') }}" class="sidebar-link {{ request()->routeIs('master.products.index', 'master.products.create', 'master.products.edit') ? 'active' : '' }}">
                        <i class="ph ph-package"></i> <span>Produk &amp; Barcode</span>
                    </a>
                    <a href="{{ route('master.products.barcode') }}" class="sidebar-link {{ request()->routeIs('master.products.barcode') ? 'active' : '' }}">
                        <i class="ph ph-barcode"></i> <span>Cetak Barcode &amp; QR</span>
                    </a>
                    <a href="{{ route('master.units.index') }}" class="sidebar-link {{ request()->routeIs('master.units.*') ? 'active' : '' }}">
                        <i class="ph ph-ruler"></i> <span>Master Satuan</span>
                    </a>
                    <a href="{{ route('master.customers.index') }}" class="sidebar-link {{ request()->routeIs('master.customers.*') ? 'active' : '' }}">
                        <i class="ph ph-users"></i> <span>Pelanggan &amp; Poin</span>
                    </a>
                    <a href="{{ route('master.customer-requests.index') }}" class="sidebar-link {{ request()->routeIs('master.customer-requests.*') ? 'active' : '' }}">
                        <i class="ph ph-chat-centered-text"></i> <span>Permintaan Pelanggan</span>
                    </a>

                    <div class="sidebar-section-label">Pembelian &amp; Retur</div>
                    <a href="{{ route('inventory.po.index') }}" class="sidebar-link {{ request()->routeIs('inventory.po.*') ? 'active' : '' }}">
                        <i class="ph ph-shopping-cart"></i> <span>Purchase Order</span>
                    </a>
                    <a href="{{ route('inventory.jit.index') }}" class="sidebar-link {{ request()->routeIs('inventory.jit.*') ? 'active' : '' }}">
                        <i class="ph ph-bag"></i> <span>JIT (Titip Beli)</span>
                    </a>
                    <a href="{{ route('inventory.invoices.index') }}" class="sidebar-link {{ (request()->routeIs('inventory.invoices.*') && request('status') !== 'unpaid') ? 'active' : '' }}">
                        <i class="ph ph-receipt"></i> <span>Nota Supplier (Bon)</span>
                    </a>
                    <a href="{{ route('inventory.invoices.index', ['status' => 'unpaid']) }}" class="sidebar-link {{ (request()->routeIs('inventory.invoices.*') && request('status') === 'unpaid') ? 'active' : '' }}">
                        <i class="ph ph-clock-countdown"></i> <span>Hutang Dagang (Tempo)</span>
                    </a>
                    <a href="{{ route('inventory.returns.index') }}" class="sidebar-link {{ request()->routeIs('inventory.returns.*') ? 'active' : '' }}">
                        <i class="ph ph-arrow-u-up-left"></i> <span>Retur Supplier</span>
                    </a>
                    <a href="{{ route('inventory.stock.index') }}" class="sidebar-link {{ request()->routeIs('inventory.stock.*') ? 'active' : '' }}">
                        <i class="ph ph-stack"></i> <span>Kartu Stok &amp; Opname</span>
                    </a>

                    <div class="sidebar-section-label">Laporan & Kas</div>
                    <a href="{{ route('reports.sales.index') }}" class="sidebar-link {{ request()->routeIs('reports.sales.*') ? 'active' : '' }}">
                        <i class="ph ph-chart-line-up"></i> <span>Laporan Penjualan</span>
                    </a>
                    <a href="{{ route('daily-reports.index') }}" class="sidebar-link {{ request()->routeIs('daily-reports.*') ? 'active' : '' }}">
                        <i class="ph ph-clipboard-text"></i> <span>Laporan Harian</span>
                    </a>
                    <a href="{{ route('finance.cash-ledger.index') }}" class="sidebar-link {{ request()->routeIs('finance.cash-ledger.*') ? 'active' : '' }}">
                        <i class="ph ph-wallet"></i> <span>Buku Kas Shift</span>
                    </a>

                    <div class="sidebar-section-label">Pribadi</div>
                    <a href="{{ route('hr.attendance.index') }}" class="sidebar-link {{ request()->routeIs('hr.attendance.*') ? 'active' : '' }}">
                        <i class="ph ph-qr-code"></i> <span>Absensi &amp; Scan QR</span>
                    </a>
                @elseif($userRole === 'karyawan' && !$hasCustomMenus)
                    <div class="sidebar-section-label pt-1">Menu Karyawan</div>
                    <a href="{{ route('hr.attendance.index') }}" class="sidebar-link {{ request()->routeIs('hr.attendance.*') ? 'active' : '' }}">
                        <i class="ph ph-qr-code"></i> <span>Absensi &amp; Scan QR</span>
                    </a>
                    <a href="{{ route('daily-reports.index') }}" class="sidebar-link {{ request()->routeIs('daily-reports.*') ? 'active' : '' }}">
                        <i class="ph ph-clipboard-text"></i> <span>Laporan Harian</span>
                    </a>
                @elseif($userRole === 'gudang' && !$hasCustomMenus)
                    <div class="sidebar-section-label pt-1">Menu Gudang &amp; Stok</div>
                    <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="ph ph-warehouse"></i> <span>Dashboard Gudang</span>
                    </a>
                    <a href="{{ route('public-orders.index') }}" class="sidebar-link justify-content-between {{ request()->routeIs('public-orders.*') ? 'active' : '' }}">
                        <span class="d-flex align-items-center gap-2">
                            <i class="ph ph-globe"></i> <span>Pesanan Online</span>
                        </span>
                        <span data-pending-orders-badge class="badge bg-warning text-dark {{ ($pendingOnlineOrdersCount ?? 0) > 0 ? '' : 'd-none' }}">{{ $pendingOnlineOrdersCount ?? 0 }}</span>
                    </a>
                    <a href="{{ route('inventory.stock.index') }}" class="sidebar-link {{ request()->routeIs('inventory.stock.*') ? 'active' : '' }}">
                        <i class="ph ph-stack"></i> <span>Kartu Stok &amp; Opname</span>
                    </a>
                    <a href="{{ route('master.products.index') }}" class="sidebar-link {{ request()->routeIs('master.products.index', 'master.products.create', 'master.products.edit') ? 'active' : '' }}">
                        <i class="ph ph-package"></i> <span>Produk &amp; Barcode</span>
                    </a>
                    <a href="{{ route('master.products.barcode') }}" class="sidebar-link {{ request()->routeIs('master.products.barcode') ? 'active' : '' }}">
                        <i class="ph ph-barcode"></i> <span>Cetak Barcode &amp; QR</span>
                    </a>
                    <a href="{{ route('master.units.index') }}" class="sidebar-link {{ request()->routeIs('master.units.*') ? 'active' : '' }}">
                        <i class="ph ph-ruler"></i> <span>Master Satuan</span>
                    </a>
                    <a href="{{ route('master.customer-requests.index') }}" class="sidebar-link {{ request()->routeIs('master.customer-requests.*') ? 'active' : '' }}">
                        <i class="ph ph-chat-centered-text"></i> <span>Permintaan Pelanggan</span>
                    </a>
                    <a href="{{ route('inventory.po.index') }}" class="sidebar-link {{ request()->routeIs('inventory.po.*') ? 'active' : '' }}">
                        <i class="ph ph-shopping-cart"></i> <span>Purchase Order</span>
                    </a>
                    <a href="{{ route('inventory.jit.index') }}" class="sidebar-link {{ request()->routeIs('inventory.jit.*') ? 'active' : '' }}">
                        <i class="ph ph-bag"></i> <span>JIT (Titip Beli)</span>
                    </a>
                    <a href="{{ route('inventory.invoices.index') }}" class="sidebar-link {{ (request()->routeIs('inventory.invoices.*') && request('status') !== 'unpaid') ? 'active' : '' }}">
                        <i class="ph ph-receipt"></i> <span>Nota Supplier (Bon)</span>
                    </a>
                    <a href="{{ route('inventory.invoices.index', ['status' => 'unpaid']) }}" class="sidebar-link {{ (request()->routeIs('inventory.invoices.*') && request('status') === 'unpaid') ? 'active' : '' }}">
                        <i class="ph ph-clock-countdown"></i> <span>Hutang Dagang (Tempo)</span>
                    </a>
                    <a href="{{ route('inventory.returns.index') }}" class="sidebar-link {{ request()->routeIs('inventory.returns.*') ? 'active' : '' }}">
                        <i class="ph ph-arrow-u-up-left"></i> <span>Retur Supplier</span>
                    </a>
                    <a href="{{ route('fleet.jobs.index') }}" class="sidebar-link {{ request()->routeIs('fleet.jobs.*') ? 'active' : '' }}">
                        <i class="ph ph-map-pin-line"></i> <span>Jadwal Pengiriman</span>
                    </a>

                    <div class="sidebar-section-label">Pribadi</div>
                    <a href="{{ route('hr.attendance.index') }}" class="sidebar-link {{ request()->routeIs('hr.attendance.*') ? 'active' : '' }}">
                        <i class="ph ph-qr-code"></i> <span>Absensi &amp; Scan QR</span>
                    </a>
                    <a href="{{ route('daily-reports.index') }}" class="sidebar-link {{ request()->routeIs('daily-reports.*') ? 'active' : '' }}">
                        <i class="ph ph-clipboard-text"></i> <span>Laporan Harian</span>
                    </a>
                @elseif($userRole === 'driver' && !$hasCustomMenus)
                    <div class="sidebar-section-label pt-1">Menu Driver &amp; Armada</div>
                    <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="ph ph-truck"></i> <span>Dashboard Driver</span>
                    </a>
                    <a href="{{ route('fleet.jobs.index') }}" class="sidebar-link {{ request()->routeIs('fleet.jobs.*') ? 'active' : '' }}">
                        <i class="ph ph-map-pin-line"></i> <span>Jadwal Pengiriman</span>
                    </a>
                    <a href="{{ route('fleet.vehicles.index') }}" class="sidebar-link {{ request()->routeIs('fleet.vehicles.*') ? 'active' : '' }}">
                        <i class="ph ph-car"></i> <span>Daftar Armada</span>
                    </a>

                    <div class="sidebar-section-label">Pribadi</div>
                    <a href="{{ route('hr.attendance.index') }}" class="sidebar-link {{ request()->routeIs('hr.attendance.*') ? 'active' : '' }}">
                        <i class="ph ph-qr-code"></i> <span>Absensi &amp; Scan QR</span>
                    </a>
                    <a href="{{ route('daily-reports.index') }}" class="sidebar-link {{ request()->routeIs('daily-reports.*') ? 'active' : '' }}">
                        <i class="ph ph-clipboard-text"></i> <span>Laporan Harian</span>
                    </a>
                @else
                    <div class="sidebar-section-label pt-1">Menu Utama Toko</div>
                    @if($authUser->canAccessMenu('dashboard'))
                    <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="ph ph-squares-four"></i> <span>1. Dashboard</span>
                    </a>
                    @endif
                    @if($authUser->canAccessMenu('daily_reports'))
                    <a href="{{ route('daily-reports.create') }}" class="sidebar-link {{ request()->routeIs('daily-reports.create') ? 'active' : '' }}">
                        <i class="ph ph-note-pencil"></i> <span>2. Laporan Harian</span>
                    </a>
                    <a href="{{ route('daily-reports.index') }}" class="sidebar-link {{ request()->routeIs('daily-reports.index') ? 'active' : '' }}">
                        <i class="ph ph-check-square"></i> <span>3. Verifikasi Harian</span>
                    </a>
                    @endif

                    @php
                        $showGroupManagement = $authUser->canAccessMenu('employees')
                            || $authUser->canAccessMenu('checklists')
                            || $authUser->canAccessMenu('access_control')
                            || ($authUser->canAccessMenu('finance_wallets') && ($userRole !== 'super_admin'))
                            || ($authUser->canAccessMenu('store_backup') && ($userRole !== 'super_admin'));
                        $showGroupSdm = $authUser->canAccessMenu('attendance')
                            || ($authUser->canAccessMenu('payroll') && ($userRole !== 'super_admin'));
                        $showGroupBarang = $authUser->canAccessMenu('products')
                            || $authUser->canAccessMenu('inventory')
                            || $authUser->canAccessMenu('public_orders');
                        $showGroupPos = $authUser->canAccessMenu('pos')
                            || $authUser->canAccessMenu('public_orders')
                            || $authUser->canAccessMenu('agent_transactions');
                        $showGroupCustomer = $authUser->canAccessMenu('customers')
                            || $authUser->canAccessMenu('projects');
                        $showGroupFleet = $authUser->canAccessMenu('fleet_assets');
                        $showGroupControl = $authUser->canAccessMenu('sales_reports')
                            || ($authUser->canAccessMenu('finance_wallets') && ($userRole !== 'super_admin'))
                            || ($authUser->canAccessMenu('targets_store') && ($userRole !== 'super_admin'));
                    @endphp

                    @if($showGroupManagement)
                    <button type="button" class="sidebar-group-btn" :class="{ 'is-open': isGroupOpen('management') }" :aria-expanded="isGroupOpen('management').toString()" @click="toggleGroup('management')">
                        <span>4. Management</span>
                        <i class="ph ph-caret-down" aria-hidden="true"></i>
                    </button>
                    <div x-show="isGroupOpen('management')" x-transition.opacity>
                        @if($authUser->canAccessMenu('employees'))
                        <a href="{{ route('hr.employees.index') }}" class="sidebar-link {{ request()->routeIs('hr.employees.*') ? 'active' : '' }}">
                            <i class="ph ph-identification-card"></i> <span>Management Karyawan</span>
                        </a>
                        @endif
                        @if($authUser->canAccessMenu('checklists'))
                        <a href="{{ route('setting.checklists.index') }}" class="sidebar-link {{ request()->routeIs('setting.checklists.*') ? 'active' : '' }}">
                            <i class="ph ph-list-checks"></i> <span>Form Tugas &amp; Ceklis</span>
                        </a>
                        @endif
                        @if($authUser->canAccessMenu('access_control'))
                        <a href="{{ route('setting.access.index') }}" class="sidebar-link {{ request()->routeIs('setting.access.*') ? 'active' : '' }}">
                            <i class="ph ph-shield-check"></i> <span>Akses &amp; Sandi</span>
                        </a>
                        @endif
                        @if($userRole !== 'super_admin' && $authUser->canAccessMenu('finance_wallets'))
                        @if(in_array($userRole, ['owner', 'admin'], true) || $hasCustomMenus)
                        <a href="{{ route('finance.wallets.index') }}" class="sidebar-link {{ request()->routeIs('finance.wallets.*') ? 'active' : '' }}">
                            <i class="ph ph-bank"></i> <span>Dompet &amp; Kas</span>
                        </a>
                        <a href="{{ route('finance.cash-ledger.index') }}" class="sidebar-link {{ request()->routeIs('finance.cash-ledger.*') ? 'active' : '' }}">
                            <i class="ph ph-wallet"></i> <span>Buku Kas</span>
                        </a>
                        @endif
                        @endif
                        @if($userRole !== 'super_admin' && $authUser->canAccessMenu('store_backup'))
                        <a href="{{ route('setting.store.index') }}" class="sidebar-link {{ request()->routeIs('setting.store.*') ? 'active' : '' }}">
                            <i class="ph ph-storefront"></i> <span>Profil Toko &amp; Rekening</span>
                        </a>
                        <a href="{{ route('setting.backup.index') }}" class="sidebar-link {{ request()->routeIs('setting.backup.*') ? 'active' : '' }}">
                            <i class="ph ph-cloud-arrow-down"></i> <span>Backup &amp; Export</span>
                        </a>
                        @endif
                    </div>
                    @endif

                    @if($showGroupSdm)
                    <button type="button" class="sidebar-group-btn" :class="{ 'is-open': isGroupOpen('sdm') }" :aria-expanded="isGroupOpen('sdm').toString()" @click="toggleGroup('sdm')">
                        <span>5. {{ ($userRole === 'super_admin' || !$authUser->canAccessMenu('payroll')) ? 'Absensi & SDM' : 'Gaji & Slip' }}</span>
                        <i class="ph ph-caret-down" aria-hidden="true"></i>
                    </button>
                    <div x-show="isGroupOpen('sdm')" x-transition.opacity>
                        @if($authUser->canAccessMenu('attendance'))
                        <a href="{{ route('hr.attendance.index') }}" class="sidebar-link {{ request()->routeIs('hr.attendance.*') ? 'active' : '' }}">
                            <i class="ph ph-qr-code"></i> <span>Absensi &amp; Scan QR</span>
                        </a>
                        @endif
                        @if($userRole !== 'super_admin' && $authUser->canAccessMenu('payroll'))
                        <a href="{{ route('hr.payroll.index') }}" class="sidebar-link {{ request()->routeIs('hr.payroll.*') ? 'active' : '' }}">
                            <i class="ph ph-money"></i> <span>Payroll &amp; Bonus</span>
                        </a>
                        @endif
                    </div>
                    @endif

                    @if($showGroupBarang)
                    <button type="button" class="sidebar-group-btn" :class="{ 'is-open': isGroupOpen('barang') }" :aria-expanded="isGroupOpen('barang').toString()" @click="toggleGroup('barang')">
                        <span>6. Barang &amp; Supplier</span>
                        <i class="ph ph-caret-down" aria-hidden="true"></i>
                    </button>
                    <div x-show="isGroupOpen('barang')" x-transition.opacity>
                        @if($authUser->canAccessMenu('products'))
                        <a href="{{ route('master.products.index') }}" class="sidebar-link {{ request()->routeIs('master.products.index', 'master.products.create', 'master.products.edit') ? 'active' : '' }}">
                            <i class="ph ph-package"></i> <span>Master Barang (Produk)</span>
                        </a>
                        <a href="{{ route('master.products.barcode') }}" class="sidebar-link {{ request()->routeIs('master.products.barcode') ? 'active' : '' }}">
                            <i class="ph ph-barcode"></i> <span>Cetak Barcode &amp; QR</span>
                        </a>
                        <a href="{{ route('master.categories.index') }}" class="sidebar-link {{ request()->routeIs('master.categories.*') ? 'active' : '' }}">
                            <i class="ph ph-tag"></i> <span>Kategori</span>
                        </a>
                        <a href="{{ route('master.units.index') }}" class="sidebar-link {{ request()->routeIs('master.units.*') ? 'active' : '' }}">
                            <i class="ph ph-ruler"></i> <span>Master Satuan</span>
                        </a>
                        @endif
                        @if($authUser->canAccessMenu('inventory'))
                        <a href="{{ route('inventory.po.index') }}" class="sidebar-link {{ request()->routeIs('inventory.po.*') ? 'active' : '' }}">
                            <i class="ph ph-shopping-cart"></i> <span>Purchase Order</span>
                        </a>
                        <a href="{{ route('inventory.jit.index') }}" class="sidebar-link {{ request()->routeIs('inventory.jit.*') ? 'active' : '' }}">
                            <i class="ph ph-bag"></i> <span>JIT (Titip Beli)</span>
                        </a>
                        <a href="{{ route('inventory.invoices.index') }}" class="sidebar-link {{ (request()->routeIs('inventory.invoices.*') && request('status') !== 'unpaid') ? 'active' : '' }}">
                            <i class="ph ph-receipt"></i> <span>Nota Supplier (Bon)</span>
                        </a>
                        <a href="{{ route('inventory.invoices.index', ['status' => 'unpaid']) }}" class="sidebar-link {{ (request()->routeIs('inventory.invoices.*') && request('status') === 'unpaid') ? 'active' : '' }}">
                            <i class="ph ph-clock-countdown"></i> <span>Hutang Dagang (Tempo)</span>
                        </a>
                        @if(in_array($userRole, ['owner', 'admin', 'super_admin', 'gudang']) || $hasCustomMenus)
                        <a href="{{ route('master.suppliers.index') }}" class="sidebar-link {{ request()->routeIs('master.suppliers.*') ? 'active' : '' }}">
                            <i class="ph ph-buildings"></i> <span>Supplier</span>
                        </a>
                        @endif
                        <a href="{{ route('inventory.returns.index') }}" class="sidebar-link {{ request()->routeIs('inventory.returns.*') ? 'active' : '' }}">
                            <i class="ph ph-arrow-u-up-left"></i> <span>Retur Supplier</span>
                        </a>
                        <a href="{{ route('inventory.stock.index') }}" class="sidebar-link {{ request()->routeIs('inventory.stock.*') ? 'active' : '' }}">
                            <i class="ph ph-stack"></i> <span>Kartu Stok &amp; Opname</span>
                        </a>
                        @endif
                        @if($authUser->canAccessMenu('public_orders'))
                        <a href="{{ route('catalog.qr') }}" class="sidebar-link {{ request()->routeIs('catalog.qr') ? 'active' : '' }}">
                            <i class="ph ph-qr-code"></i> <span>QR Web Pelanggan</span>
                        </a>
                        @endif
                    </div>
                    @endif

                    @if($showGroupPos)
                    <button type="button" class="sidebar-group-btn" :class="{ 'is-open': isGroupOpen('kasir_online') }" :aria-expanded="isGroupOpen('kasir_online').toString()" @click="toggleGroup('kasir_online')">
                        <span>7. POS / Kasir</span>
                        <i class="ph ph-caret-down" aria-hidden="true"></i>
                    </button>
                    <div x-show="isGroupOpen('kasir_online')" x-transition.opacity>
                        @if($authUser->canAccessMenu('pos'))
                        <a href="{{ route('pos.session.index') }}" class="sidebar-link {{ request()->routeIs('pos.session.*', 'pos.index', 'pos.receipt*') ? 'active' : '' }}">
                            <i class="ph ph-desktop"></i> <span>Kasir (POS)</span>
                        </a>
                        <a href="{{ route('pos.manual-products.index') }}" class="sidebar-link {{ request()->routeIs('pos.manual-products.*') ? 'active' : '' }}">
                            <i class="ph ph-note-pencil"></i> <span>List Barang Manual</span>
                        </a>
                        @if($authUser->canAccessMenu('sales_reports'))
                        <a href="{{ route('reports.sales.index') }}" class="sidebar-link {{ request()->routeIs('reports.sales.*') ? 'active' : '' }}">
                            <i class="ph ph-receipt"></i> <span>Riwayat Transaksi &amp; Struk</span>
                        </a>
                        @endif
                        @if($userRole !== 'super_admin' && $authUser->canAccessMenu('finance_wallets'))
                        <a href="{{ route('finance.cash-ledger.index') }}" class="sidebar-link {{ request()->routeIs('finance.cash-ledger.*') ? 'active' : '' }}">
                            <i class="ph ph-wallet"></i> <span>Kas Shift (Masuk/Keluar)</span>
                        </a>
                        @endif
                        @endif
                        @if($authUser->canAccessMenu('public_orders'))
                        <a href="{{ route('public-orders.index') }}" class="sidebar-link justify-content-between {{ request()->routeIs('public-orders.*') ? 'active' : '' }}">
                            <span class="d-flex align-items-center gap-2">
                                <i class="ph ph-globe"></i> <span>Pesanan Online</span>
                            </span>
                            <span data-pending-orders-badge class="badge bg-warning text-dark {{ ($pendingOnlineOrdersCount ?? 0) > 0 ? '' : 'd-none' }}">{{ $pendingOnlineOrdersCount ?? 0 }}</span>
                        </a>
                        @endif
                        @if($authUser->canAccessMenu('agent_transactions'))
                        <a href="{{ route('finance.agent-transactions.index') }}" class="sidebar-link {{ request()->routeIs('finance.agent-transactions.*') ? 'active' : '' }}">
                            <i class="ph ph-bank"></i> <span>Layanan Agen Bank</span>
                        </a>
                        @endif
                    </div>
                    @endif

                    @if($showGroupCustomer)
                    <button type="button" class="sidebar-group-btn" :class="{ 'is-open': isGroupOpen('pelanggan_project') }" :aria-expanded="isGroupOpen('pelanggan_project').toString()" @click="toggleGroup('pelanggan_project')">
                        <span>8. Pelanggan &amp; Project</span>
                        <i class="ph ph-caret-down" aria-hidden="true"></i>
                    </button>
                    <div x-show="isGroupOpen('pelanggan_project')" x-transition.opacity>
                        @if($authUser->canAccessMenu('customers'))
                        <a href="{{ route('master.customers.index') }}" class="sidebar-link {{ request()->routeIs('master.customers.*') ? 'active' : '' }}">
                            <i class="ph ph-users"></i> <span>Pelanggan</span>
                        </a>
                        <a href="{{ route('master.customer-requests.index') }}" class="sidebar-link {{ request()->routeIs('master.customer-requests.*') ? 'active' : '' }}">
                            <i class="ph ph-chat-centered-text"></i> <span>Permintaan Pelanggan</span>
                        </a>
                        @endif
                        @if($authUser->canAccessMenu('projects'))
                        <a href="{{ route('project.projects.index') }}" class="sidebar-link {{ request()->routeIs('project.*') ? 'active' : '' }}">
                            <i class="ph ph-briefcase"></i> <span>Proyek &amp; Material</span>
                        </a>
                        @endif
                        @if($authUser->canAccessMenu('customers'))
                        <a href="{{ route('master.online-users.index') }}" class="sidebar-link {{ request()->routeIs('master.online-users.*') ? 'active' : '' }}">
                            <i class="ph ph-user-circle"></i> <span>User Pembeli Online</span>
                        </a>
                        @endif
                    </div>
                    @endif

                    @if($showGroupFleet)
                    <button type="button" class="sidebar-group-btn" :class="{ 'is-open': isGroupOpen('armada') }" :aria-expanded="isGroupOpen('armada').toString()" @click="toggleGroup('armada')">
                        <span>9. Armada &amp; Aset</span>
                        <i class="ph ph-caret-down" aria-hidden="true"></i>
                    </button>
                    <div x-show="isGroupOpen('armada')" x-transition.opacity>
                        <a href="{{ route('fleet.assets.index') }}" class="sidebar-link {{ request()->routeIs('fleet.assets.*') ? 'active' : '' }}">
                            <i class="ph ph-buildings"></i> <span>Register Aset</span>
                        </a>
                        <a href="{{ route('fleet.vehicles.index') }}" class="sidebar-link {{ request()->routeIs('fleet.vehicles.*') ? 'active' : '' }}">
                            <i class="ph ph-truck"></i> <span>Armada</span>
                        </a>
                        <a href="{{ route('fleet.jobs.index') }}" class="sidebar-link {{ request()->routeIs('fleet.jobs.*') ? 'active' : '' }}">
                            <i class="ph ph-map-pin"></i> <span>Perjalanan Armada</span>
                        </a>
                    </div>
                    @endif

                    @if($showGroupControl)
                    <button type="button" class="sidebar-group-btn" :class="{ 'is-open': isGroupOpen('pusat_kendali') }" :aria-expanded="isGroupOpen('pusat_kendali').toString()" @click="toggleGroup('pusat_kendali')">
                        <span>10. Pusat Kendali</span>
                        <i class="ph ph-caret-down" aria-hidden="true"></i>
                    </button>
                    <div x-show="isGroupOpen('pusat_kendali')" x-transition.opacity>
                        @if($authUser->canAccessMenu('sales_reports'))
                        <a href="{{ route('reports.sales.index') }}" class="sidebar-link {{ request()->routeIs('reports.sales.*') ? 'active' : '' }}">
                            <i class="ph ph-chart-line-up"></i> <span>Laporan Penjualan</span>
                        </a>
                        @endif
                        @if($userRole !== 'super_admin' && $authUser->canAccessMenu('finance_wallets'))
                        <a href="{{ route('finance.cash-flow.index') }}" class="sidebar-link {{ request()->routeIs('finance.cash-flow.*') ? 'active' : '' }}">
                            <i class="ph ph-arrows-left-right"></i> <span>Laporan Arus Kas</span>
                        </a>
                        @endif
                        @if($userRole !== 'super_admin' && $authUser->canAccessMenu('targets_store'))
                        <a href="{{ route('setting.targets.index') }}" class="sidebar-link {{ request()->routeIs('setting.targets.*') ? 'active' : '' }}">
                            <i class="ph ph-target"></i> <span>Strategi &amp; Target</span>
                        </a>
                        @endif
                    </div>
                    @endif
                @endif

                <div class="sidebar-section-label">Akun Saya</div>
                <a href="{{ route('profile.password') }}" class="sidebar-link {{ request()->routeIs('profile.password*') ? 'active' : '' }}">
                    <i class="ph ph-lock-key"></i> <span>Ganti Password</span>
                </a>
            </nav>

            <div class="sidebar-footer d-none d-lg-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-width-0">
                    <div class="text-white rounded-2 d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                         style="width: 32px; height: 32px; font-size: 0.8rem; background-color: {{ $userRole === 'kasir' ? 'var(--sb-accent)' : '#2f2a25' }}; border: 1px solid rgba(255,255,255,0.14);">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="text-truncate" style="line-height: 1.2;">
                        <div class="fw-semibold text-white text-truncate" style="font-size: 0.8rem;">{{ auth()->user()->name }}</div>
                        <div class="text-uppercase" style="font-size: 0.64rem; letter-spacing: 0.06em; color: #a8a29e;">{{ \App\Models\User::roleLabel($userRole) }}</div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- MAIN WORKSPACE -->
        <div class="app-main">
            <!-- TOPBAR -->
            <header class="app-topbar d-print-none">
                <div class="d-flex align-items-center gap-2 gap-sm-3 min-w-0 flex-grow-1">
                    <button type="button" class="btn btn-light border btn-sm d-lg-none flex-shrink-0" @click="sidebarOpen = true" :aria-expanded="sidebarOpen.toString()" aria-controls="appSidebar" aria-label="Buka Menu">
                        <i class="ph ph-list fs-5" aria-hidden="true"></i>
                    </button>
                    <h1 class="mb-0 fw-bold text-dark text-truncate" style="font-size: 1rem; letter-spacing: -0.02em;">@yield('title', 'Sentosa Bangunan')</h1>
                </div>

                <div class="sb-toolbar-group flex-shrink-0 ms-2">
                    @include('partials.theme-toggle')

                    <span class="badge bg-white text-dark border d-none d-xl-inline-flex align-items-center gap-1 tabular-nums px-2 py-2" id="topbar-live-clock">
                        <i class="ph ph-clock text-accent"></i>
                        <span>{{ \Carbon\Carbon::now('Asia/Pontianak')->format('H:i:s') }}</span>
                    </span>

                    <div class="sb-btn-divider d-none d-md-block" aria-hidden="true"></div>

                    <a href="{{ route('catalog.index') }}" target="_blank" class="btn btn-light border bg-white btn-sm d-none d-md-inline-flex" title="Buka Katalog Publik">
                        <i class="ph ph-storefront text-accent"></i>
                        <span>Katalog</span>
                    </a>

                    @if(!request()->routeIs('pos.*') && $authUser->canAccessMenu('pos'))
                        <a href="{{ route('pos.session.index') }}" class="btn btn-primary btn-sm d-inline-flex">
                            <i class="ph ph-desktop"></i>
                            <span class="d-none d-sm-inline">Buka POS</span>
                        </a>
                    @endif

                    <div class="sb-btn-divider d-none d-sm-block" aria-hidden="true"></div>

                    <div class="dropdown">
                        <button type="button"
                                class="btn btn-light border bg-white btn-sm dropdown-toggle d-inline-flex align-items-center gap-2"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                aria-label="Menu Akun {{ auth()->user()->name }}">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold"
                                  style="width: 22px; height: 22px; font-size: 0.7rem; background-color: var(--sb-accent);">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="d-none d-md-inline text-start lh-1">
                                <span class="d-block fw-bold text-dark" style="font-size: 0.78rem;">{{ auth()->user()->name }}</span>
                                <span class="d-block text-muted text-uppercase" style="font-size: 0.58rem;">{{ $userRole === 'kasir' ? 'MODE KASIR' : strtoupper(\App\Models\User::roleLabel($userRole)) }}</span>
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li class="px-3 py-2 border-bottom d-md-none">
                                <div class="fw-bold text-dark small">{{ auth()->user()->name }}</div>
                                <div class="text-muted text-uppercase" style="font-size: 0.65rem;">{{ $userRole === 'kasir' ? 'MODE KASIR' : strtoupper(\App\Models\User::roleLabel($userRole)) }}</div>
                            </li>
                            <li>
                                <a href="{{ route('profile.password') }}" class="dropdown-item d-flex align-items-center gap-2">
                                    <i class="ph ph-lock-key text-accent"></i> Ganti Password Saya
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}" class="mb-0">
                                    @csrf
                                    <button type="submit" class="dropdown-item d-flex align-items-center gap-2 text-danger fw-semibold">
                                        <i class="ph ph-sign-out"></i> Keluar Sistem
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <!-- CONTENT -->
            <main class="container-fluid p-3 p-md-4 flex-grow-1">
                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.sb-notifications')

    <!-- Quick Jump Command Palette (Ctrl + K) -->
    <template x-if="cmdOpen">
        <div class="position-fixed top-0 start-0 w-100 h-100 d-print-none"
             style="background: rgba(28, 25, 23, 0.48); z-index: 1085;"
             role="dialog" aria-modal="true" aria-label="Pencarian Cepat Menu">
            <div class="d-flex align-items-start justify-content-center p-3 pt-4 pt-md-5 w-100 h-100" @click.self="cmdOpen = false">
                <div class="bg-white border rounded-4 shadow-lg w-100 overflow-hidden" style="max-width: 520px; max-height: 85dvh; border-color: var(--sb-border) !important;">
                    <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom" style="background: var(--sb-sidebar-bg);">
                        <i class="ph ph-magnifying-glass text-accent fs-5" aria-hidden="true"></i>
                        <input type="text"
                               x-ref="cmdInput"
                               x-model="cmdQuery"
                               @input="cmdActiveIndex = 0"
                               @keydown.down.prevent="cmdMove(1)"
                               @keydown.up.prevent="cmdMove(-1)"
                               @keydown.enter.prevent="cmdGo()"
                               class="form-control border-0 shadow-none bg-transparent px-1"
                               placeholder="Ketik nama menu... (contoh: Kasir, Stok, Gaji, PO)"
                               aria-label="Ketik nama menu">
                        <button type="button" class="btn-close btn-sm" @click="cmdOpen = false" aria-label="Tutup pencarian menu"></button>
                    </div>
                    <div class="p-2" style="max-height: 340px; overflow-y: auto;">
                        <template x-for="(item, idx) in filteredCmdItems" :key="item.href">
                            <a :href="item.href"
                               class="d-flex justify-content-between align-items-center px-3 py-2 rounded-3 text-decoration-none small"
                               :class="idx === cmdActiveIndex ? 'bg-dark text-white' : 'text-dark'"
                               @mouseenter="cmdActiveIndex = idx">
                                <span class="fw-semibold" x-text="item.label"></span>
                                <span class="badge border" :class="idx === cmdActiveIndex ? 'bg-white text-dark' : 'bg-light text-secondary'" style="font-size: 0.66rem;">Buka</span>
                            </a>
                        </template>
                        <div x-show="filteredCmdItems.length === 0" class="text-center text-muted small py-4">
                            Menu tidak ditemukan untuk pencarian tersebut.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <script>
        function appShell(activeGroup) {
            let storedGroups = {};
            try {
                storedGroups = JSON.parse(localStorage.getItem('sb_sidebar_groups')) || {};
            } catch (e) {
                storedGroups = {};
            }
            storedGroups[activeGroup] = true;
            if (activeGroup === 'utama' && Object.keys(storedGroups).length <= 1) {
                storedGroups['kasir_online'] = true;
            }

            return {
                sidebarOpen: false,
                openGroups: storedGroups,
                cmdOpen: false,
                cmdQuery: '',
                cmdActiveIndex: 0,
                cmdItems: [],

                init() {
                    this.$nextTick(() => {
                        this.cmdItems = Array.from(document.querySelectorAll('#appSidebar a.sidebar-link')).map(el => {
                            const clone = el.cloneNode(true);
                            clone.querySelectorAll('[data-pending-orders-badge], i').forEach(n => n.remove());
                            return {
                                label: clone.textContent.replace(/\s+/g, ' ').trim(),
                                href: el.getAttribute('href'),
                            };
                        }).filter(i => i.href);
                    });
                },
                isGroupOpen(key) {
                    return Boolean(this.openGroups[key]);
                },
                toggleGroup(key) {
                    this.openGroups[key] = !this.openGroups[key];
                    try {
                        localStorage.setItem('sb_sidebar_groups', JSON.stringify(this.openGroups));
                    } catch (e) {}
                },
                openCmd() {
                    this.cmdQuery = '';
                    this.cmdActiveIndex = 0;
                    this.cmdOpen = true;
                    this.$nextTick(() => setTimeout(() => this.$refs.cmdInput?.focus(), 20));
                },
                get filteredCmdItems() {
                    const q = this.cmdQuery.trim().toLowerCase();
                    if (!q) return this.cmdItems.slice(0, 12);
                    return this.cmdItems.filter(i => i.label.toLowerCase().includes(q)).slice(0, 12);
                },
                cmdMove(delta) {
                    const len = this.filteredCmdItems.length;
                    if (len === 0) return;
                    this.cmdActiveIndex = (this.cmdActiveIndex + delta + len) % len;
                },
                cmdGo() {
                    const chosen = this.filteredCmdItems[this.cmdActiveIndex];
                    if (chosen && chosen.href) {
                        if (typeof window.sbNavigateWithDraftCheck === 'function') {
                            this.cmdOpen = false;
                            window.sbNavigateWithDraftCheck(chosen.href);
                        } else {
                            window.location.href = chosen.href;
                        }
                    }
                }
            };
        }

        setInterval(function () {
            const el = document.querySelector('#topbar-live-clock span');
            if (!el) return;
            const now = new Date();
            el.textContent = [now.getHours(), now.getMinutes(), now.getSeconds()]
                .map(n => String(n).padStart(2, '0')).join(':');
        }, 1000);

        document.addEventListener('DOMContentLoaded', function () {
            // Pastikan menu aktif pada sidebar selalu terlihat tanpa perlu scroll manual
            const activeLink = document.querySelector('.sidebar-link.active');
            if (activeLink && typeof activeLink.scrollIntoView === 'function') {
                activeLink.scrollIntoView({ block: 'nearest' });
            }

            // Tutup otomatis notifikasi sukses setelah 5 detik
            document.querySelectorAll('.alert-success.alert-dismissible').forEach(function (alertEl) {
                setTimeout(function () {
                    if (window.bootstrap && window.bootstrap.Alert) {
                        window.bootstrap.Alert.getOrCreateInstance(alertEl).close();
                    }
                }, 5000);
            });

            // Mencegah klik ganda pada form POST standar (non-AJAX)
            document.addEventListener('submit', function (e) {
                if (e.defaultPrevented) return;
                const form = e.target;
                if (!form || form.dataset.noLoading !== undefined) return;
                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method !== 'POST') return;
                const submitBtn = form.querySelector('button[type="submit"]:not([disabled])');
                if (submitBtn) {
                    setTimeout(function () {
                        submitBtn.disabled = true;
                        submitBtn.classList.add('opacity-75');
                        if (!submitBtn.dataset.sbLabelLocked && submitBtn.textContent.trim().length > 0 && submitBtn.getAttribute('aria-label') === null) {
                            submitBtn.dataset.sbLabelLocked = '1';
                            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Memproses...';
                        }
                    }, 10);
                }
            });

            @if(in_array($userRole, ['owner', 'admin', 'super_admin', 'kasir', 'gudang']))
            @php
                $initialPaymentWaitingCount = \Illuminate\Support\Facades\Schema::hasColumn('public_orders', 'payment_status')
                    ? (int) \App\Models\PublicOrder::where('payment_status', 'waiting_verification')->where('status', '!=', 'cancelled')->count()
                    : 0;
            @endphp
            (function() {
                let lastPendingCount = {{ (int) ($pendingOnlineOrdersCount ?? 0) }};
                let lastPaymentWaitingCount = {{ $initialPaymentWaitingCount }};
                let lastPaymentTimestamp = null;
                const endpoint = "{{ route('public-orders.pending-count') }}";
                const ordersUrl = "{{ route('public-orders.index') }}";

                function updateBadges(count) {
                    document.querySelectorAll('[data-pending-orders-badge]').forEach(el => {
                        el.textContent = count;
                        if (count > 0) {
                            el.classList.remove('d-none');
                        } else {
                            el.classList.add('d-none');
                        }
                    });
                }

                function showOrderToast(count) {
                    if (typeof window.sbToast === 'function') {
                        window.sbToast(`Ada ${count} pesanan online menunggu konfirmasi kasir.`, 'warning', {
                            title: 'Pesanan Online Baru!',
                            actionUrl: ordersUrl,
                            actionLabel: 'Buka Pesanan Online',
                            chime: true,
                            duration: 9000
                        });
                    }
                }

                function showPaymentToast(orderInfo, waitingCount) {
                    if (typeof window.sbToast === 'function') {
                        const nominal = orderInfo && orderInfo.total_amount
                            ? 'Rp ' + new Intl.NumberFormat('id-ID').format(orderInfo.total_amount)
                            : '';
                        const detail = orderInfo
                            ? `${orderInfo.payment_method} • ${orderInfo.customer_name} (${orderInfo.order_code}) ${nominal}`.trim()
                            : `Ada ${waitingCount} konfirmasi bayar QRIS/Transfer menunggu cek mutasi.`;
                        window.sbToast(detail, 'success', {
                            title: 'Pembayaran Online Masuk!',
                            actionUrl: ordersUrl,
                            actionLabel: 'Verifikasi Bayar',
                            chime: true,
                            duration: 10000
                        });
                    }
                }

                setInterval(function() {
                    if (document.hidden) return;
                    fetch(endpoint, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(r => r.ok ? r.json() : null)
                        .then(data => {
                            if (!data || typeof data.pending_count === 'undefined') return;
                            const count = Number(data.pending_count);
                            const payCount = Number(data.payment_waiting_count || 0);
                            const latestPay = data.latest_payment_order || null;
                            const payTs = latestPay ? latestPay.paid_notified_at : null;

                            updateBadges(count);
                            if (count > lastPendingCount) {
                                showOrderToast(count);
                            }
                            if (payCount > lastPaymentWaitingCount || (payCount > 0 && payTs && lastPaymentTimestamp && payTs !== lastPaymentTimestamp)) {
                                showPaymentToast(latestPay, payCount);
                            }
                            lastPendingCount = count;
                            lastPaymentWaitingCount = payCount;
                            if (payTs) {
                                lastPaymentTimestamp = payTs;
                            }
                        })
                        .catch(() => {});
                }, 12000);
            })();
            @endif
        });
    </script>
    @stack('scripts')
</body>
</html>
