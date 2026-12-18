@php
    $userRole = auth()->user()->role;
    $canSeeSuppliers = in_array($userRole, ['owner', 'admin', 'super_admin', 'gudang']);
@endphp
<nav class="sb-module-tabs" aria-label="Navigasi Cepat Gudang &amp; Produk">
    <a href="{{ route('master.products.index') }}" class="sb-module-tab {{ request()->routeIs('master.products.index', 'master.products.create', 'master.products.edit') ? 'is-active' : '' }}">
        <i class="ph ph-package"></i> <span>Master Produk</span>
    </a>
    <a href="{{ route('master.products.barcode') }}" class="sb-module-tab {{ request()->routeIs('master.products.barcode') ? 'is-active' : '' }}">
        <i class="ph ph-barcode"></i> <span>Cetak Barcode &amp; QR</span>
    </a>
    <a href="{{ route('master.units.index') }}" class="sb-module-tab {{ request()->routeIs('master.units.*') ? 'is-active' : '' }}">
        <i class="ph ph-ruler"></i> <span>Master Satuan</span>
    </a>
    <a href="{{ route('inventory.po.index') }}" class="sb-module-tab {{ request()->routeIs('inventory.po.*') ? 'is-active' : '' }}">
        <i class="ph ph-shopping-cart"></i> <span>Purchase Order</span>
    </a>
    <a href="{{ route('inventory.jit.index') }}" class="sb-module-tab {{ request()->routeIs('inventory.jit.*') ? 'is-active' : '' }}">
        <i class="ph ph-bag"></i> <span>JIT / Titip Beli</span>
    </a>
    <a href="{{ route('inventory.invoices.index') }}" class="sb-module-tab {{ (request()->routeIs('inventory.invoices.*') && request('status') !== 'unpaid') ? 'is-active' : '' }}">
        <i class="ph ph-receipt"></i> <span>Nota Supplier</span>
    </a>
    <a href="{{ route('inventory.invoices.index', ['status' => 'unpaid']) }}" class="sb-module-tab {{ (request()->routeIs('inventory.invoices.*') && request('status') === 'unpaid') ? 'is-active' : '' }}">
        <i class="ph ph-clock-countdown"></i> <span>Hutang Dagang (Tempo)</span>
    </a>
    <a href="{{ route('inventory.returns.index') }}" class="sb-module-tab {{ request()->routeIs('inventory.returns.*') ? 'is-active' : '' }}">
        <i class="ph ph-arrow-u-up-left"></i> <span>Retur Supplier</span>
    </a>
    <a href="{{ route('inventory.stock.index') }}" class="sb-module-tab {{ request()->routeIs('inventory.stock.*') ? 'is-active' : '' }}">
        <i class="ph ph-stack"></i> <span>Kartu Stok &amp; Opname</span>
    </a>
    @if($canSeeSuppliers)
    <a href="{{ route('master.suppliers.index') }}" class="sb-module-tab {{ request()->routeIs('master.suppliers.*') ? 'is-active' : '' }}">
        <i class="ph ph-buildings"></i> <span>Supplier</span>
    </a>
    @endif
</nav>
