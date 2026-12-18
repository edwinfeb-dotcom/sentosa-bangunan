<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Katalog Produk') | Sentosa Bangunan</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    @include('partials.theme-init')
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100" @yield('body-attrs')>
    @php
        $waCatalogEnabled = $storeSetting->canShowCatalogWhatsapp();
        $waCatalogUrl = $waCatalogEnabled ? $storeSetting->catalogWhatsappUrl() : null;
        $waDisplayPhone = $storeSetting->resolvedWhatsappDisplayNumber();
    @endphp
    <!-- Top Announcement Strip -->
    <div class="py-1 px-2 border-bottom small d-print-none" style="background-color: #090b0f; color: #e2e8f0; border-color: #262e3a !important; font-size: 0.74rem;">
        <div class="container-xxl d-flex flex-column flex-sm-row justify-content-between align-items-center gap-1">
            <div class="d-flex align-items-center justify-content-center justify-content-sm-start gap-2 w-100" style="min-width: 0; max-width: 100%;">
                <span class="badge bg-danger text-white fw-bold flex-shrink-0" style="font-size: 0.62rem; letter-spacing: 0.04em;">TOKO RESMI</span>
                <span class="text-truncate" style="min-width: 0;">{{ $storeSetting->store_name ?? 'Sentosa Bangunan' }} &bull; Stok &amp; Harga Material Real-Time</span>
            </div>
            <div class="d-flex align-items-center gap-3 flex-shrink-0">
                <span class="d-none d-md-inline-flex align-items-center gap-1">
                    <i class="ph ph-truck text-warning"></i> Gratis Ongkir Min. Rp 1 Jt
                </span>
                @if($waCatalogUrl)
                    <a href="{{ $waCatalogUrl }}" target="_blank" rel="noopener" class="text-decoration-none fw-semibold d-inline-flex align-items-center gap-1" style="color: #4ade80;">
                        <i class="ph ph-whatsapp-logo"></i> WA Toko: {{ $waDisplayPhone }}
                    </a>
                @endif
            </div>
        </div>
    </div>

    <nav class="navbar navbar-expand-lg navbar-dark public-navbar sticky-top py-2">
        <div class="container-xxl d-flex flex-wrap flex-lg-nowrap align-items-center gap-2 gap-lg-3">
            <a class="navbar-brand d-flex align-items-center gap-2 me-0 flex-shrink-0 order-1" href="{{ route('catalog.index') }}">
                <span class="d-inline-flex align-items-center justify-content-center bg-white sb-logo-box border rounded-2 flex-shrink-0" style="width: 54px; height: 36px; padding: 3px 5px;">
                    <img src="{{ asset('images/logo.png?v=2') }}" alt="Logo Sentosa" width="54" height="36" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                </span>
                <span style="line-height: 1.15;">
                    <span class="fw-bold text-white d-block" style="font-size: 0.94rem; letter-spacing: -0.02em;">Sentosa Bangunan</span>
                    <span class="d-none d-sm-block" style="font-size: 0.62rem; letter-spacing: 0.04em; color: #a1a1aa;">SUPPLIER MATERIAL BANGUNAN</span>
                </span>
            </a>

            <div class="d-flex align-items-center gap-2 ms-auto d-lg-none order-2">
                @hasSection('has-public-cart')
                    <button type="button"
                            onclick="window.dispatchEvent(new CustomEvent('sb-open-cart'))"
                            class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1"
                            style="min-height: 38px;"
                            aria-label="Buka keranjang belanja">
                        <i class="ph ph-shopping-cart" aria-hidden="true"></i>
                        <span class="badge bg-white text-dark tabular-nums" data-public-cart-badge>0</span>
                    </button>
                @else
                    <a href="{{ route('catalog.index') }}#katalog-produk"
                       class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1"
                       style="min-height: 38px;"
                       aria-label="Ke katalog dan keranjang">
                        <i class="ph ph-shopping-cart" aria-hidden="true"></i>
                        <span class="badge bg-white text-dark tabular-nums" data-public-cart-badge>0</span>
                    </a>
                @endif
                <button class="navbar-toggler border-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar" aria-controls="publicNavbar" aria-label="Buka menu navigasi" style="min-height: 38px;">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>

            <!-- Integrated Header Search Bar (Full width below brand on mobile, spacious flexible center on desktop) -->
            <form action="{{ route('catalog.index') }}#katalog-produk" method="GET" class="sb-public-search-form order-3 order-lg-2">
                <div class="sb-public-search">
                    <label for="navCategorySelect" class="visually-hidden">Pilih kategori material</label>
                    <select id="navCategorySelect" name="category" class="form-select sb-search-cat d-none d-sm-block">
                        <option value="">Semua Kategori</option>
                        @foreach(($publicNavCategories ?? collect()) as $navCat)
                            <option value="{{ $navCat->id }}" {{ (string) request('category') === (string) $navCat->id ? 'selected' : '' }}>
                                {{ $navCat->name }}
                            </option>
                        @endforeach
                    </select>
                    <label for="navSearchInput" class="visually-hidden">Cari material bangunan</label>
                    <input id="navSearchInput"
                           type="search"
                           name="search"
                           value="{{ request('search') }}"
                           class="form-control sb-search-input"
                           placeholder="Cari semen, besi, cat, pipa...">
                    <button type="submit" class="btn btn-primary sb-search-btn" aria-label="Cari material">
                        <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                    </button>
                </div>
            </form>

            <div class="collapse navbar-collapse order-4 order-lg-3 sb-public-collapse" id="publicNavbar">
                <ul class="navbar-nav d-lg-none mb-2 gap-1 pt-2 border-top border-secondary border-opacity-25">
                    <li class="nav-item">
                        <a class="nav-link fw-semibold {{ request()->routeIs('catalog.index') ? 'is-active' : '' }}" href="{{ route('catalog.index') }}">
                            <i class="ph ph-storefront me-1" aria-hidden="true"></i> Katalog Produk
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold {{ request()->routeIs('catalog.track') ? 'is-active' : '' }}" href="{{ route('catalog.track') }}">
                            <i class="ph ph-truck me-1" aria-hidden="true"></i> Lacak Pesanan
                        </a>
                    </li>
                    @if($waCatalogUrl)
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" style="color: #4ade80 !important;" href="{{ $waCatalogUrl }}" target="_blank" rel="noopener">
                            <i class="ph ph-whatsapp-logo me-1" aria-hidden="true"></i> Hubungi / Pesan via WA
                        </a>
                    </li>
                    @endif
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0 pt-1 pt-lg-0">
                    @include('partials.theme-toggle')

                    @hasSection('has-public-cart')
                        <button type="button"
                                onclick="window.dispatchEvent(new CustomEvent('sb-open-cart'))"
                                class="btn btn-primary btn-sm d-none d-lg-inline-flex align-items-center gap-1"
                                style="min-height: 36px;"
                                aria-label="Buka keranjang belanja">
                            <i class="ph ph-shopping-cart" aria-hidden="true"></i>
                            <span>Order</span>
                            <span class="badge bg-white text-dark tabular-nums" data-public-cart-badge>0</span>
                        </button>
                    @else
                        <a href="{{ route('catalog.index') }}#katalog-produk"
                           class="btn btn-primary btn-sm d-none d-lg-inline-flex align-items-center gap-1"
                           style="min-height: 36px;">
                            <i class="ph ph-shopping-cart" aria-hidden="true"></i>
                            <span>Order</span>
                            <span class="badge bg-white text-dark tabular-nums" data-public-cart-badge>0</span>
                        </a>
                    @endif

                    @auth
                        @if(auth()->user()->role === 'pelanggan')
                            <a href="{{ route('catalog.account') }}" class="btn btn-sm {{ request()->routeIs('catalog.account') ? 'btn-light' : 'btn-outline-light' }}">
                                <i class="ph ph-user-circle" aria-hidden="true"></i> {{ auth()->user()->name }}
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm">
                                <i class="ph ph-squares-four" aria-hidden="true"></i> ERP
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="mb-0">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Keluar</button>
                        </form>
                    @else
                        @if($storeSetting->show_customer_accounts ?? true)
                            <a href="{{ route('customer.register') }}" class="btn btn-outline-light btn-sm">
                                <i class="ph ph-user-plus" aria-hidden="true"></i> Daftar Pembeli
                            </a>
                            <a href="{{ route('customer.login') }}" class="btn btn-outline-light btn-sm">
                                <i class="ph ph-sign-in" aria-hidden="true"></i> Masuk Pembeli
                            </a>
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- Sub-Navbar Menu & Kategori Cepat -->
    <nav class="sb-public-subnav d-print-none" aria-label="Navigasi dan kategori cepat">
        <div class="container-xxl">
            <div class="sb-subnav-scroll">
                <a href="{{ route('catalog.index') }}"
                   class="sb-subnav-link {{ request()->routeIs('catalog.index') && !request('category') ? 'is-active' : '' }}">
                    <i class="ph ph-storefront me-1" aria-hidden="true"></i>Katalog
                </a>
                <a href="{{ route('catalog.track') }}"
                   class="sb-subnav-link {{ request()->routeIs('catalog.track') ? 'is-active' : '' }}">
                    <i class="ph ph-truck me-1" aria-hidden="true"></i>Lacak Pesanan
                </a>
                <a href="{{ route('catalog.index') }}#katalog-produk"
                   class="sb-subnav-link">
                    <i class="ph ph-squares-four me-1" aria-hidden="true"></i>Semua Kategori
                </a>
                @foreach(($publicNavCategories ?? collect())->take(5) as $subCat)
                    <a href="{{ route('catalog.index', ['category' => $subCat->id]) }}#katalog-produk"
                       class="sb-subnav-link {{ (string) request('category') === (string) $subCat->id ? 'is-active' : '' }}">
                        {{ $subCat->name }}
                    </a>
                @endforeach
                <a href="{{ route('catalog.index') }}#panduan-pesan" class="sb-subnav-link">
                    Cara Pemesanan
                </a>
                <a href="{{ route('catalog.index') }}#penawaran-proyek" class="sb-subnav-link fw-semibold" style="color: #fb923c;">
                    <i class="ph ph-whatsapp-logo me-1" aria-hidden="true"></i>Penawaran Proyek (B2B)
                </a>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <footer class="sb-public-footer py-4 pb-5 pb-md-4 mt-5">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold text-white" style="letter-spacing: -0.02em;">Sentosa Bangunan</span>
                <span class="small d-none d-sm-inline" style="color: #a8a29e;">• Material Konstruksi &amp; Bangunan</span>
            </div>
            <div class="d-flex gap-4 small fw-medium">
                <a href="{{ route('catalog.index') }}" class="text-decoration-none" style="color: #d6d2c9;">Katalog Produk</a>
                <a href="{{ route('catalog.track') }}" class="text-decoration-none" style="color: #d6d2c9;">Lacak Pesanan</a>
                <a href="{{ route('customer.login') }}" class="text-decoration-none" style="color: #d6d2c9;">Akun Pembeli</a>
            </div>
            <div class="small" style="color: #a8a29e;">&copy; {{ date('Y') }} Sentosa Bangunan.</div>
        </div>
    </footer>

    @include('partials.sb-notifications')
    @stack('scripts')
    <script>
        (function () {
            function syncPublicCartBadges(countOverride) {
                let count = typeof countOverride === 'number' ? countOverride : 0;
                if (typeof countOverride !== 'number') {
                    try {
                        const saved = JSON.parse(localStorage.getItem('public_cart') || '[]');
                        if (Array.isArray(saved)) {
                            count = saved.reduce((sum, item) => sum + Number(item.qty || 0), 0);
                        }
                    } catch (e) {
                        count = 0;
                    }
                }
                document.querySelectorAll('[data-public-cart-badge]').forEach(function (el) {
                    el.textContent = String(count);
                });
            }

            syncPublicCartBadges();
            window.addEventListener('sb-cart-updated', function (ev) {
                const count = ev && ev.detail && typeof ev.detail.totalItems === 'number'
                    ? ev.detail.totalItems
                    : undefined;
                syncPublicCartBadges(count);
            });
        })();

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
                }, 10);
            }
        });
    </script>
</body>
</html>
