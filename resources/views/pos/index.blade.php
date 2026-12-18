@extends('layouts.app')

@section('title', 'Kasir POS')
@if(!empty($isFullscreen))
    @section('body-class', 'pos-fullscreen-mode')
@endif

@push('styles')
<style>
    body.pos-fullscreen-mode .app-sidebar,
    body.pos-fullscreen-mode .app-topbar,
    body.pos-fullscreen-mode .sidebar-backdrop {
        display: none !important;
    }
    body.pos-fullscreen-mode .app-main {
        min-height: 100vh;
        min-height: 100dvh;
        width: 100%;
    }
    body.pos-fullscreen-mode main.container-fluid {
        padding: 0.75rem 1.15rem !important;
        max-width: 100% !important;
    }
    .pos-kiosk-topbar {
        background: linear-gradient(135deg, #1c1917 0%, #292524 100%);
        color: #ffffff;
        border-radius: 12px;
        padding: 0.65rem 1rem;
        margin-bottom: 0.85rem;
        box-shadow: 0 8px 20px rgba(24, 24, 27, 0.12);
    }
    .pos-catalog-scroll {
        flex: 1 1 0;
        min-height: 460px;
        overflow-y: auto;
        overflow-x: hidden;
        padding-right: 3px;
    }
    body.pos-fullscreen-mode .pos-catalog-scroll {
        min-height: calc(100dvh - 220px);
    }
    .pos-cart-scroll {
        max-height: 290px;
        overflow-y: auto;
    }
    @media (max-width: 991.98px) {
        body.pos-fullscreen-mode main.container-fluid {
            padding: 0.5rem 0.65rem !important;
        }
        body.pos-fullscreen-mode .pos-catalog-scroll,
        .pos-catalog-scroll {
            flex: none;
            max-height: 50dvh;
            min-height: 220px;
        }
        .pos-cart-scroll {
            max-height: 240px;
        }
    }
    @media (min-width: 992px) {
        body.pos-fullscreen-mode .pos-cart-scroll {
            max-height: calc(100vh - 495px);
            min-height: 170px;
        }
    }
    .pos-category-strip {
        display: flex;
        gap: 0.45rem;
        overflow-x: auto;
        padding-bottom: 0.35rem;
        scrollbar-width: thin;
    }
    .pos-cat-btn {
        white-space: nowrap;
        padding: 0.36rem 0.8rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 600;
        border: 1px solid var(--sb-border);
        background: var(--sb-surface);
        color: var(--sb-ink-secondary);
        cursor: pointer;
        transition: all 0.14s ease;
    }
    .pos-cat-btn:hover {
        border-color: var(--sb-ink);
        color: var(--sb-ink);
    }
    .pos-cat-btn.active {
        background: var(--sb-accent);
        border-color: var(--sb-accent-border);
        color: #ffffff;
    }
    .pos-product-card {
        transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
        background-color: var(--sb-surface);
        border: 1px solid var(--sb-border) !important;
        cursor: pointer;
        position: relative;
    }
    .pos-product-card:hover:not(.out-of-stock) {
        border-color: var(--sb-accent) !important;
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(24, 24, 27, 0.07) !important;
    }
    .pos-product-card.in-cart {
        border-color: var(--sb-ink) !important;
        background-color: var(--sb-sidebar-bg);
    }
    .pos-product-card.out-of-stock {
        opacity: 0.5;
        cursor: not-allowed;
    }
    .pos-total-bar {
        background-color: var(--sb-total-bar-bg);
        border: 1px solid var(--sb-border-strong);
        color: #ffffff;
        border-radius: 10px;
        padding: 0.85rem 1rem;
    }
    .pos-pay-btn {
        border: 1px solid var(--sb-border-strong);
        background: var(--sb-surface);
        color: var(--sb-ink);
        font-size: 0.74rem;
        font-weight: 600;
        padding: 0.42rem 0.5rem;
        min-height: 40px;
        border-radius: 8px;
        text-align: center;
        line-height: 1.2;
        white-space: normal;
        transition: all 0.14s ease;
    }
    .pos-pay-btn:hover {
        border-color: var(--sb-ink);
        background: var(--sb-surface-muted);
    }
    .pos-pay-btn.active {
        background: var(--sb-accent);
        border-color: var(--sb-accent-border);
        color: #ffffff;
    }
</style>
@endpush

@section('content')
@if(!empty($isFullscreen))
<div class="pos-kiosk-topbar d-flex flex-wrap justify-content-between align-items-center gap-2 d-print-none">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <div class="d-flex align-items-center gap-2">
            <div class="bg-white sb-logo-box rounded-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 54px; height: 34px; padding: 2px 5px;">
                <img src="{{ asset('images/logo.png?v=2') }}" alt="Logo Sentosa" style="max-width: 100%; max-height: 100%; object-fit: contain;">
            </div>
            <div style="line-height: 1.15;">
                <div class="fw-bold text-white" style="font-size: 0.92rem; letter-spacing: -0.01em;">SENTOSA BANGUNAN</div>
                <div class="text-warning fw-semibold text-uppercase" style="font-size: 0.62rem; letter-spacing: 0.08em;">Mode Kasir Fullscreen</div>
            </div>
        </div>

        <div class="d-none d-xl-flex align-items-center gap-2 ps-3 border-start border-white border-opacity-25 small">
            <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-25 px-2 py-1">
                <i class="ph ph-user me-1"></i>{{ auth()->user()->name }}
            </span>
            <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-25 px-2 py-1 tabular-nums" id="pos-kiosk-clock">
                <i class="ph ph-clock me-1 text-warning"></i><span>{{ \Carbon\Carbon::now('Asia/Pontianak')->format('H:i:s') }}</span>
            </span>
            <span class="badge bg-success bg-opacity-25 text-white border border-success border-opacity-50 px-2 py-1 tabular-nums">
                Laci: Rp {{ number_format($expectedCash, 0, ',', '.') }}
            </span>
        </div>
    </div>

    <div class="sb-toolbar-group">
        @include('partials.theme-toggle')

        <div class="sb-btn-divider-light d-none d-md-block" aria-hidden="true"></div>

        @if($storeSetting->thermal_enabled ?? true)
        <button type="button" onclick="posOpenCashDrawer()" class="btn btn-outline-warning btn-sm" title="Buka Laci Uang Kasir (RJ-11)">
            <i class="ph ph-tray-arrow-up"></i> <span class="d-none d-sm-inline">Buka Laci</span>
        </button>
        @endif

        <button type="button" class="btn btn-outline-light btn-sm" data-bs-toggle="modal" data-bs-target="#shiftSalesModal">
            <i class="ph ph-receipt"></i> Struk ({{ $recentSales->count() }})
        </button>

        <div class="dropdown">
            <button type="button" class="btn btn-outline-light btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="ph ph-sliders"></i> <span class="d-none d-xl-inline">Tampilan &amp; Alat</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                @if(($storeSetting->thermal_enabled ?? true) && in_array($storeSetting->thermal_print_mode ?? 'browser_serial', ['browser_serial', 'browser_usb'], true))
                <li>
                    <button type="button" id="pos-pair-printer-btn" onclick="posPairThermalPrinter()" class="dropdown-item d-flex align-items-center gap-2">
                        <i class="ph ph-printer text-accent"></i> <span>Hubungkan Printer Thermal</span>
                    </button>
                </li>
                @endif
                <li>
                    <button type="button" id="btn-browser-fullscreen" onclick="toggleBrowserFullscreen()" class="dropdown-item d-flex align-items-center gap-2">
                        <i class="ph ph-corners-out text-primary"></i> <span>Layar Penuh Browser</span>
                    </button>
                </li>
                <li>
                    <a href="{{ route('pos.index', ['fullscreen' => 0]) }}" class="dropdown-item d-flex align-items-center gap-2">
                        <i class="ph ph-sidebar-simple text-secondary"></i> Tampilkan Sidebar Menu
                    </a>
                </li>
            </ul>
        </div>

        <a href="{{ route('pos.exit-fullscreen') }}" onclick="return exitPosToSystem(event, this.href)" class="btn btn-light text-dark fw-semibold btn-sm">
            <i class="ph ph-arrow-u-up-left"></i> Kembali ke Sistem
        </a>

        <div class="sb-btn-divider-light d-none d-md-block" aria-hidden="true"></div>

        <button type="button" class="btn btn-danger btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#closeSessionModal">
            <i class="ph ph-lock-key"></i> Tutup Kasir
        </button>
    </div>
</div>
@else
<div class="page-header mb-3">
    <div>
        <h2 class="page-title">Kasir Point of Sale</h2>
        <p class="page-subtitle">Kasir aktif: <strong>{{ auth()->user()->name }}</strong> • Scan barcode (<kbd class="bg-white text-dark border px-1 rounded">F2</kbd>) atau klik produk untuk menambahkan.</p>
    </div>
    <div class="sb-toolbar-group">
        @if($storeSetting->thermal_enabled ?? true)
        <button type="button" onclick="posOpenCashDrawer()" class="btn btn-outline-dark btn-sm" title="Buka Laci Uang Kasir (RJ-11)">
            <i class="ph ph-tray-arrow-up"></i> Buka Laci
        </button>
        @if(in_array($storeSetting->thermal_print_mode ?? 'browser_serial', ['browser_serial', 'browser_usb'], true))
        <button type="button" id="pos-pair-printer-btn-std" onclick="posPairThermalPrinter()" class="btn btn-light border btn-sm" title="Hubungkan Printer Thermal USB / Bluetooth">
            <i class="ph ph-printer"></i> <span>Printer</span>
        </button>
        @endif
        @endif
        <button type="button" class="btn btn-light border btn-sm" data-bs-toggle="modal" data-bs-target="#shiftSalesModal">
            <i class="ph ph-receipt"></i> Struk Shift ({{ $recentSales->count() }})
        </button>
        <a href="{{ route('pos.index', ['fullscreen' => 1]) }}" class="btn btn-dark btn-sm">
            <i class="ph ph-arrows-out"></i> Mode Fullscreen
        </a>
        <div class="sb-btn-divider d-none d-sm-block" aria-hidden="true"></div>
        <button type="button" class="btn btn-outline-danger btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#closeSessionModal">
            <i class="ph ph-lock-key"></i> Tutup Kasir
        </button>
    </div>
</div>
@endif

<div x-data="posApp()"
     @keydown.window="handleGlobalScannerKey($event)"
     @keydown.window.f2.prevent="posTab = 'pos'; $refs.posSearch?.focus()"
     @keydown.window.f4.prevent="posTab = 'pos'; focusPaidInput()"
     @keydown.window.f9.prevent="if (posTab === 'pos') processCheckout()"
     @keydown.window.escape="heldBillsModalOpen ? (heldBillsModalOpen = false) : (manualModalOpen = false)">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
        <div class="sb-module-tabs mb-0">
            <button type="button" class="sb-module-tab" :class="posTab === 'pos' ? 'is-active' : ''" @click="posTab = 'pos'">
                <i class="ph ph-desktop" aria-hidden="true"></i> <span>Transaksi Kasir</span>
            </button>
            <button type="button" class="sb-module-tab" :class="posTab === 'cashflow' ? 'is-active' : ''" @click="posTab = 'cashflow'">
                <i class="ph ph-arrows-left-right" aria-hidden="true"></i> <span>Laporan &amp; Kas Kasir</span>
            </button>
            <button type="button" class="sb-module-tab" @click="heldBillsModalOpen = true">
                <i class="ph ph-bookmark-simple" aria-hidden="true"></i>
                <span>Bill Tersimpan (<span class="tabular-nums" x-text="heldBills.length"></span>)</span>
            </button>
        </div>
        <div class="small text-muted d-none d-md-flex align-items-center gap-2">
            <span>Kas Sistem Shift: <strong class="text-dark tabular-nums">Rp {{ number_format($expectedCash, 0, ',', '.') }}</strong></span>
        </div>
    </div>

    <div class="row g-3" x-show="posTab === 'pos'">
    <!-- KIRI: Katalog Produk -->
    <div class="col-lg-7">
        <div class="card h-100 d-flex flex-column">
            <div class="card-body p-3 d-flex flex-column h-100" style="min-height: 0;">
                <div class="d-flex gap-2 mb-2 flex-shrink-0">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="ph ph-magnifying-glass text-muted"></i></span>
                        <input type="text" x-ref="posSearch" class="form-control border-start-0 border-end-0" placeholder="Scan Barcode atau Cari Nama Produk (Enter)..." x-model="search" @input="onSearchInput()" @keydown.enter.prevent="addFirstResult()">
                        <span class="input-group-text bg-light border-start-0"><kbd class="badge bg-white text-muted border">F2</kbd></span>
                    </div>
                    <button type="button" class="btn btn-outline-dark text-nowrap" @click="manualModalOpen = true" title="Tambah Barang Manual Non-SKU">
                        <i class="ph ph-note-pencil"></i> <span class="d-none d-sm-inline">Barang Manual</span>
                    </button>
                </div>

                <!-- Quick Category Filter Pills -->
                <div class="pos-category-strip mb-2 flex-shrink-0">
                    <button type="button" class="pos-cat-btn" :class="selectedCategory === '' ? 'active' : ''" @click="selectCategoryFilter('')">
                        Semua
                    </button>
                    @foreach($categories as $cat)
                        <button type="button" class="pos-cat-btn" :class="String(selectedCategory) === '{{ $cat->id }}' ? 'active' : ''" @click="selectCategoryFilter('{{ $cat->id }}')">
                            {{ $cat->name }}
                        </button>
                    @endforeach
                </div>

                <div x-show="!search.trim() && !selectedCategory" class="flex-shrink-0">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2 px-1 small text-muted">
                        <span class="fw-semibold text-dark"><i class="ph ph-fire text-accent me-1"></i>Top 10 Penjualan Terbanyak</span>
                        <span>Ketik nama / scan barcode untuk cari semua barang</span>
                    </div>
                </div>

                <div class="pos-catalog-scroll" @scroll="handleGridScroll($event)">
                    <div class="row g-2 align-content-start">
                        <template x-for="product in visibleProducts" :key="product.id">
                            <div class="col-6 col-sm-4 col-md-4">
                                <div class="card h-100 pos-product-card"
                                     :class="{ 'out-of-stock': product.current_stock <= 0, 'in-cart': getCartQty(product.id) > 0 }"
                                     @click="addToCart(product)">
                                    <span x-show="getCartQty(product.id) > 0"
                                          class="position-absolute top-0 start-0 m-2 badge bg-dark text-white tabular-nums"
                                          style="z-index: 2;"
                                          x-text="'x' + getCartQty(product.id)"></span>
                                    <div class="card-body p-2 d-flex flex-column text-center">
                                        <template x-if="product.image">
                                            <img :src="'/storage/' + product.image" alt="Produk" class="img-fluid rounded mb-2 w-100" style="height: 76px; object-fit: cover;" loading="lazy" decoding="async">
                                        </template>
                                        <template x-if="!product.image">
                                            <div class="rounded mb-2 d-flex align-items-center justify-content-center w-100" style="height: 76px; background-color: var(--sb-canvas);">
                                                <i class="ph ph-package text-muted fs-2 opacity-50"></i>
                                            </div>
                                        </template>

                                        <div class="flex-grow-1 d-flex flex-column justify-content-between">
                                            <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.8rem; line-height: 1.25;" x-text="product.name"></h6>
                                            <div class="mb-1">
                                                <span class="badge tabular-nums"
                                                      :class="product.current_stock <= 0 ? 'bg-danger bg-opacity-10 text-danger' : 'bg-light text-secondary border'"
                                                      x-text="'Stok: ' + product.current_stock + ' ' + product.unit"></span>
                                            </div>
                                            <div class="fw-bold text-accent tabular-nums" style="font-size: 0.88rem;" x-text="'Rp ' + formatRupiah(product.selling_price)"></div>
                                            <div class="text-muted tabular-nums" style="font-size: 0.68rem;" x-show="Number(product.total_sold || 0) > 0" x-text="'Terjual: ' + product.total_sold"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div x-show="(search.trim() !== '' || selectedCategory !== '') && (filteredProducts.length > displayLimit || (!allCatalogLoaded && hasMoreServerProducts))" class="col-12 text-center py-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" :disabled="loadingProducts" @click="loadMoreProducts()">
                                <span x-show="!loadingProducts">
                                    Muat Lebih Banyak
                                    <span x-show="filteredProducts.length > displayLimit" x-text="'(' + (filteredProducts.length - displayLimit) + ' lagi)'"></span>
                                </span>
                                <span x-show="loadingProducts">Memuat...</span>
                            </button>
                        </div>

                        <div x-show="!loadingProducts && filteredProducts.length === 0" class="col-12 text-center text-muted py-5">
                            <i class="ph ph-magnifying-glass fs-1 opacity-50 mb-2 d-block"></i>
                            Produk tidak ditemukan.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KANAN: Terminal Keranjang & Pembayaran -->
    <div class="col-lg-5">
        <div class="card h-100 d-flex flex-column">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="ph ph-shopping-cart me-2 text-accent"></i>Keranjang Transaksi</span>
                <div class="d-flex align-items-center gap-1">
                    <button type="button" x-show="cart.length > 0" @click="holdCurrentBill()" class="btn btn-sm btn-light border text-primary py-0 px-2" style="font-size: 0.72rem;" title="Simpan sementara antrean belanja ini agar bisa layani pelanggan lain">
                        <i class="ph ph-bookmark-simple" aria-hidden="true"></i> Simpan Bill
                    </button>
                    <button type="button" x-show="cart.length > 0" @click="clearCart()" class="btn btn-sm btn-light border text-danger py-0 px-2" style="font-size: 0.72rem;" title="Kosongkan Keranjang">
                        <i class="ph ph-trash" aria-hidden="true"></i> Kosongkan
                    </button>
                    <span class="badge bg-dark text-white tabular-nums" x-text="totalItems + ' Item'"></span>
                </div>
            </div>
            <div x-show="noticeText" x-transition class="px-3 py-2 small fw-semibold border-bottom"
                 :class="noticeType === 'error' ? 'bg-danger bg-opacity-10 text-danger' : 'bg-success bg-opacity-10 text-success'"
                 x-text="noticeText"></div>

            <div class="card-body p-0 flex-grow-1 pos-cart-scroll">
                <template x-for="(item, index) in cart" :key="item.id">
                    <div class="d-flex flex-wrap align-items-center p-2 p-sm-3 border-bottom gap-2">
                        <div class="flex-grow-1" style="min-width: 140px;">
                            <div class="fw-semibold text-dark small" x-text="item.name"></div>
                            <div class="d-flex align-items-center flex-wrap gap-1 mt-1">
                                <span class="text-muted tabular-nums" style="font-size: 0.76rem;" x-text="'Rp ' + formatRupiah(item.price) + '/' + item.unit_label + ' (Maks: ' + item.stock + ')'"></span>
                                <template x-if="item.has_secondary">
                                    <select class="form-select form-select-sm py-0 px-1 bg-light border-secondary-subtle fw-semibold" style="width: auto; font-size: 0.72rem;" x-model="item.unit_type" @change="switchUnit(index)">
                                        <option value="primary" x-text="item.unit"></option>
                                        <option value="secondary" x-text="item.secondary_unit + ' (Eceran)'"></option>
                                    </select>
                                </template>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-sm btn-light border px-2" @click="updateQty(index, item.qty - 1)" aria-label="Kurangi jumlah">-</button>
                            <input type="number" class="form-control form-control-sm text-center px-1 tabular-nums" style="width: 48px;" x-model.number="item.qty" min="1" @change="updateQty(index, item.qty)" aria-label="Jumlah item">
                            <button type="button" class="btn btn-sm btn-light border px-2" @click="updateQty(index, item.qty + 1)" aria-label="Tambah jumlah">+</button>
                        </div>

                        <div class="text-end fw-bold small tabular-nums" style="min-width: 82px;" x-text="'Rp ' + formatRupiah(item.price * item.qty)"></div>
                        <button type="button" class="btn btn-sm text-danger p-1" @click="removeFromCart(index)" aria-label="Hapus produk dari keranjang"><i class="ph ph-trash" aria-hidden="true"></i></button>
                    </div>
                </template>
                <div x-show="cart.length === 0" class="py-5 text-center text-muted">
                    <i class="ph ph-shopping-cart fs-1 mb-2 opacity-25 d-block"></i>
                    <p class="mb-0 small">Belum ada produk dipilih.</p>
                </div>
            </div>

            <div class="card-footer bg-white border-top p-3">
                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small text-muted fw-semibold">Tujuan Nota</span>
                    </div>
                    <div class="btn-group btn-group-sm w-100" role="group" aria-label="Pilih tujuan nota">
                        <button type="button" class="btn" :class="noteTarget === 'umum' ? 'btn-dark' : 'btn-light border'" @click="setNoteTarget('umum')">Umum</button>
                        <button type="button" class="btn" :class="noteTarget === 'pelanggan' ? 'btn-dark' : 'btn-light border'" @click="setNoteTarget('pelanggan')">Pelanggan</button>
                        <button type="button" class="btn" :class="noteTarget === 'project' ? 'btn-dark' : 'btn-light border'" @click="setNoteTarget('project')">Project Owner</button>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-7 position-relative" @click.outside="customerDropdownOpen = false">
                        <label for="posCustomerSearch" class="form-label small text-muted mb-1">Pelanggan / Nama Tuan-Toko (Nota)</label>
                        <div class="input-group input-group-sm">
                            <input type="text"
                                   id="posCustomerSearch"
                                   x-ref="posCustomerInput"
                                   class="form-control"
                                   x-model="customerQuery"
                                   @focus="customerDropdownOpen = true"
                                   @input="customerDropdownOpen = true; if (!customerQuery.trim()) { selectedCustomer = ''; } else if (selectedCustomer) { const c = customersList.find(x => String(x.id) === String(selectedCustomer)); if (c && c.name !== customerQuery) selectedCustomer = ''; }"
                                   @keydown.escape="customerDropdownOpen = false"
                                   @keydown.enter.prevent="selectFirstMatchingCustomer()"
                                   placeholder="Cari pelanggan atau ketik nama untuk nota...">
                            <button type="button"
                                    x-show="selectedCustomer || customerQuery"
                                    @click="clearSelectedCustomer()"
                                    class="btn btn-light border"
                                    title="Kembali ke Pelanggan Umum"
                                    aria-label="Reset ke Pelanggan Umum">
                                <i class="ph ph-x" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div x-cloak x-show="customerDropdownOpen"
                             class="position-absolute start-0 end-0 mt-1 bg-white border rounded-3 shadow-sm"
                             style="z-index: 30; max-height: 210px; overflow-y: auto; border-color: var(--sb-border) !important;">
                            <button type="button"
                                    class="btn btn-sm w-100 text-start px-2 py-1 border-bottom rounded-0"
                                    :class="selectedCustomer === '' ? 'bg-dark text-white fw-semibold' : 'bg-white text-dark'"
                                    @click="clearSelectedCustomer()">
                                Pelanggan Umum
                            </button>
                            <template x-for="cust in filteredCustomers" :key="cust.id">
                                <button type="button"
                                        class="btn btn-sm w-100 text-start px-2 py-1 border-bottom rounded-0"
                                        :class="String(selectedCustomer) === String(cust.id) ? 'bg-dark text-white' : 'bg-white text-dark'"
                                        @click="selectCustomer(cust)">
                                    <div class="fw-semibold text-truncate" x-text="cust.name + ' (' + (cust.points || 0) + ' poin)'"></div>
                                    <div class="small tabular-nums opacity-75" style="font-size: 0.7rem;"
                                         x-text="(cust.phone ? cust.phone + ' • ' : '') + 'Dep: Rp ' + formatRupiah(cust.deposit_balance || 0) + ' • Bon: Rp ' + formatRupiah(cust.debt_balance || 0)"></div>
                                </button>
                            </template>
                            <div x-show="filteredCustomers.length === 0" class="px-2 py-2 small text-muted text-center">
                                Tidak di Master: nama "<span class="fw-semibold text-dark" x-text="customerQuery"></span>" akan ditulis di Nota.
                            </div>
                        </div>
                        <div class="small text-success fw-semibold mt-1 tabular-nums" x-show="selectedCustomerDeposit > 0">
                            Saldo Deposit: Rp <span x-text="formatRupiah(selectedCustomerDeposit)"></span>
                        </div>
                        <div class="small text-danger fw-semibold mt-1 tabular-nums" x-show="selectedCustomerDebt > 0">
                            Sisa Bon: Rp <span x-text="formatRupiah(selectedCustomerDebt)"></span>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small text-muted mb-1">Penyerahan Barang</label>
                        <select class="form-select form-select-sm" x-model="deliveryStatus">
                            <option value="bawa_semua">Bawa Semua</option>
                            <option value="bawa_sebagian">Bawa Sebagian</option>
                            <option value="titip_semua">Titip Semua</option>
                            <option value="antar_semua">Antar Semua</option>
                        </select>
                    </div>
                </div>

                <!-- Opsi Diskon, Potongan & Project Owner (Dapat Dibuka-Tutup agar Keranjang Lebih Lega) -->
                <div class="mb-2">
                    <button type="button"
                            class="sb-pos-options-toggle"
                            :aria-expanded="showExtraOptions.toString()"
                            @click="showExtraOptions = !showExtraOptions">
                        <span class="d-flex align-items-center flex-wrap gap-1">
                            <i class="ph ph-sliders text-accent"></i>
                            <span>Opsi Diskon &amp; Project Owner</span>
                            <span x-show="selectedProject" class="badge bg-primary text-white">Project</span>
                            <span x-show="selectedEmployee" class="badge bg-info text-dark">Diskon Staf</span>
                            <span x-show="manualDiscount > 0" class="badge bg-warning text-dark">Potongan</span>
                        </span>
                        <i class="ph" :class="showExtraOptions ? 'ph-caret-up' : 'ph-caret-down'"></i>
                    </button>

                    <div x-cloak x-show="showExtraOptions" class="mt-2 p-2 rounded-3 border bg-light">
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small text-muted mb-1">Project Owner</label>
                                <select class="form-select form-select-sm" x-model="selectedProject">
                                    <option value="">Bukan Project</option>
                                    @foreach(($projects ?? collect()) as $prj)
                                        <option value="{{ $prj->id }}">{{ $prj->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small text-muted mb-1">Sub Kegiatan</label>
                                <input type="text" class="form-control form-control-sm" x-model="projectSubActivity" :disabled="!selectedProject" placeholder="UMUM / PONDASI">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small text-muted mb-1">Diskon Karyawan</label>
                                <select class="form-select form-select-sm" x-model="selectedEmployee" @change="calculateTotal()">
                                    <option value="">Tanpa</option>
                                    @foreach($employees as $emp)
                                        <option value="{{ $emp->id }}" data-discount="{{ $emp->employee_discount }}">
                                            {{ $emp->name }} ({{ $emp->employee_discount }}%)
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small text-muted mb-1">Potongan (Rp)</label>
                                <input type="number" class="form-control form-control-sm tabular-nums" min="0" x-model.number="manualDiscount" @input="calculateTotal()" placeholder="0">
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small text-muted mb-1">Catatan Diskon</label>
                                <input type="text" class="form-control form-control-sm" x-model="discountNote" placeholder="Opsional">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- High-Contrast Total Readout -->
                <div class="pos-total-bar mb-3">
                    <div class="d-flex justify-content-between small text-white-50 tabular-nums">
                        <span>Subtotal</span>
                        <span x-text="'Rp ' + formatRupiah(subTotal)"></span>
                    </div>
                    <div x-show="discountAmount > 0" style="display: none;">
                        <div class="d-flex justify-content-between small text-warning fw-semibold tabular-nums">
                            <span>Diskon Karyawan</span>
                            <span x-text="'- Rp ' + formatRupiah(discountAmount)"></span>
                        </div>
                    </div>
                    <div x-show="manualDiscount > 0" style="display: none;">
                        <div class="d-flex justify-content-between small text-warning fw-semibold tabular-nums">
                            <span>Potongan Manual</span>
                            <span x-text="'- Rp ' + formatRupiah(manualDiscount)"></span>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1 pt-2 border-top border-white border-opacity-10">
                        <span class="fw-semibold small text-uppercase" style="letter-spacing: 0.06em;">Total Tagihan</span>
                        <span class="fs-4 fw-bold text-white tabular-nums" x-text="'Rp ' + formatRupiah(grandTotal)"></span>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small text-muted mb-1">Metode Bayar (Klik Cepat)</label>
                    <div class="row g-1" role="radiogroup" aria-label="Metode Pembayaran">
                        <div class="col-6 col-sm-4">
                            <button type="button" class="pos-pay-btn w-100" :class="paymentMethod === 'cash' ? 'active' : ''" :aria-pressed="paymentMethod === 'cash'" @click="paymentMethod = 'cash'">
                                <i class="ph ph-money me-1" aria-hidden="true"></i>Tunai
                            </button>
                        </div>
                        <div class="col-6 col-sm-4">
                            <button type="button" class="pos-pay-btn w-100" :class="paymentMethod === 'qris' ? 'active' : ''" :aria-pressed="paymentMethod === 'qris'" @click="paymentMethod = 'qris'">
                                <i class="ph ph-qr-code me-1" aria-hidden="true"></i>QRIS (Scan Barcode)
                            </button>
                        </div>
                        <div class="col-6 col-sm-4">
                            <button type="button" class="pos-pay-btn w-100" :class="paymentMethod === 'transfer' ? 'active' : ''" :aria-pressed="paymentMethod === 'transfer'" @click="paymentMethod = 'transfer'">
                                <i class="ph ph-bank me-1" aria-hidden="true"></i>Transfer Bank
                            </button>
                        </div>
                        <div class="col-6 col-sm-4">
                            <button type="button" class="pos-pay-btn w-100" :class="paymentMethod === 'deposit' ? 'active' : ''" :aria-pressed="paymentMethod === 'deposit'" @click="paymentMethod = 'deposit'">
                                <i class="ph ph-wallet me-1" aria-hidden="true"></i>Saldo Deposit
                            </button>
                        </div>
                        <div class="col-6 col-sm-4">
                            <button type="button" class="pos-pay-btn w-100" :class="paymentMethod === 'customer_debt' ? 'active' : ''" :aria-pressed="paymentMethod === 'customer_debt'" @click="paymentMethod = 'customer_debt'">
                                <i class="ph ph-notebook me-1" aria-hidden="true"></i>Bon Pelanggan
                            </button>
                        </div>
                        <div class="col-6 col-sm-4">
                            <button type="button" class="pos-pay-btn w-100" :class="paymentMethod === 'employee_debt' ? 'active' : ''" :aria-pressed="paymentMethod === 'employee_debt'" @click="paymentMethod = 'employee_debt'">
                                <i class="ph ph-user-check me-1" aria-hidden="true"></i>Potong Gaji
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mb-2" x-show="!['employee_debt', 'deposit', 'customer_debt'].includes(paymentMethod)">
                    <label class="form-label small text-muted mb-1">Masuk ke Dompet</label>
                    <select class="form-select form-select-sm" x-model="walletId">
                        <option value="">Otomatis</option>
                        @foreach($wallets as $wallet)
                            <option value="{{ $wallet->id }}">{{ $wallet->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="!['employee_debt', 'deposit', 'customer_debt'].includes(paymentMethod)" class="mb-2">
                    <div class="input-group input-group-sm mb-2">
                        <span class="input-group-text">Uang Diterima <kbd class="ms-1 bg-white text-muted border px-1 rounded" style="font-size:0.65rem;">F4</kbd></span>
                        <input type="number" x-ref="posPaidInput" class="form-control fw-bold tabular-nums" x-model.number="paidAmount" @input="paidManually = true" min="0">
                    </div>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <button type="button" class="btn btn-sm btn-light border" @click="paidManually = false; paidAmount = grandTotal">Uang Pas</button>
                        <button type="button" class="btn btn-sm btn-light border" @click="paidManually = true; paidAmount = 50000">50rb</button>
                        <button type="button" class="btn btn-sm btn-light border" @click="paidManually = true; paidAmount = 100000">100rb</button>
                        <button type="button" class="btn btn-sm btn-light border" @click="paidManually = true; paidAmount = 200000">200rb</button>
                    </div>
                    <div class="d-flex justify-content-between small tabular-nums">
                        <span class="text-muted">Kembalian</span>
                        <span class="fw-bold" :class="changeAmount < 0 ? 'text-danger' : 'text-success'" x-text="'Rp ' + formatRupiah(changeAmount)"></span>
                    </div>
                    <div x-show="paymentMethod === 'qris'" style="display: none;">
                        <div class="mt-2 p-2 rounded border bg-light d-flex justify-content-between align-items-center gap-2">
                            <div class="small">
                                <div class="fw-bold text-dark"><i class="ph ph-qr-code text-accent me-1"></i>Scan QRIS Toko</div>
                                <div class="text-muted" style="font-size: 0.72rem;">Pastikan status sukses di HP/EDC kasir sebelum cetak struk.</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-dark text-nowrap" data-bs-toggle="modal" data-bs-target="#qrisPosModal" onclick="document.getElementById('qrisModalNominal').textContent = document.querySelector('[x-text*=&quot;grandTotal&quot;]')?.textContent || '';">
                                <i class="ph ph-qr-code me-1"></i>Lihat QRIS
                            </button>
                        </div>
                    </div>
                    @php
                        $posBankWallets = $wallets->whereIn('type', ['bank', 'ewallet'])->filter(fn ($w) => !empty($w->account_number));
                    @endphp
                    <div x-show="paymentMethod === 'transfer'" class="mt-2 p-2 rounded border bg-light">
                        <div class="fw-bold small text-dark mb-1"><i class="ph ph-bank text-primary me-1"></i>Nomor Rekening Transfer Toko</div>
                        @forelse($posBankWallets as $bw)
                            <button type="button"
                                    class="btn bg-white border rounded px-2 py-1 mb-1 w-100 d-flex justify-content-between align-items-center gap-2 text-start"
                                    :class="String(walletId) === '{{ $bw->id }}' ? 'border-primary bg-primary bg-opacity-10' : ''"
                                    @click="walletId = '{{ $bw->id }}'">
                                <div class="small lh-sm">
                                    <div class="fw-bold text-dark">{{ $bw->name }}</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">a.n. {{ $bw->account_holder ?: ($storeSetting->store_name ?? 'Sentosa Bangunan') }}</div>
                                </div>
                                <span class="fw-bold text-primary font-monospace small">{{ $bw->account_number }}</span>
                            </button>
                        @empty
                            <div class="text-muted" style="font-size: 0.74rem;">
                                Nomor rekening bank belum diisi. Lengkapi di menu <strong>Profil Toko &amp; Rekening</strong>.
                            </div>
                        @endforelse
                    </div>
                </div>

                <button type="button" class="btn btn-primary btn-lg w-100 mt-2"
                        @click="processCheckout()"
                        :disabled="cart.length === 0 || (!['employee_debt', 'deposit', 'customer_debt'].includes(paymentMethod) && paidAmount < grandTotal) || isProcessing">
                    <i class="ph ph-check-circle" x-show="!isProcessing"></i>
                    <span x-text="isProcessing ? 'Memproses...' : 'Proses & Cetak Struk (F9)'"></span>
                </button>
            </div>
        </div>
    </div>
    </div>

    <!-- Tab 2: Laporan & Kas Kasir (Arus Uang Sesi Aktif) -->
    <div x-cloak x-show="posTab === 'cashflow'" class="d-print-none">
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-bold text-accent small">ARUS UANG SESI AKTIF</div>
                    <div class="small text-muted">Seluruh uang masuk, keluar, dan struk pada shift kasir aktif dapat ditelusuri ke sumbernya.</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if(!auth()->user()->isSuperAdmin())
                        <a href="{{ route('finance.cash-ledger.create') }}" class="btn btn-sm btn-outline-primary">
                            <i class="ph ph-plus"></i> Catat Kas Masuk/Keluar
                        </a>
                    @endif
                    <button type="button" class="btn btn-sm btn-dark" @click="posTab = 'pos'">
                        <i class="ph ph-arrow-left"></i> Kembali ke Kasir
                    </button>
                </div>
            </div>
            <div class="card-body p-3">
                <div class="row g-3 mb-3">
                    <div class="col-4">
                        <div class="stat-card" style="background-color: var(--sb-sidebar-bg);">
                            <div class="stat-label">Jumlah Mutasi Shift</div>
                            <div class="stat-value fs-4 tabular-nums">{{ $shiftMutasiCount ?? 0 }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-card" style="background-color: var(--sb-sidebar-bg);">
                            <div class="stat-label">Kas Sistem Sesi</div>
                            <div class="stat-value fs-4 text-accent tabular-nums">Rp {{ number_format($expectedCash, 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-card" style="background-color: var(--sb-sidebar-bg);">
                            <div class="stat-label">Bill Tersimpan</div>
                            <div class="stat-value fs-4 tabular-nums" x-text="heldBills.length"></div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header fw-bold small"><i class="ph ph-arrows-left-right text-accent me-1"></i>Mutasi Kasir Sesi Ini</div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0 align-middle">
                                        <thead>
                                            <tr>
                                                <th>Keterangan</th>
                                                <th>Dompet</th>
                                                <th class="text-end">Nominal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse(($shiftLedgers ?? collect()) as $ledger)
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold small text-dark">{{ $ledger->description ?: ucfirst($ledger->category ?? 'Mutasi') }}</div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $ledger->created_at?->format('H:i') }} • {{ strtoupper($ledger->type === 'in' ? 'Masuk' : 'Keluar') }}</div>
                                                </td>
                                                <td class="small">{{ $ledger->wallet->name ?? '-' }}</td>
                                                <td class="text-end fw-bold tabular-nums {{ $ledger->type === 'in' ? 'text-success' : 'text-danger' }}">
                                                    {{ $ledger->type === 'in' ? '+' : '-' }} Rp {{ number_format($ledger->amount, 0, ',', '.') }}
                                                </td>
                                            </tr>
                                            @empty
                                            <tr><td colspan="3" class="text-center py-4 text-muted small">Belum ada mutasi kas pada sesi ini.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header fw-bold small"><i class="ph ph-receipt text-accent me-1"></i>Struk Penjualan Sesi Ini</div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0 align-middle">
                                        <thead>
                                            <tr>
                                                <th>Invoice &amp; Pembeli</th>
                                                <th class="text-end">Nominal</th>
                                                <th class="text-end">Struk</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($recentSales as $rs)
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold font-monospace small">{{ $rs->invoice_number }}</div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $rs->customer->name ?? 'Pelanggan Umum' }} • {{ $rs->created_at->format('H:i') }}</div>
                                                </td>
                                                <td class="text-end fw-bold tabular-nums">Rp {{ number_format($rs->total_amount, 0, ',', '.') }}</td>
                                                <td class="text-end">
                                                    <a href="{{ route('pos.receipt', $rs->id) }}" class="btn btn-sm btn-light border">Buka Struk</a>
                                                </td>
                                            </tr>
                                            @empty
                                            <tr><td colspan="3" class="text-center py-4 text-muted small">Belum ada struk transaksi pada sesi ini.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Daftar Bill Tersimpan (Hold Bill) -->
    <template x-if="heldBillsModalOpen">
        <div class="position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center p-3"
             style="z-index: 1086; background: rgba(24, 24, 27, 0.5);"
             @click.self="heldBillsModalOpen = false">
            <div class="bg-white rounded-4 border shadow-lg w-100" style="max-width: 540px;">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center" style="background-color: var(--sb-card-header); border-radius: 14px 14px 0 0;">
                    <h6 class="fw-bold mb-0"><i class="ph ph-bookmark-simple text-accent me-1"></i>Daftar Bill Tersimpan (<span x-text="heldBills.length"></span>)</h6>
                    <button type="button" class="btn-close" @click="heldBillsModalOpen = false" aria-label="Tutup"></button>
                </div>
                <div class="p-3" style="max-height: 65dvh; overflow-y: auto;">
                    <template x-if="heldBills.length === 0">
                        <div class="text-center py-4 text-muted small">
                            Belum ada bill yang disimpan sementara. Klik <strong>Simpan Bill</strong> di keranjang jika pembeli masih menambah barang.
                        </div>
                    </template>
                    <div class="d-flex flex-column gap-2">
                        <template x-for="bill in heldBills" :key="bill.id">
                            <div class="p-3 rounded-3 border d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: var(--sb-sidebar-bg);">
                                <div>
                                    <div class="fw-bold text-dark small" x-text="bill.label"></div>
                                    <div class="text-muted tabular-nums" style="font-size: 0.75rem;" x-text="bill.itemCount + ' item • Rp ' + formatRupiah(bill.total) + ' • Disimpan ' + bill.timeLabel"></div>
                                </div>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-primary" @click="resumeHeldBill(bill.id)">Panggil Bill</button>
                                    <button type="button" class="btn btn-sm btn-light border text-danger" @click="deleteHeldBill(bill.id)" aria-label="Hapus bill">
                                        <i class="ph ph-trash" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Modal Tambah Barang Manual POS -->
    <template x-if="manualModalOpen">
        <div class="position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center p-3"
             style="z-index: 1085; background: rgba(24, 24, 27, 0.5);"
             @click.self="manualModalOpen = false"
             @keydown.window.escape="manualModalOpen = false">
            <div class="bg-white rounded-4 border shadow-lg w-100" style="max-width: 480px;">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center" style="background-color: var(--sb-card-header); border-radius: 14px 14px 0 0;">
                    <h6 class="fw-bold mb-0"><i class="ph ph-note-pencil text-accent me-1"></i> Tambah Barang Manual (Non-SKU)</h6>
                    <button type="button" class="btn-close" @click="manualModalOpen = false"></button>
                </div>
                <div class="p-4">
                    @if(($manualPresets ?? collect())->isNotEmpty())
                        <div class="mb-3">
                            <label class="form-label small text-muted mb-1">Pilih Cepat Preset Toko:</label>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach($manualPresets as $mp)
                                    <button type="button"
                                            class="btn btn-sm btn-light border"
                                            @click="manualForm.name = @js($mp->name); manualForm.unit = @js($mp->unit); manualForm.price = {{ (float) $mp->default_price }};">
                                        {{ $mp->name }} (Rp {{ number_format($mp->default_price, 0, ',', '.') }})
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label small">Nama Barang / Jasa Manual</label>
                        <input type="text" class="form-control" x-model="manualForm.name" placeholder="Contoh: Pasir Lepas 1 Angkong / Ongkos Potong">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small">Qty</label>
                            <input type="number" class="form-control tabular-nums" x-model.number="manualForm.qty" min="1">
                        </div>
                        <div class="col-4">
                            <label class="form-label small">Satuan</label>
                            <input type="text" class="form-control" x-model="manualForm.unit" placeholder="Pcs">
                        </div>
                        <div class="col-4">
                            <label class="form-label small">Harga (Rp)</label>
                            <input type="number" class="form-control tabular-nums" x-model.number="manualForm.price" min="0">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light border" @click="manualModalOpen = false">Batal</button>
                        <button type="button" class="btn btn-primary" @click="addManualToCart()">
                            <i class="ph ph-plus"></i> Masukkan ke Keranjang
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

<!-- Modal Tutup Kasir -->
<div class="modal fade" id="closeSessionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tutup Sesi Kasir</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pos.session.close') }}" method="POST"
                  x-data="{
                      actualClosingBalance: {{ (float) $expectedCash }},
                      expectedCash: {{ (float) $expectedCash }},
                      get cashVariance() {
                          return (Number(this.actualClosingBalance) || 0) - this.expectedCash;
                      },
                      fmtCloseIdr(v) {
                          return new Intl.NumberFormat('id-ID').format(Math.abs(v || 0));
                      }
                  }"
                  @sb-denom-change="if ($event.detail.target === 'actualClosingBalance') actualClosingBalance = $event.detail.total">
                @csrf
                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 mb-3 border" style="background-color: var(--sb-surface-muted);">
                        <div class="d-flex justify-content-between mb-1 small tabular-nums">
                            <span class="text-muted">Modal Awal:</span>
                            <span class="fw-semibold">Rp {{ number_format($session->opening_balance, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1 small tabular-nums">
                            <span class="text-muted">Penjualan Tunai:</span>
                            <span class="fw-semibold text-success">+ Rp {{ number_format($cashSales, 0, ',', '.') }}</span>
                        </div>
                        @if(($shiftPettyCashNet ?? 0) != 0)
                        <div class="d-flex justify-content-between mb-1 small tabular-nums">
                            <span class="text-muted">Mutasi Kas Laci Manual:</span>
                            <span class="fw-semibold {{ $shiftPettyCashNet >= 0 ? 'text-success' : 'text-danger' }}">{{ $shiftPettyCashNet >= 0 ? '+' : '-' }} Rp {{ number_format(abs($shiftPettyCashNet), 0, ',', '.') }}</span>
                        </div>
                        @endif
                        <hr class="my-2">
                        <div class="d-flex justify-content-between tabular-nums">
                            <span class="fw-bold">Uang Seharusnya di Laci:</span>
                            <span class="fw-bold text-dark fs-5">Rp {{ number_format($expectedCash, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label mb-0">Uang Fisik Terhitung di Laci (Rp)</label>
                        <span class="badge tabular-nums"
                              :class="cashVariance === 0 ? 'bg-success bg-opacity-10 text-success' : (cashVariance < 0 ? 'bg-danger bg-opacity-10 text-danger' : 'bg-info bg-opacity-10 text-info')"
                              x-text="cashVariance === 0 ? 'Pas / Sesuai' : (cashVariance < 0 ? 'Kurang Rp ' + fmtCloseIdr(cashVariance) : 'Lebih Rp ' + fmtCloseIdr(cashVariance))">
                        </span>
                    </div>
                    <input type="number" name="actual_closing_balance" x-model.number="actualClosingBalance" class="form-control form-control-lg tabular-nums" required min="0">
                    @include('partials.cash-denomination-calculator', ['targetVar' => 'actualClosingBalance', 'uid' => 'close_session_denom'])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Tutup Kasir &amp; Rekonsiliasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Riwayat Struk Shift Ini -->
<div class="modal fade" id="shiftSalesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Riwayat Struk Shift Ini ({{ $recentSales->count() }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>No. Invoice</th>
                                <th>Jam</th>
                                <th>Pelanggan</th>
                                <th class="text-end">Total</th>
                                <th>Status</th>
                                <th class="text-end">Struk</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentSales as $rs)
                            <tr>
                                <td class="fw-semibold font-monospace">{{ $rs->invoice_number }}</td>
                                <td class="small text-muted">{{ $rs->created_at->format('H:i') }}</td>
                                <td class="small">{{ $rs->customer->name ?? 'Umum' }}</td>
                                <td class="text-end fw-bold tabular-nums">Rp {{ number_format($rs->total_amount, 0, ',', '.') }}</td>
                                <td>
                                    @if($rs->status === 'completed')
                                        <span class="badge bg-success bg-opacity-10 text-success">Selesai</span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger">Batal</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('pos.receipt', $rs->id) }}" class="btn btn-sm btn-light border"><i class="ph ph-printer"></i> Buka</a>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada transaksi pada shift ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tampilkan QRIS Toko di POS -->
<div class="modal fade" id="qrisPosModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="ph ph-qr-code text-accent me-1"></i>Pembayaran QRIS Toko</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-3">
                @if(!empty($storeSetting?->qris_image))
                    <img src="{{ asset('storage/' . $storeSetting->qris_image) }}" alt="QRIS Toko" class="img-fluid rounded border mb-2" style="max-height: 260px;">
                    <div class="fw-bold small text-dark">{{ $storeSetting->qris_label ?: $storeSetting->store_name }}</div>
                @else
                    <div class="alert alert-warning small mb-2 text-start">
                        Gambar QRIS belum diunggah. Minta Owner/Kepala Toko unggah gambar QRIS di menu <strong>Profil Toko &amp; Rekening</strong>.
                    </div>
                @endif
                <div class="mt-2 py-2 px-3 rounded bg-dark text-white">
                    <div class="small text-white-50">Nominal Scan</div>
                    <div class="fw-bold fs-5 tabular-nums" id="qrisModalNominal">Rp 0</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function posApp() {
        return {
            topTenProducts: @json($products),
            products: @json($products),
            allCatalogLoaded: {{ ($totalProductsCount ?? count($products)) <= 10 ? 'true' : 'false' }},
            hasMoreServerProducts: false,
            serverOffset: {{ count($products) }},
            loadingProducts: false,
            productSearchTimer: null,
            searchUrl: @json(route('pos.products.search')),
            search: '',
            selectedCategory: '',
            displayLimit: 24,
            cart: [],
            paymentMethod: 'cash',
            walletId: '',
            paidAmount: 0,
            paidManually: false,
            isProcessing: false,
            idempotencyKey: '{{ $idempotencyKey }}',
            customersList: @json($customers),
            selectedEmployee: '',
            selectedCustomer: '',
            customerQuery: '',
            customerDropdownOpen: false,
            showExtraOptions: false,
            selectedProject: '',
            projectSubActivity: 'UMUM',
            deliveryStatus: 'bawa_semua',
            scanBuffer: '',
            scanTimer: null,
            discountAmount: 0,
            manualDiscount: 0,
            discountNote: '',
            noticeText: '',
            noticeType: 'success',
            noticeTimer: null,
            manualModalOpen: false,
            manualForm: { name: '', unit: 'Pcs', price: 0, qty: 1 },
            posTab: 'pos',
            noteTarget: 'umum',
            heldBills: [],
            heldBillsModalOpen: false,

            get selectedCustomerDeposit() {
                if (!this.selectedCustomer) return 0;
                const found = this.customersList.find(c => String(c.id) === String(this.selectedCustomer));
                return found ? Number(found.deposit_balance || 0) : 0;
            },
            get selectedCustomerDebt() {
                if (!this.selectedCustomer) return 0;
                const found = this.customersList.find(c => String(c.id) === String(this.selectedCustomer));
                return found ? Number(found.debt_balance || 0) : 0;
            },

            init() {
                this.loadHeldBills();
                this.restoreDraft();
                this.$nextTick(() => {
                    this.$refs.posSearch?.focus();
                });
                this.$watch('paymentMethod', (val) => {
                    if ((val === 'qris' || val === 'transfer') && this.grandTotal > 0) {
                        this.paidManually = false;
                        this.paidAmount = this.grandTotal;
                    }
                });

                if (typeof window.sbRegisterFormGuard === 'function') {
                    window.sbRegisterFormGuard({
                        key: 'pos',
                        label: 'Kasir (POS)',
                        isDirty: () => this.cart.length > 0 && !this.isProcessing,
                        saveDraft: () => this.saveDraft(),
                        discardDraft: () => this.discardDraft(true),
                    });
                }
            },
            draftStorageKey() {
                return 'sb_draft_pos_{{ auth()->id() }}';
            },
            heldBillsStorageKey() {
                return 'sb_pos_held_bills_{{ auth()->id() }}';
            },
            loadHeldBills() {
                try {
                    const saved = JSON.parse(localStorage.getItem(this.heldBillsStorageKey()) || '[]');
                    this.heldBills = Array.isArray(saved) ? saved : [];
                } catch (e) {
                    this.heldBills = [];
                }
            },
            persistHeldBills() {
                try {
                    localStorage.setItem(this.heldBillsStorageKey(), JSON.stringify(this.heldBills));
                } catch (e) {}
            },
            setNoteTarget(mode) {
                this.noteTarget = mode;
                if (mode === 'umum') {
                    this.selectedCustomer = '';
                    this.customerQuery = '';
                    this.selectedProject = '';
                    this.showExtraOptions = false;
                } else if (mode === 'pelanggan') {
                    this.selectedProject = '';
                    this.$nextTick(() => {
                        this.$refs.posCustomerInput?.focus();
                        this.customerDropdownOpen = true;
                    });
                } else if (mode === 'project') {
                    this.showExtraOptions = true;
                }
            },
            holdCurrentBill() {
                if (this.cart.length === 0) return;
                const cObj = this.selectedCustomer ? this.customersList.find(c => String(c.id) === String(this.selectedCustomer)) : null;
                const label = (cObj && cObj.name) || this.customerQuery.trim() || ('Antrean #' + (this.heldBills.length + 1));
                const now = new Date();
                const timeLabel = [now.getHours(), now.getMinutes()].map(n => String(n).padStart(2, '0')).join(':');
                this.heldBills.unshift({
                    id: 'bill_' + Date.now(),
                    label: label,
                    timeLabel: timeLabel,
                    itemCount: this.totalItems,
                    total: this.grandTotal,
                    state: {
                        cart: JSON.parse(JSON.stringify(this.cart)),
                        paymentMethod: this.paymentMethod,
                        walletId: this.walletId,
                        selectedEmployee: this.selectedEmployee,
                        selectedCustomer: this.selectedCustomer,
                        customerQuery: this.customerQuery,
                        selectedProject: this.selectedProject,
                        projectSubActivity: this.projectSubActivity,
                        deliveryStatus: this.deliveryStatus,
                        manualDiscount: Number(this.manualDiscount) || 0,
                        discountNote: this.discountNote || '',
                        noteTarget: this.noteTarget,
                    }
                });
                this.persistHeldBills();
                this.discardDraft(true);
                this.selectedCustomer = '';
                this.customerQuery = '';
                this.selectedProject = '';
                this.noteTarget = 'umum';
                this.notifyPos('Bill "' + label + '" disimpan sementara.', 'success');
            },
            resumeHeldBill(billId) {
                const idx = this.heldBills.findIndex(b => b.id === billId);
                if (idx === -1) return;
                const target = this.heldBills[idx];
                const s = target.state || {};
                this.cart = Array.isArray(s.cart) ? s.cart : [];
                if (s.paymentMethod) this.paymentMethod = s.paymentMethod;
                if (s.walletId !== undefined) this.walletId = s.walletId;
                this.selectedEmployee = s.selectedEmployee || '';
                this.selectedCustomer = s.selectedCustomer || '';
                this.customerQuery = s.customerQuery || '';
                this.selectedProject = s.selectedProject || '';
                this.projectSubActivity = s.projectSubActivity || 'UMUM';
                if (s.deliveryStatus) this.deliveryStatus = s.deliveryStatus;
                this.manualDiscount = Number(s.manualDiscount) || 0;
                this.discountNote = s.discountNote || '';
                this.noteTarget = s.noteTarget || (this.selectedProject ? 'project' : (this.selectedCustomer || this.customerQuery ? 'pelanggan' : 'umum'));
                this.heldBills.splice(idx, 1);
                this.persistHeldBills();
                this.calculateTotal();
                this.heldBillsModalOpen = false;
                this.posTab = 'pos';
                this.notifyPos('Bill "' + target.label + '" dipanggil kembali.', 'success');
            },
            deleteHeldBill(billId) {
                this.heldBills = this.heldBills.filter(b => b.id !== billId);
                this.persistHeldBills();
            },
            saveDraft() {
                const payload = {
                    saved_at: Date.now(),
                    cart: Array.isArray(this.cart) ? this.cart : [],
                    paymentMethod: this.paymentMethod,
                    walletId: this.walletId,
                    paidAmount: Number(this.paidAmount) || 0,
                    paidManually: Boolean(this.paidManually),
                    selectedEmployee: this.selectedEmployee,
                    selectedCustomer: this.selectedCustomer,
                    customerQuery: this.customerQuery,
                    selectedProject: this.selectedProject,
                    projectSubActivity: this.projectSubActivity,
                    deliveryStatus: this.deliveryStatus,
                    manualDiscount: Number(this.manualDiscount) || 0,
                    discountNote: this.discountNote || '',
                };
                try {
                    localStorage.setItem(this.draftStorageKey(), JSON.stringify(payload));
                } catch (e) {}
            },
            restoreDraft() {
                let raw = null;
                try {
                    raw = localStorage.getItem(this.draftStorageKey());
                } catch (e) {
                    raw = null;
                }
                if (!raw) return;

                let parsed = null;
                try {
                    parsed = JSON.parse(raw);
                } catch (e) {
                    return;
                }
                if (!parsed || !Array.isArray(parsed.cart) || parsed.cart.length === 0) return;

                this.cart = parsed.cart;
                if (parsed.paymentMethod) this.paymentMethod = parsed.paymentMethod;
                if (parsed.walletId !== undefined) this.walletId = parsed.walletId;
                this.selectedEmployee = parsed.selectedEmployee || '';
                this.selectedCustomer = parsed.selectedCustomer || '';
                this.customerQuery = parsed.customerQuery || '';
                this.selectedProject = parsed.selectedProject || '';
                this.projectSubActivity = parsed.projectSubActivity || 'UMUM';
                if (parsed.deliveryStatus) this.deliveryStatus = parsed.deliveryStatus;
                this.manualDiscount = Number(parsed.manualDiscount) || 0;
                this.discountNote = parsed.discountNote || '';
                this.paidManually = Boolean(parsed.paidManually);
                this.calculateTotal();
                if (this.paidManually && parsed.paidAmount !== undefined) {
                    this.paidAmount = Number(parsed.paidAmount) || 0;
                }
                this.notifyPos('Draft keranjang POS sebelumnya dipulihkan (' + this.cart.length + ' item).', 'success');
            },
            discardDraft(clearItems = true) {
                try {
                    localStorage.removeItem(this.draftStorageKey());
                } catch (e) {}
                if (clearItems) {
                    this.cart = [];
                    this.manualDiscount = 0;
                    this.discountNote = '';
                    this.calculateTotal();
                }
            },
            getCartQty(productId) {
                const found = this.cart.find(item => !item.is_manual && item.id === productId);
                return found ? found.qty : 0;
            },
            get filteredCustomers() {
                const q = this.customerQuery.trim().toLowerCase();
                if (!q) return this.customersList.slice(0, 30);
                return this.customersList.filter(c =>
                    (c.name && c.name.toLowerCase().includes(q)) ||
                    (c.phone && String(c.phone).toLowerCase().includes(q))
                ).slice(0, 30);
            },
            selectCustomer(cust) {
                this.selectedCustomer = String(cust.id);
                this.customerQuery = cust.name;
                this.customerDropdownOpen = false;
            },
            clearSelectedCustomer() {
                this.selectedCustomer = '';
                this.customerQuery = '';
                this.customerDropdownOpen = false;
            },
            selectFirstMatchingCustomer() {
                if (this.filteredCustomers.length > 0) {
                    this.selectCustomer(this.filteredCustomers[0]);
                } else {
                    this.customerDropdownOpen = false;
                }
            },
            handleGlobalScannerKey(e) {
                if (e.ctrlKey || e.altKey || e.metaKey) return;
                const activeTag = (document.activeElement?.tagName || '').toUpperCase();
                const inEditable = ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag) || document.activeElement?.isContentEditable;
                if (inEditable) return;

                if (e.key === 'Enter' && this.scanBuffer.length >= 3) {
                    e.preventDefault();
                    this.search = this.scanBuffer;
                    this.scanBuffer = '';
                    clearTimeout(this.scanTimer);
                    this.addFirstResult();
                    this.$refs.posSearch?.focus();
                    return;
                }

                if (e.key.length === 1) {
                    this.scanBuffer += e.key;
                    clearTimeout(this.scanTimer);
                    this.scanTimer = setTimeout(() => {
                        this.scanBuffer = '';
                    }, 280);
                }
            },
            focusPaidInput() {
                if (!['employee_debt', 'deposit', 'customer_debt'].includes(this.paymentMethod)) {
                    this.$nextTick(() => {
                        this.$refs.posPaidInput?.focus();
                        this.$refs.posPaidInput?.select();
                    });
                }
            },
            notifyPos(msg, type = 'success') {
                this.noticeText = msg;
                this.noticeType = type;
                if (this.noticeTimer) clearTimeout(this.noticeTimer);
                this.noticeTimer = setTimeout(() => { this.noticeText = ''; }, 2600);
                if (typeof window.sbToast === 'function' && type === 'error') {
                    window.sbToast(msg, 'error', { title: 'Perhatian Kasir', duration: 3500 });
                }
            },
            clearCart() {
                this.discardDraft(true);
                this.notifyPos('Keranjang dikosongkan.', 'success');
            },

            get filteredProducts() {
                return this.products.filter(p => {
                    const matchCat = !this.selectedCategory || String(p.category_id) === String(this.selectedCategory);
                    const q = this.search.trim().toLowerCase();
                    const matchSearch = !q || p.name.toLowerCase().includes(q) || (p.barcode && p.barcode.toLowerCase().includes(q));
                    return matchCat && matchSearch;
                });
            },
            get visibleProducts() {
                if (!this.search.trim() && !this.selectedCategory) {
                    return this.topTenProducts;
                }
                return this.filteredProducts.slice(0, this.displayLimit);
            },
            onSearchInput() {
                this.displayLimit = 24;
                if (!this.search.trim() && !this.selectedCategory) {
                    this.products = [...this.topTenProducts];
                    this.hasMoreServerProducts = false;
                    return;
                }
                if (!this.allCatalogLoaded) {
                    clearTimeout(this.productSearchTimer);
                    this.productSearchTimer = setTimeout(() => {
                        this.fetchServerProducts(true);
                    }, 180);
                }
            },
            selectCategoryFilter(catId) {
                this.selectedCategory = catId;
                this.displayLimit = 24;
                if (!this.search.trim() && !this.selectedCategory) {
                    this.products = [...this.topTenProducts];
                    this.hasMoreServerProducts = false;
                    return;
                }
                if (!this.allCatalogLoaded) {
                    this.fetchServerProducts(true);
                }
            },
            async fetchServerProducts(reset = false) {
                if (this.loadingProducts) return;
                this.loadingProducts = true;
                try {
                    const params = new URLSearchParams({
                        q: this.search.trim(),
                        category_id: this.selectedCategory || '',
                        offset: String(reset ? 0 : this.serverOffset),
                        limit: '40',
                    });
                    const res = await fetch(`${this.searchUrl}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const incoming = Array.isArray(data.products) ? data.products : [];
                    if (reset) {
                        this.products = incoming;
                        this.serverOffset = incoming.length;
                    } else {
                        const existingIds = new Set(this.products.map(p => p.id));
                        incoming.forEach(p => {
                            if (!existingIds.has(p.id)) this.products.push(p);
                        });
                        this.serverOffset += incoming.length;
                        this.displayLimit += 24;
                    }
                    this.hasMoreServerProducts = Boolean(data.has_more);
                } catch (e) {
                } finally {
                    this.loadingProducts = false;
                }
            },
            loadMoreProducts() {
                if (this.filteredProducts.length > this.displayLimit) {
                    this.displayLimit += 24;
                    return;
                }
                if (!this.allCatalogLoaded && this.hasMoreServerProducts) {
                    this.fetchServerProducts(false);
                }
            },
            handleGridScroll(event) {
                const el = event.target;
                if (el.scrollTop + el.clientHeight >= el.scrollHeight - 80) {
                    if (this.filteredProducts.length > this.displayLimit || (!this.allCatalogLoaded && this.hasMoreServerProducts)) {
                        this.loadMoreProducts();
                    }
                }
            },
            get totalItems() {
                return this.cart.reduce((total, item) => total + Number(item.qty || 0), 0);
            },
            get subTotal() {
                return this.cart.reduce((total, item) => total + (Number(item.price) * Number(item.qty || 0)), 0);
            },
            get grandTotal() {
                return Math.max(0, this.subTotal - this.discountAmount - (Number(this.manualDiscount) || 0));
            },
            get changeAmount() {
                return (Number(this.paidAmount) || 0) - this.grandTotal;
            },
            addToCart(product) {
                if (product.current_stock <= 0) {
                    this.notifyPos('Stok ' + product.name + ' sedang kosong (0).', 'error');
                    return;
                }
                const existing = this.cart.find(item => item.id === product.id);
                if (existing) {
                    if (existing.qty >= existing.stock) {
                        this.notifyPos('Jumlah melebihi stok tersedia (' + existing.stock + ' ' + existing.unit_label + ').', 'error');
                        return;
                    }
                    existing.qty++;
                } else {
                    const hasSecondary = Boolean(product.secondary_unit && Number(product.secondary_price) > 0);
                    this.cart.push({
                        id: product.id,
                        name: product.name,
                        unit: product.unit || 'pcs',
                        primary_price: Number(product.selling_price),
                        primary_stock: Number(product.current_stock),
                        secondary_unit: product.secondary_unit || '',
                        secondary_ratio: Number(product.secondary_ratio || 1),
                        secondary_price: Number(product.secondary_price || 0),
                        has_secondary: hasSecondary,
                        unit_type: 'primary',
                        unit_label: product.unit || 'pcs',
                        price: Number(product.selling_price),
                        stock: Number(product.current_stock),
                        qty: 1
                    });
                }
                this.search = '';
                this.calculateTotal();
                this.notifyPos('+ ' + product.name + ' masuk keranjang.', 'success');
            },
            switchUnit(index) {
                const item = this.cart[index];
                if (item.unit_type === 'secondary' && item.has_secondary) {
                    const ratio = item.secondary_ratio > 1 ? item.secondary_ratio : 1;
                    item.price = item.secondary_price;
                    item.unit_label = item.secondary_unit;
                    item.stock = ratio > 1 ? Math.floor(item.primary_stock * ratio) : item.primary_stock;
                } else {
                    item.unit_type = 'primary';
                    item.price = item.primary_price;
                    item.unit_label = item.unit;
                    item.stock = item.primary_stock;
                }
                if (item.qty > item.stock) {
                    item.qty = Math.max(1, item.stock);
                }
                this.calculateTotal();
            },
            updateQty(index, newQty) {
                const item = this.cart[index];
                let qty = Math.max(1, parseInt(newQty) || 1);
                if (!item.is_manual && qty > item.stock) {
                    this.notifyPos('Stok tersedia hanya ' + item.stock + ' ' + item.unit_label, 'error');
                    qty = item.stock;
                }
                item.qty = qty;
                this.calculateTotal();
            },
            addManualToCart() {
                const name = (this.manualForm.name || '').trim();
                const price = Number(this.manualForm.price) || 0;
                const qty = Math.max(1, parseInt(this.manualForm.qty, 10) || 1);
                const unit = (this.manualForm.unit || 'Pcs').trim() || 'Pcs';
                if (!name) {
                    this.notifyPos('Nama barang manual wajib diisi.', 'error');
                    return;
                }
                this.cart.push({
                    id: 'manual_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6),
                    is_manual: true,
                    name: name,
                    unit: unit,
                    primary_price: price,
                    primary_stock: 999999,
                    secondary_unit: '',
                    secondary_ratio: 1,
                    secondary_price: 0,
                    has_secondary: false,
                    unit_type: 'primary',
                    unit_label: unit,
                    price: price,
                    stock: 999999,
                    qty: qty
                });
                this.manualForm = { name: '', unit: 'Pcs', price: 0, qty: 1 };
                this.manualModalOpen = false;
                this.calculateTotal();
                this.notifyPos('+ ' + name + ' (Manual) masuk keranjang.', 'success');
            },
            async addFirstResult() {
                const rawQ = this.search.trim();
                const q = rawQ.toLowerCase();
                if (!q) return;

                const exactBarcode = this.products.find(p => p.barcode && String(p.barcode).trim().toLowerCase() === q);
                if (exactBarcode) {
                    this.addToCart(exactBarcode);
                    return;
                }

                if (this.filteredProducts.length > 0 && this.allCatalogLoaded) {
                    this.addToCart(this.filteredProducts[0]);
                    return;
                }

                if (!this.allCatalogLoaded) {
                    try {
                        const params = new URLSearchParams({ q: rawQ, limit: '5' });
                        const res = await fetch(`${this.searchUrl}?${params.toString()}`, {
                            headers: { 'Accept': 'application/json' },
                            credentials: 'same-origin',
                        });
                        if (res.ok) {
                            const data = await res.json();
                            const hits = Array.isArray(data.products) ? data.products : [];
                            const hit = hits.find(p => p.barcode && String(p.barcode).trim().toLowerCase() === q) || hits[0];
                            if (hit) {
                                if (!this.products.some(p => p.id === hit.id)) {
                                    this.products.unshift(hit);
                                }
                                this.addToCart(hit);
                                return;
                            }
                        }
                    } catch (e) {}
                }

                if (this.filteredProducts.length > 0) {
                    this.addToCart(this.filteredProducts[0]);
                    return;
                }

                this.notifyPos('Barcode / produk "' + rawQ + '" tidak ditemukan.', 'error');
                this.search = '';
            },
            removeFromCart(index) {
                this.cart.splice(index, 1);
                this.calculateTotal();
            },
            calculateTotal() {
                if (this.selectedEmployee) {
                    const select = document.querySelector('select[x-model="selectedEmployee"]');
                    const selectedOption = select.options[select.selectedIndex];
                    const discountPercent = parseFloat(selectedOption?.getAttribute('data-discount')) || 0;
                    this.discountAmount = this.subTotal * (discountPercent / 100);
                } else {
                    this.discountAmount = 0;
                }
                if (this.cart.length === 0) {
                    this.paidManually = false;
                }
                if (!this.paidManually) {
                    this.paidAmount = this.grandTotal;
                }
            },
            formatRupiah(value) {
                return new Intl.NumberFormat('id-ID').format(value || 0);
            },
            async processCheckout() {
                if (this.cart.length === 0) return;

                if (this.paymentMethod === 'employee_debt' && !this.selectedEmployee) {
                    this.notifyPos('Silakan pilih karyawan terlebih dahulu untuk Potong Gaji.', 'error');
                    return;
                }
                if (this.paymentMethod === 'deposit') {
                    if (!this.selectedCustomer) {
                        this.notifyPos('Silakan pilih pelanggan terlebih dahulu untuk membayar pakai Saldo Deposit.', 'error');
                        return;
                    }
                    if (this.selectedCustomerDeposit < this.grandTotal) {
                        this.notifyPos('Saldo deposit pelanggan tidak mencukupi (tersisa Rp ' + this.formatRupiah(this.selectedCustomerDeposit) + ').', 'error');
                        return;
                    }
                }
                if (this.paymentMethod === 'customer_debt' && !this.selectedCustomer) {
                    this.notifyPos('Silakan pilih pelanggan terlebih dahulu untuk metode Bon / Piutang Pelanggan.', 'error');
                    return;
                }
                if (!['employee_debt', 'deposit', 'customer_debt'].includes(this.paymentMethod) && this.paidAmount < this.grandTotal) {
                    this.notifyPos('Uang pembayaran kurang dari total tagihan!', 'error');
                    return;
                }

                this.isProcessing = true;

                try {
                    const response = await fetch('{{ route("pos.store") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({
                            idempotency_key: this.idempotencyKey,
                            items: this.cart.map(item => item.is_manual ? ({
                                is_manual: true,
                                manual_name: item.name,
                                manual_price: Number(item.price),
                                unit_label: item.unit_label || 'Pcs',
                                qty: item.qty
                            }) : ({
                                product_id: item.id,
                                qty: item.qty,
                                unit_type: item.unit_type || 'primary'
                            })),
                            payment_method: this.paymentMethod,
                            wallet_id: this.walletId || null,
                            paid_amount: ['employee_debt', 'deposit', 'customer_debt'].includes(this.paymentMethod) ? this.grandTotal : this.paidAmount,
                            manual_discount: Number(this.manualDiscount) || 0,
                            discount_note: this.discountNote || null,
                            employee_id: this.selectedEmployee || null,
                            customer_id: this.selectedCustomer || null,
                            customer_name: this.selectedCustomer ? null : (this.customerQuery.trim() || null),
                            project_id: this.selectedProject || null,
                            project_sub_activity: this.selectedProject ? (this.projectSubActivity.trim() || 'UMUM') : null,
                            delivery_status: this.deliveryStatus || 'bawa_semua'
                        })
                    });

                    const data = await response.json();

                    if (response.ok && data.status === 'success') {
                        this.discardDraft(false);
                        if (typeof window.sbClearFormGuardBypass === 'function') {
                            window.sbClearFormGuardBypass();
                        }
                        window.location.href = data.redirect;
                    } else {
                        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                        this.notifyPos(firstError || data.message || 'Gagal memproses transaksi.', 'error');
                        this.isProcessing = false;
                    }
                } catch (error) {
                    this.notifyPos('Terjadi kesalahan koneksi saat memproses transaksi.', 'error');
                    this.isProcessing = false;
                }
            }
        }
    }
    function updateBrowserFullscreenBtn() {
        const btn = document.getElementById('btn-browser-fullscreen');
        if (!btn) return;
        const icon = btn.querySelector('i');
        const label = btn.querySelector('span');
        if (document.fullscreenElement) {
            if (icon) icon.className = 'ph ph-corners-in';
            if (label) label.textContent = 'Keluar Layar Penuh';
        } else {
            if (icon) icon.className = 'ph ph-corners-out';
            if (label) label.textContent = 'Layar Penuh';
        }
    }

    function toggleBrowserFullscreen() {
        if (!document.fullscreenElement) {
            if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen().catch(() => {});
            }
        } else if (document.exitFullscreen) {
            document.exitFullscreen().catch(() => {});
        }
    }

    function exitPosToSystem(event, targetUrl) {
        const proceedExit = () => {
            sessionStorage.removeItem('sb_pos_wants_browser_fs');
            if (document.fullscreenElement && document.exitFullscreen) {
                document.exitFullscreen().finally(() => {
                    if (typeof window.sbClearFormGuardBypass === 'function') {
                        window.sbClearFormGuardBypass();
                    }
                    window.location.href = targetUrl;
                });
                return;
            }
            if (typeof window.sbClearFormGuardBypass === 'function') {
                window.sbClearFormGuardBypass();
            }
            window.location.href = targetUrl;
        };

        if (typeof window.sbPromptUnsavedDraft === 'function') {
            event.preventDefault();
            window.sbPromptUnsavedDraft(proceedExit);
            return false;
        }

        sessionStorage.removeItem('sb_pos_wants_browser_fs');
        if (document.fullscreenElement && document.exitFullscreen) {
            event.preventDefault();
            document.exitFullscreen().finally(() => {
                window.location.href = targetUrl;
            });
            return false;
        }
        return true;
    }

    document.addEventListener('fullscreenchange', updateBrowserFullscreenBtn);

    document.addEventListener('DOMContentLoaded', function () {
        updateBrowserFullscreenBtn();

        if (document.body.classList.contains('pos-fullscreen-mode') && sessionStorage.getItem('sb_pos_wants_browser_fs') === '1') {
            sessionStorage.removeItem('sb_pos_wants_browser_fs');
            if (!document.fullscreenElement && document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen().catch(() => {});
            }
        }

        const kioskClock = document.querySelector('#pos-kiosk-clock span');
        if (kioskClock) {
            setInterval(function () {
                const now = new Date();
                kioskClock.textContent = [now.getHours(), now.getMinutes(), now.getSeconds()]
                    .map(n => String(n).padStart(2, '0')).join(':');
            }, 1000);
        }

        posRefreshPrinterStatus();
    });

    async function posRefreshPrinterStatus() {
        if (!window.SentosaThermal) return;
        const mode = @json($storeSetting->thermal_print_mode ?? 'browser_serial');
        const st = await window.SentosaThermal.getDeviceStatus(mode);
        ['pos-pair-printer-btn', 'pos-pair-printer-btn-std'].forEach(id => {
            const btn = document.getElementById(id);
            if (!btn) return;
            const span = btn.querySelector('span');
            if (span) {
                span.textContent = st.connected ? 'Printer OK' : 'Hubungkan Printer';
            }
            if (st.connected) {
                btn.classList.add('border-success');
            }
        });
    }

    async function posPairThermalPrinter() {
        if (!window.SentosaThermal) return;
        const mode = @json($storeSetting->thermal_print_mode ?? 'browser_serial');
        const baud = @json((int) ($storeSetting->thermal_baud_rate ?? 9600));
        await window.SentosaThermal.connectPrinter(mode, baud);
        posRefreshPrinterStatus();
    }

    async function posOpenCashDrawer() {
        if (!window.SentosaThermal) return;
        await window.SentosaThermal.openCashDrawer(@json(route('pos.open-drawer')));
    }
</script>
@include('partials.thermal-printer-js')
@endpush
