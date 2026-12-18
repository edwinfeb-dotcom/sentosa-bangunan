@extends('layouts.public')

@section('title', 'Katalog Produk')
@section('has-public-cart', '1')

@section('body-attrs')
x-data="publicCart()" @sb-open-cart.window="isCartOpen = true" @keydown.window.escape="detailProduct ? (detailProduct = null) : (isCartOpen = false)"
@endsection

@push('styles')
<style>
    .catalog-hero {
        background: linear-gradient(180deg, var(--sb-hero-top) 0%, var(--sb-canvas) 100%);
        border-bottom: 1px solid var(--sb-border-strong);
        padding: 2.5rem 0;
    }
    @media (max-width: 767.98px) {
        .catalog-hero {
            padding: 1.5rem 0;
        }
        .catalog-img-wrap {
            height: 150px;
        }
        .floating-cart-btn {
            bottom: 16px;
            right: 16px;
            padding: 0.68rem 1.05rem;
            font-size: 0.82rem;
        }
    }
    .sb-catalog-title {
        font-size: 0.94rem;
        line-height: 1.32;
        letter-spacing: -0.01em;
    }
    .sb-catalog-price {
        font-size: 1.04rem;
    }
    @media (max-width: 575.98px) {
        .catalog-card {
            border-radius: 10px;
        }
        .catalog-img-wrap {
            height: 124px;
        }
        .sb-catalog-cat-badge {
            max-width: 55%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 0.55rem !important;
            padding: 0.2rem 0.35rem !important;
            margin: 0.35rem !important;
        }
        .sb-catalog-stock-badge {
            font-size: 0.58rem !important;
            padding: 0.2rem 0.38rem !important;
            margin: 0.35rem !important;
        }
        .sb-catalog-title {
            font-size: 0.8rem;
            line-height: 1.28;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.56em;
        }
        .sb-stock-bar {
            padding: 0.22rem 0.42rem !important;
            font-size: 0.66rem !important;
            margin-bottom: 0.45rem !important;
        }
        .sb-catalog-price {
            font-size: 0.9rem;
        }
        .sb-catalog-actions .btn-sm {
            min-height: 36px;
            padding: 0.28rem 0.5rem;
            font-size: 0.76rem;
        }
    }
    .catalog-hero-aside {
        background-color: var(--sb-surface);
        border: 1px solid var(--sb-border-strong);
        border-radius: 14px;
        box-shadow: 0 4px 14px rgba(28, 25, 23, 0.06);
    }
    .category-strip {
        display: flex;
        gap: 0.5rem;
        overflow-x: auto;
        padding-bottom: 0.25rem;
        scrollbar-width: thin;
    }
    .category-pill {
        white-space: nowrap;
        padding: 0.42rem 0.9rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid var(--sb-border);
        background: var(--sb-surface);
        color: var(--sb-ink-secondary);
        transition: all 0.14s ease;
    }
    .category-pill:hover {
        border-color: var(--sb-ink);
        color: var(--sb-ink);
    }
    .category-pill.active {
        background-color: var(--sb-accent);
        border-color: var(--sb-accent-border);
        color: #ffffff;
    }
    .catalog-card {
        border-radius: 12px;
        border: 1px solid var(--sb-border);
        background: var(--sb-surface);
        transition: border-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
        overflow: hidden;
        height: 100%;
    }
    .catalog-card:hover {
        border-color: var(--sb-border-strong);
        transform: translateY(-2px);
        box-shadow: 0 12px 24px -10px rgba(24, 24, 27, 0.08);
    }
    .catalog-img-wrap {
        height: 175px;
        background: var(--sb-canvas);
        border-bottom: 1px solid var(--sb-border);
        overflow: hidden;
        position: relative;
    }
    .catalog-img-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.35s ease;
    }
    .catalog-card:hover .catalog-img-wrap img {
        transform: scale(1.04);
    }
    .sb-hero-feature-lead {
        background-color: var(--sb-accent-soft);
        border: 1px solid var(--sb-accent-border);
        border-radius: 12px;
        padding: 1rem 1.1rem;
    }
    .sb-hero-feature-row {
        background-color: var(--sb-surface);
        border: 1px solid var(--sb-border);
        border-radius: 10px;
        padding: 0.72rem 0.95rem;
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
    }
    .sb-cat-tile {
        background-color: var(--sb-surface);
        border: 1px solid var(--sb-border);
        border-radius: 12px;
        padding: 0.85rem 0.65rem;
        text-align: center;
        text-decoration: none;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        height: 100%;
        transition: border-color 0.15s ease, transform 0.15s ease, background-color 0.15s ease;
    }
    .sb-cat-tile:hover {
        border-color: var(--sb-accent-border);
        transform: translateY(-2px);
    }
    .sb-cat-tile.is-active {
        border-color: var(--sb-accent-border);
        background-color: var(--sb-accent-soft);
    }
    .sb-cat-tile-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background-color: var(--sb-surface-muted);
        color: var(--sb-accent-text);
        font-size: 1.15rem;
    }
    .sb-stock-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.35rem 0.6rem;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 600;
        border: 1px solid var(--sb-border);
        background-color: var(--sb-sidebar-bg);
    }
    .floating-cart-btn {
        position: fixed;
        bottom: 24px;
        right: 24px;
        background: var(--sb-accent);
        color: #ffffff;
        border: 1px solid var(--sb-accent-border);
        border-radius: 999px;
        padding: 0.78rem 1.3rem;
        font-weight: 700;
        font-size: 0.88rem;
        box-shadow: 0 14px 30px rgba(0, 0, 0, 0.25);
        z-index: 1030;
        display: flex;
        align-items: center;
        gap: 0.65rem;
        cursor: pointer;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }
    .floating-cart-btn:hover {
        background: var(--sb-accent-hover);
        transform: translateY(-2px);
    }
    .sb-floating-wa {
        position: fixed;
        right: 16px;
        bottom: 16px;
        z-index: 1029;
        border-radius: 999px;
        padding: 0.52rem 0.92rem;
        font-size: 0.8rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
    }
    @media (min-width: 992px) {
        .sb-floating-wa {
            right: 24px;
            bottom: 24px;
            padding: 0.64rem 1.08rem;
            font-size: 0.84rem;
        }
        .sb-floating-wa.has-desktop-cart {
            bottom: 84px;
        }
    }
    .cart-drawer {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        width: 100%;
        max-width: 420px;
        background: var(--sb-surface);
        border-left: 1px solid var(--sb-border);
        z-index: 1055;
        display: flex;
        flex-direction: column;
        box-shadow: -12px 0 36px rgba(24, 24, 27, 0.14);
    }
    .cart-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(24, 24, 27, 0.52);
        z-index: 1050;
    }
</style>
@endpush

@section('content')
@php
    $waEnabled = $storeSetting->canShowCatalogWhatsapp();
    $waRawPhone = $storeSetting->resolvedWhatsappRawNumber();
    $waGreeting = $storeSetting->resolvedWhatsappGreeting();
    $waGeneralUrl = $waEnabled ? $storeSetting->catalogWhatsappUrl($waGreeting) : null;
    $waProjectUrl = $waEnabled
        ? $storeSetting->catalogWhatsappUrl($waGreeting . "\n(Kebutuhan konsultasi stok / minta penawaran material proyek)")
        : null;
@endphp

<!-- Architectural Showroom Hero (Adapted Reference Structure + Sentosa High-Contrast Theme) -->
<section class="catalog-hero mb-4">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6">
                <h1 class="fw-bold text-dark mb-2" style="font-size: clamp(1.7rem, 3.2vw, 2.5rem); letter-spacing: -0.03em; line-height: 1.15;">
                    Harga Material Transparan, Stok Asli &amp; Pengiriman Cepat.
                </h1>
                <p class="text-secondary mb-3" style="max-width: 560px; line-height: 1.6;">
                    Cek stok gudang {{ $storeSetting->store_name ?? 'Sentosa Bangunan' }} secara real-time, pesan online tanpa antre, dan nikmati gratis ongkir armada toko untuk belanja minimal <strong>Rp 1.000.000</strong>.
                </p>

                <div class="d-grid gap-2 d-sm-flex flex-sm-wrap mb-2">
                    <a href="#katalog-produk" class="btn btn-primary">
                        <i class="ph ph-package"></i> Jelajahi Katalog ({{ $totalActiveProducts ?? $products->total() }})
                    </a>
                    @if($waGeneralUrl)
                        <a href="{{ $waGeneralUrl }}" target="_blank" rel="noopener" class="btn btn-success">
                            <i class="ph ph-whatsapp-logo"></i> Tanya Admin / Pesan WA
                        </a>
                    @endif
                    <a href="#penawaran-proyek" class="btn btn-outline-dark">
                        <i class="ph ph-buildings text-accent"></i> Penawaran Proyek &amp; B2B
                    </a>
                </div>
                @if($waGeneralUrl)
                    <p class="small text-muted mb-3">
                        <i class="ph ph-chat-circle-dots text-success me-1" aria-hidden="true"></i>Bingung cara pesan di katalog? Klik <strong>Tanya Admin / Pesan WA</strong> untuk dibantu langsung oleh admin atau kasir toko.
                    </p>
                @endif

                <!-- Form Lacak Cepat Terintegrasi -->
                <div class="catalog-hero-aside p-3">
                    <form action="{{ route('catalog.track') }}" method="GET" class="row g-2 align-items-center">
                        <div class="col-sm-auto">
                            <span class="small fw-bold text-dark d-flex align-items-center gap-1">
                                <i class="ph ph-truck text-accent"></i> Lacak Pesanan:
                            </span>
                        </div>
                        <div class="col">
                            <input type="text" name="order_code" class="form-control form-control-sm" placeholder="Masukkan kode PUB-..." required>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-dark btn-sm">Lacak</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="d-flex flex-column gap-2">
                    <div class="sb-hero-feature-lead d-flex align-items-start gap-3">
                        <div class="rounded-2 d-inline-flex align-items-center justify-content-center flex-shrink-0 bg-white border" style="width: 42px; height: 42px;">
                            <i class="ph ph-truck fs-4 text-accent" aria-hidden="true"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark mb-1">Armada Logistik Toko (Pickup, Engkel &amp; Dump Truck)</div>
                            <div class="text-secondary small">Pengiriman langsung ke lokasi proyek atau rumah Anda, gratis ongkir belanja minimal Rp 1.000.000.</div>
                        </div>
                    </div>

                    <div class="sb-hero-feature-row">
                        <i class="ph ph-check-circle fs-5 text-accent flex-shrink-0 mt-1" aria-hidden="true"></i>
                        <div>
                            <div class="fw-bold text-dark small">Stok Gudang Real-Time &amp; Harga Partai</div>
                            <div class="text-muted" style="font-size: 0.78rem;">Stok terhubung langsung dengan kartu stok gudang aktif, siap melayani pembelian eceran maupun partai proyek.</div>
                        </div>
                    </div>

                    <div class="sb-hero-feature-row">
                        <i class="ph ph-storefront fs-5 text-accent flex-shrink-0 mt-1" aria-hidden="true"></i>
                        <div>
                            <div class="fw-bold text-dark small">Bisa Ambil Langsung di Toko</div>
                            <div class="text-muted" style="font-size: 0.78rem;">Pesan dari HP dan langsung ambil barang tanpa tunggu antrean kasir.</div>
                        </div>
                    </div>

                    <div class="sb-hero-feature-row">
                        <i class="ph ph-credit-card fs-5 text-accent flex-shrink-0 mt-1" aria-hidden="true"></i>
                        <div>
                            <div class="fw-bold text-dark small">Pembayaran Fleksibel &amp; Resmi</div>
                            <div class="text-muted" style="font-size: 0.78rem;">Mendukung QRIS, Transfer Bank resmi toko, dan COD/Tunai.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container">
    <!-- Quick Category Icon Grid (Terinspirasi Referensi) -->
    @if($categories->isNotEmpty())
    <section class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="fw-bold text-dark mb-0" style="font-size: 1.05rem;">Kategori Material Bangunan</h2>
            @if(request()->filled('category'))
                <a href="{{ route('catalog.index') }}#katalog-produk" class="small fw-semibold text-accent text-decoration-none">Lihat Semua ({{ $totalActiveProducts ?? $products->total() }})</a>
            @endif
        </div>
        <div class="row g-2 row-cols-2 row-cols-sm-4 row-cols-lg-6">
            @foreach($categories->take(12) as $cat)
                <div class="col">
                    <a href="{{ route('catalog.index', ['category' => $cat->id]) }}#katalog-produk"
                       class="sb-cat-tile {{ request('category') == $cat->id ? 'is-active' : '' }}">
                        <span class="sb-cat-tile-icon">
                            <i class="ph ph-tag" aria-hidden="true"></i>
                        </span>
                        <span class="fw-bold text-dark small lh-sm">{{ $cat->name }}</span>
                        <span class="badge bg-light text-muted border tabular-nums" style="font-size: 0.68rem;">{{ $cat->products_count ?? 0 }} Produk</span>
                    </a>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    <!-- Filter & Search Toolbar -->
    <div id="katalog-produk" class="card mb-4">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('catalog.index') }}#katalog-produk" method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="filterSearchInput" class="form-label small text-muted mb-1">Cari Material / Barcode</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="ph ph-magnifying-glass text-muted" aria-hidden="true"></i></span>
                        <input id="filterSearchInput" type="text" class="form-control border-start-0" name="search" value="{{ request('search') }}" placeholder="Contoh: Semen, Cat, Pipa...">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label for="filterCategorySelect" class="form-label small text-muted mb-1">Kategori</label>
                    <select id="filterCategorySelect" class="form-select" name="category">
                        <option value="">Semua ({{ $totalActiveProducts ?? $products->total() }})</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>{{ $cat->name }} ({{ $cat->products_count ?? 0 }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="filterSortSelect" class="form-label small text-muted mb-1">Urutkan</label>
                    <select id="filterSortSelect" class="form-select" name="sort">
                        <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Harga Termurah</option>
                        <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Harga Termahal</option>
                        <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Nama A-Z</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="filterMaxPriceInput" class="form-label small text-muted mb-1">Harga Maks (Rp)</label>
                    <input id="filterMaxPriceInput" type="number" class="form-control" name="max_price" value="{{ request('max_price') }}" placeholder="Tanpa batas" min="0">
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">Terapkan</button>
                    @if(request()->hasAny(['search', 'category', 'min_price', 'max_price', 'sort', 'in_stock']))
                        <a href="{{ route('catalog.index') }}#katalog-produk" class="btn btn-light border" title="Reset Filter" aria-label="Reset Filter">
                            <i class="ph ph-arrow-counter-clockwise" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
                <div class="col-12 pt-1">
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input"
                               type="checkbox"
                               id="filterInStock"
                               name="in_stock"
                               value="1"
                               onchange="this.form.submit()"
                               {{ request()->boolean('in_stock') ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="filterInStock">
                            Hanya tampilkan material yang stoknya tersedia
                        </label>
                    </div>
                </div>
            </form>

            <!-- Category Pill Strip dengan Jumlah Item -->
            @if($categories->isNotEmpty())
                <div class="category-strip mt-3 pt-3 border-top">
                    <a href="{{ route('catalog.index', request()->except(['category', 'page'])) }}#katalog-produk"
                       class="category-pill {{ !request('category') ? 'active' : '' }}">
                        Semua ({{ $totalActiveProducts ?? $products->total() }})
                    </a>
                    @foreach($categories as $cat)
                        <a href="{{ route('catalog.index', array_merge(request()->except('page'), ['category' => $cat->id])) }}#katalog-produk"
                           class="category-pill {{ request('category') == $cat->id ? 'active' : '' }}">
                            {{ $cat->name }} ({{ $cat->products_count ?? 0 }})
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Product Grid (Shopee-style 2 kolom di Android/mobile, 3-4 kolom di tablet/desktop) -->
    <div class="row g-2 g-sm-3 row-cols-2 row-cols-md-3 row-cols-lg-4">
        @forelse($products as $product)
            @php
                $productPayload = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category->name ?? 'Umum',
                    'description' => $product->description ?? 'Material bangunan berkualitas tinggi.',
                    'image' => $product->image ? asset('storage/' . $product->image) : null,
                    'price' => (float) $product->selling_price,
                    'unit' => $product->unit,
                    'secondary_unit' => $product->secondary_unit,
                    'secondary_price' => (float) ($product->secondary_price ?? 0),
                    'stock' => (int) $product->current_stock,
                    'rack_location' => $product->rack_location,
                ];
            @endphp
            <div class="col">
                <div class="catalog-card d-flex flex-column">
                    <button type="button"
                            class="btn p-0 border-0 rounded-0 text-start w-100 bg-transparent d-block"
                            @click="openDetail(@js($productPayload))"
                            aria-label="Lihat detail {{ $product->name }}">
                        <div class="catalog-img-wrap">
                            @if($product->image)
                                <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" width="400" height="300" loading="lazy">
                            @else
                                <div class="d-flex align-items-center justify-content-center h-100">
                                    <i class="ph ph-package fs-1 text-muted opacity-25"></i>
                                </div>
                            @endif
                            <span class="position-absolute top-0 start-0 m-2 badge bg-white text-dark border text-uppercase sb-catalog-cat-badge" style="font-size: 0.62rem;">
                                {{ $product->category->name ?? 'Umum' }}
                            </span>
                            <span class="position-absolute top-0 end-0 m-2 badge {{ $product->current_stock > 0 ? 'bg-success text-white' : 'bg-danger text-white' }} tabular-nums sb-catalog-stock-badge">
                                {{ $product->current_stock > 0 ? 'Stok: ' . $product->current_stock . ' ' . $product->unit : 'Habis' }}
                            </span>
                        </div>
                    </button>

                    <div class="p-2 p-sm-3 d-flex flex-column flex-grow-1">
                        <div class="text-accent fw-bold text-uppercase mb-1 text-truncate" style="font-size: 0.62rem; letter-spacing: 0.05em;">
                            SENTOSA BANGUNAN @if($product->rack_location) &bull; RAK: {{ $product->rack_location }} @endif
                        </div>
                        <button type="button"
                                class="btn p-0 border-0 text-start bg-transparent fw-bold text-dark mb-2 sb-catalog-title"
                                @click="openDetail(@js($productPayload))">
                            {{ $product->name }}
                        </button>

                        <div class="sb-stock-bar mb-2 mb-sm-3">
                            <span class="text-muted">Stok</span>
                            <span class="tabular-nums {{ $product->current_stock > 0 ? 'text-success' : 'text-danger' }}">
                                {{ $product->current_stock > 0 ? $product->current_stock . ' ' . $product->unit : 'Kosong' }}
                            </span>
                        </div>

                        <div class="mt-auto pt-2 border-top d-flex flex-column flex-sm-row justify-content-sm-between align-items-stretch align-items-sm-center gap-2">
                            <div class="d-flex d-sm-block justify-content-between align-items-baseline min-w-0">
                                <div class="fw-bold text-dark tabular-nums lh-1 sb-catalog-price">
                                    Rp {{ number_format($product->selling_price, 0, ',', '.') }}
                                </div>
                                <div class="text-muted mt-sm-1" style="font-size: 0.7rem;">
                                    / {{ $product->unit }}
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0 sb-catalog-actions">
                                <button type="button"
                                        class="btn btn-light border btn-sm px-2"
                                        title="Detail Produk"
                                        aria-label="Detail {{ $product->name }}"
                                        @click="openDetail(@js($productPayload))">
                                    <i class="ph ph-eye"></i>
                                </button>
                                @if($waEnabled)
                                    @php
                                        $itemWaUrl = $storeSetting->catalogWhatsappUrl(
                                            $waGreeting . "\n- " . $product->name . ' (Rp ' . number_format($product->selling_price, 0, ',', '.') . ' / ' . $product->unit . ')'
                                        );
                                    @endphp
                                    <a href="{{ $itemWaUrl }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-outline-success btn-sm px-2"
                                       title="Hubungi / Pesan via WhatsApp"
                                       aria-label="Pesan {{ $product->name }} via WhatsApp">
                                        <i class="ph ph-whatsapp-logo" aria-hidden="true"></i>
                                    </a>
                                @endif
                                <button type="button"
                                        class="btn {{ $product->current_stock > 0 ? 'btn-dark' : 'btn-light text-muted border' }} btn-sm fw-bold flex-grow-1 flex-sm-grow-0"
                                        :disabled="{{ $product->current_stock <= 0 ? 'true' : 'false' }}"
                                        @click="addToCart({ id: {{ $product->id }}, name: @js($product->name), price: {{ (float) $product->selling_price }}, unit: @js($product->unit), stock: {{ $product->current_stock }} })">
                                    <i class="ph ph-plus"></i> {{ $product->current_stock > 0 ? 'Order' : 'Habis' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 w-100">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="ph ph-package fs-1 text-muted opacity-50 d-block mb-2"></i>
                        <h5 class="fw-bold text-dark">Produk tidak ditemukan</h5>
                        <p class="text-muted small mb-3">Coba ubah kata kunci pencarian atau reset filter kategori.</p>
                        <a href="{{ route('catalog.index') }}" class="btn btn-primary btn-sm">Lihat Semua Produk</a>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-4 pb-5 pb-md-2">
        {{ $products->links() }}
    </div>

    <!-- Panduan Pesan & Penawaran Proyek (B2B / WhatsApp) -->
    <section id="panduan-pesan" class="mt-5 pb-4">
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="ph ph-list-numbers text-accent me-2"></i>Cara Pemesanan Online di {{ $storeSetting->store_name ?? 'Sentosa Bangunan' }}</span>
                <span class="badge bg-success bg-opacity-10 text-success">Gratis Ongkir Min. Rp 1 Jt</span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-6 col-lg-3">
                        <div class="p-3 rounded-3 border h-100" style="background-color: var(--sb-sidebar-bg);">
                            <div class="badge bg-dark text-white mb-2">1</div>
                            <div class="fw-bold text-dark small mb-1">Pilih Material</div>
                            <div class="text-muted" style="font-size: 0.78rem;">Cek stok real-time, klik detail spesifikasi, lalu masukkan ke keranjang.</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="p-3 rounded-3 border h-100" style="background-color: var(--sb-sidebar-bg);">
                            <div class="badge bg-dark text-white mb-2">2</div>
                            <div class="fw-bold text-dark small mb-1">Checkout Praktis</div>
                            <div class="text-muted" style="font-size: 0.78rem;">Pilih Antar Armada Toko atau Ambil di Toko sesuai kebutuhan lokasi proyek.</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="p-3 rounded-3 border h-100" style="background-color: var(--sb-sidebar-bg);">
                            <div class="badge bg-dark text-white mb-2">3</div>
                            <div class="fw-bold text-dark small mb-1">Bayar Fleksibel</div>
                            <div class="text-muted" style="font-size: 0.78rem;">Mendukung Cash/COD, Transfer Bank resmi toko, maupun scan QRIS.</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="p-3 rounded-3 border h-100" style="background-color: var(--sb-sidebar-bg);">
                            <div class="badge bg-dark text-white mb-2">4</div>
                            <div class="fw-bold text-dark small mb-1">Lacak Status</div>
                            <div class="text-muted" style="font-size: 0.78rem;">Pantau proses pengemasan dan pengiriman langsung pakai kode pesanan.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="penawaran-proyek" class="card" style="background-color: var(--sb-accent-soft); border-color: var(--sb-accent-border);">
            <div class="card-body p-4 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div>
                    <h5 class="fw-bold text-dark mb-1">Butuh Penawaran Proyek, Tukang, atau Partai Besar?</h5>
                    <p class="text-muted small mb-0">
                        Konsultasikan daftar kebutuhan material Anda untuk mendapatkan pengecekan stok gudang dan jadwal armada pengiriman toko.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                    @if($waProjectUrl)
                        <a href="{{ $waProjectUrl }}"
                           target="_blank"
                           rel="noopener"
                           class="btn btn-success">
                            <i class="ph ph-whatsapp-logo"></i> Chat / Pesan via WhatsApp
                        </a>
                    @endif
                    <a href="{{ route('catalog.track') }}" class="btn btn-light border">
                        <i class="ph ph-truck"></i> Lacak Pesanan
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Quick WhatsApp Floating Button (Mobile & Desktop, stacked safely above Floating Cart on Desktop) -->
@if($waGeneralUrl)
<a href="{{ $waGeneralUrl }}"
   target="_blank"
   rel="noopener"
   class="btn btn-success sb-floating-wa"
   :class="{ 'has-desktop-cart': cart.length > 0 }"
   title="Tanya Admin / Kasir atau Pesan via WhatsApp"
   aria-label="Tanya Admin atau Pesan via WhatsApp">
    <i class="ph ph-whatsapp-logo fs-5" aria-hidden="true"></i>
    <span>Tanya Admin / WA</span>
</a>
@endif

<!-- Floating Cart Button (Desktop, karena mobile sudah memiliki tombol keranjang sticky di header atas) -->
<button type="button" class="floating-cart-btn d-none d-lg-flex" x-cloak x-show="cart.length > 0" @click="isCartOpen = true" x-transition>
    <i class="ph ph-shopping-cart fs-5"></i>
    <span x-text="totalItems + ' Item'"></span>
    <span class="badge bg-white text-dark tabular-nums">Rp <span x-text="formatRupiah(grandTotal)"></span></span>
</button>

<!-- Cart Backdrop -->
<div class="cart-backdrop" x-cloak x-show="isCartOpen" @click="isCartOpen = false" x-transition.opacity></div>

<!-- Cart Drawer -->
<aside class="cart-drawer" x-cloak x-show="isCartOpen" x-transition role="dialog" aria-label="Keranjang Belanja">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center" style="background-color: var(--sb-surface-muted);">
        <h5 class="fw-bold mb-0 text-dark" style="font-size: 1rem;"><i class="ph ph-shopping-cart me-2 text-accent" aria-hidden="true"></i>Keranjang Belanja</h5>
        <button type="button" class="btn-close" @click="isCartOpen = false" aria-label="Tutup keranjang belanja"></button>
    </div>

    <div x-show="cartNotice" x-transition class="px-3 py-2 small fw-semibold bg-warning bg-opacity-25 text-dark border-bottom" x-text="cartNotice"></div>

    <!-- Free Shipping Progress -->
    <div class="px-3 py-2 border-bottom bg-light" x-show="cart.length > 0">
        <div class="d-flex justify-content-between small mb-1">
            <span class="text-secondary fw-medium" x-text="grandTotal >= 1000000 ? 'Gratis ongkir armada terpenuhi!' : 'Tambah Rp ' + formatRupiah(1000000 - grandTotal) + ' untuk gratis ongkir'"></span>
            <span class="fw-bold tabular-nums" x-text="Math.min(100, Math.round((grandTotal / 1000000) * 100)) + '%'"></span>
        </div>
        <div class="progress" style="height: 5px;">
            <div class="progress-bar" :class="grandTotal >= 1000000 ? 'bg-success' : 'bg-primary'" :style="'width:' + Math.min(100, (grandTotal / 1000000) * 100) + '%'"></div>
        </div>
    </div>

    <div class="p-3 flex-grow-1" style="overflow-y: auto;">
        <template x-for="(item, index) in cart" :key="item.id">
            <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                <div class="flex-grow-1">
                    <div class="fw-bold text-dark small" x-text="item.name"></div>
                    <div class="text-accent fw-semibold small tabular-nums" x-text="'Rp ' + formatRupiah(item.price) + ' / ' + (item.unit || 'Pcs')"></div>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <button type="button" class="btn btn-sm btn-light border px-2" @click="updateQty(index, item.qty - 1)" aria-label="Kurangi jumlah">-</button>
                    <input type="number" class="form-control form-control-sm text-center px-1 tabular-nums" style="width: 48px;" x-model.number="item.qty" min="1" @change="updateQty(index, item.qty)" aria-label="Jumlah barang">
                    <button type="button" class="btn btn-sm btn-light border px-2" @click="updateQty(index, item.qty + 1)" aria-label="Tambah jumlah">+</button>
                </div>
                <div class="fw-bold text-end small tabular-nums" style="min-width: 85px;" x-text="'Rp ' + formatRupiah(item.price * item.qty)"></div>
                <button type="button" class="btn btn-sm text-danger p-1" @click="removeFromCart(index)" aria-label="Hapus item dari keranjang"><i class="ph ph-trash" aria-hidden="true"></i></button>
            </div>
        </template>

        <div x-show="cart.length === 0" class="text-center py-5 text-muted">
            <i class="ph ph-shopping-cart fs-1 opacity-25 d-block mb-2"></i>
            <div class="fw-bold text-dark">Keranjang masih kosong</div>
            <div class="small">Pilih material bangunan terlebih dahulu.</div>
        </div>
    </div>

    <div class="p-3 border-top" style="background-color: var(--sb-surface-muted);" x-show="cart.length > 0">
        <div class="d-flex justify-content-between mb-3">
            <span class="text-secondary fw-semibold">Subtotal</span>
            <span class="fw-bold fs-5 text-dark tabular-nums" x-text="'Rp ' + formatRupiah(grandTotal)"></span>
        </div>
        <button type="button" class="btn btn-primary btn-lg w-100" @click="goToCheckout()">
            Lanjut ke Checkout <i class="ph ph-arrow-right"></i>
        </button>
        @if($waEnabled)
            <a :href="whatsappCartUrl()"
               target="_blank"
               rel="noopener"
               class="btn btn-success w-100 mt-2 fw-semibold">
                <i class="ph ph-whatsapp-logo me-1" aria-hidden="true"></i> Pesan Langsung via WhatsApp
            </a>
        @endif
    </div>
</aside>

<!-- Product Quick View Modal -->
<template x-if="detailProduct">
    <div class="position-fixed top-0 start-0 w-100 h-100"
         style="background: rgba(28, 25, 23, 0.52); z-index: 1060;"
         role="dialog" aria-modal="true" aria-label="Detail Produk">
        <div class="d-flex align-items-center justify-content-center p-2 p-sm-3 w-100 h-100" @click.self="detailProduct = null">
        <div class="bg-white border rounded-4 shadow-lg w-100 overflow-y-auto" style="max-width: 680px; max-height: 90dvh; border-color: var(--sb-border) !important;">
            <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom" style="background: var(--sb-surface-muted);">
                <div class="text-uppercase fw-bold small text-accent" style="letter-spacing: 0.08em;" x-text="detailProduct?.category || 'Produk'"></div>
                <button type="button" class="btn-close" @click="detailProduct = null" aria-label="Tutup detail produk"></button>
            </div>
            <div class="p-3 p-sm-4">
                <div class="row g-3 g-md-4 align-items-start">
                    <div class="col-md-5">
                        <div class="rounded-3 border overflow-hidden d-flex align-items-center justify-content-center" style="aspect-ratio: 4 / 3; background: var(--sb-canvas); border-color: var(--sb-border) !important;">
                            <template x-if="detailProduct?.image">
                                <img :src="detailProduct.image" :alt="detailProduct.name" width="400" height="300" class="w-100 h-100" style="object-fit: cover;">
                            </template>
                            <template x-if="!detailProduct?.image">
                                <i class="ph ph-package fs-1 text-muted opacity-50"></i>
                            </template>
                        </div>
                    </div>
                    <div class="col-md-7 d-flex flex-column gap-2">
                        <h4 class="fw-bold text-dark mb-0" x-text="detailProduct?.name"></h4>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge border tabular-nums"
                                  :class="(detailProduct?.stock || 0) > 0 ? 'bg-success bg-opacity-10 text-success border-success-subtle' : 'bg-danger bg-opacity-10 text-danger border-danger-subtle'"
                                  x-text="(detailProduct?.stock || 0) > 0 ? ('Stok Tersedia: ' + detailProduct.stock + ' ' + detailProduct.unit) : 'Stok Habis'"></span>
                            <template x-if="detailProduct?.rack_location">
                                <span class="badge bg-light text-secondary border" x-text="'Rak: ' + detailProduct.rack_location"></span>
                            </template>
                        </div>
                        <div class="fs-4 fw-bold text-accent tabular-nums mt-1">
                            Rp <span x-text="formatRupiah(detailProduct?.price || 0)"></span>
                            <span class="text-muted fw-normal fs-6" x-text="'/ ' + (detailProduct?.unit || '')"></span>
                        </div>
                        <template x-if="detailProduct?.secondary_unit && (detailProduct?.secondary_price || 0) > 0">
                            <div class="small text-secondary tabular-nums">
                                Harga eceran: <strong x-text="'Rp ' + formatRupiah(detailProduct.secondary_price) + ' / ' + detailProduct.secondary_unit"></strong>
                            </div>
                        </template>
                        <p class="small text-secondary mb-2 mt-1" style="line-height: 1.6;" x-text="detailProduct?.description"></p>

                        <template x-if="(detailProduct?.stock || 0) > 0">
                            <div class="d-flex flex-column gap-2 pt-2 border-top mt-1">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <div class="input-group input-group-sm" style="width: 126px;">
                                        <button type="button" class="btn btn-light border" @click="detailQty = Math.max(1, detailQty - 1)" aria-label="Kurangi jumlah beli">-</button>
                                        <input type="number" class="form-control text-center tabular-nums" x-model.number="detailQty" min="1" :max="detailProduct?.stock || 1" aria-label="Jumlah beli">
                                        <button type="button" class="btn btn-light border" @click="detailQty = Math.min(detailProduct?.stock || 1, detailQty + 1)" aria-label="Tambah jumlah beli">+</button>
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm flex-grow-1 py-2" @click="addFromDetail()">
                                        <i class="ph ph-shopping-cart-simple me-1" aria-hidden="true"></i>Tambah ke Keranjang
                                    </button>
                                </div>
                                @if($waEnabled)
                                    <a :href="whatsappProductUrl(detailProduct, detailQty)"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-success btn-sm w-100 py-2 fw-semibold">
                                        <i class="ph ph-whatsapp-logo me-1" aria-hidden="true"></i>Pesan Barang Ini via WhatsApp
                                    </a>
                                @endif
                            </div>
                        </template>
                        @if($waEnabled)
                            <template x-if="(detailProduct?.stock || 0) <= 0">
                                <div class="pt-2 border-top mt-1">
                                    <a :href="whatsappProductUrl(detailProduct, 1)"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-outline-success btn-sm w-100 py-2 fw-semibold">
                                        <i class="ph ph-whatsapp-logo me-1" aria-hidden="true"></i>Tanya Ketersediaan Stok via WhatsApp
                                    </a>
                                </div>
                            </template>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
</template>
@endsection

@push('scripts')
<script>
    function publicCart() {
        const isLoggedIn = {{ auth()->check() ? 'true' : 'false' }};
        const serverCart = @json($dbCart);
        let localCart = [];
        try {
            localCart = JSON.parse(localStorage.getItem('public_cart')) || [];
        } catch (e) {
            localCart = [];
        }

        let initialCart = localCart;
        if (isLoggedIn) {
            if (serverCart.length > 0 && localCart.length === 0) {
                initialCart = serverCart;
            } else if (serverCart.length > 0 && localCart.length > 0) {
                const map = new Map();
                serverCart.forEach(i => map.set(i.id, { ...i }));
                localCart.forEach(i => {
                    if (!map.has(i.id)) map.set(i.id, { ...i });
                });
                initialCart = Array.from(map.values());
            }
        }

        return {
            cart: initialCart,
            isCartOpen: false,
            detailProduct: null,
            detailQty: 1,
            cartNotice: '',
            cartNoticeTimer: null,
            waRawPhone: @json($waRawPhone),
            waGreeting: @json($waGreeting),

            init() {
                this.saveCart();
            },
            openDetail(product) {
                this.detailProduct = product;
                this.detailQty = 1;
            },
            addFromDetail() {
                if (!this.detailProduct) return;
                const qty = Math.max(1, parseInt(this.detailQty, 10) || 1);
                this.addToCart(this.detailProduct, qty);
                this.detailProduct = null;
            },
            notifyCart(msg) {
                this.cartNotice = msg;
                if (this.cartNoticeTimer) clearTimeout(this.cartNoticeTimer);
                this.cartNoticeTimer = setTimeout(() => { this.cartNotice = ''; }, 3000);
            },
            get totalItems() {
                return this.cart.reduce((sum, item) => sum + Number(item.qty || 0), 0);
            },
            get grandTotal() {
                return this.cart.reduce((sum, item) => sum + (Number(item.price) * Number(item.qty || 0)), 0);
            },
            addToCart(product, qtyToAdd = 1) {
                const addCount = Math.max(1, parseInt(qtyToAdd, 10) || 1);
                if (product.stock !== undefined && product.stock <= 0) {
                    const msg = 'Stok ' + product.name + ' sedang kosong.';
                    this.notifyCart(msg);
                    if (typeof window.sbToast === 'function') window.sbToast(msg, 'warning', { duration: 2800 });
                    return;
                }
                const existing = this.cart.find(i => i.id === product.id);
                if (existing) {
                    existing.stock = product.stock;
                    existing.price = product.price;
                    const maxAdd = product.stock !== undefined ? Math.max(0, product.stock - existing.qty) : addCount;
                    if (maxAdd <= 0) {
                        const msg = 'Jumlah ' + product.name + ' sudah mencapai batas stok (' + product.stock + ').';
                        this.notifyCart(msg);
                        if (typeof window.sbToast === 'function') window.sbToast(msg, 'warning', { duration: 2800 });
                        return;
                    }
                    existing.qty += Math.min(addCount, maxAdd);
                } else {
                    const initialQty = product.stock !== undefined ? Math.min(addCount, product.stock) : addCount;
                    this.cart.push({ ...product, qty: initialQty });
                }
                this.saveCart();
                if (typeof window.sbToast === 'function') {
                    window.sbToast(`${addCount}x ${product.name} ditambahkan ke keranjang.`, 'success', { duration: 2200 });
                }
            },
            updateQty(index, newQty) {
                const item = this.cart[index];
                if (!item) return;
                let qty = Math.max(1, parseInt(newQty) || 1);
                if (item.stock !== undefined && item.stock > 0 && qty > item.stock) {
                    qty = item.stock;
                    this.notifyCart('Stok ' + item.name + ' tersedia hanya ' + item.stock + ' ' + (item.unit || '') + '.');
                }
                item.qty = qty;
                this.saveCart();
            },
            removeFromCart(index) {
                this.cart.splice(index, 1);
                this.saveCart();
            },
            saveCart() {
                localStorage.setItem('public_cart', JSON.stringify(this.cart));
                window.dispatchEvent(new CustomEvent('sb-cart-updated', {
                    detail: { totalItems: this.totalItems }
                }));
                if (isLoggedIn) {
                    fetch('{{ route("catalog.cart-sync") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ cart: this.cart })
                    }).catch(() => {});
                }
            },
            formatRupiah(value) {
                return new Intl.NumberFormat('id-ID').format(value || 0);
            },
            whatsappProductUrl(product, qty = 1) {
                if (!this.waRawPhone || !product) return '#';
                const count = Math.max(1, parseInt(qty, 10) || 1);
                const subtotal = Number(product.price || 0) * count;
                const lines = [
                    this.waGreeting,
                    `- ${product.name} (${count} ${product.unit || 'PCS'} @ Rp ${this.formatRupiah(product.price)}) = Rp ${this.formatRupiah(subtotal)}`
                ];
                return `https://wa.me/${this.waRawPhone}?text=${encodeURIComponent(lines.join('\n'))}`;
            },
            whatsappCartUrl() {
                if (!this.waRawPhone) return '#';
                if (!this.cart.length) {
                    return `https://wa.me/${this.waRawPhone}?text=${encodeURIComponent(this.waGreeting)}`;
                }
                const lines = [this.waGreeting];
                this.cart.forEach((item, idx) => {
                    const lineTotal = Number(item.price || 0) * Number(item.qty || 0);
                    lines.push(`${idx + 1}. ${item.name} (${item.qty} ${item.unit || 'PCS'}) = Rp ${this.formatRupiah(lineTotal)}`);
                });
                lines.push(`Total Estimasi: Rp ${this.formatRupiah(this.grandTotal)}`);
                lines.push('Mohon info ketersediaan & pengiriman ya.');
                return `https://wa.me/${this.waRawPhone}?text=${encodeURIComponent(lines.join('\n'))}`;
            },
            goToCheckout() {
                if (this.cart.length === 0) return;
                window.location.href = "{{ route('catalog.checkout') }}";
            }
        }
    }
</script>
@endpush
