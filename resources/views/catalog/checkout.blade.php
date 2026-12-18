@extends('layouts.public')

@section('title', 'Checkout Pemesanan')

@section('body-attrs')
x-data="checkoutApp()"
@endsection

@section('content')
<div class="container py-4 py-md-5 pb-5 mb-5 mb-lg-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1 text-dark">Checkout Pesanan</h3>
            <p class="text-muted small mb-0">Lengkapi data pengiriman dan pembayaran Anda.</p>
        </div>
        <a href="{{ route('catalog.index') }}" class="btn btn-light border btn-sm">
            <i class="ph ph-arrow-left"></i> Kembali ke Katalog
        </a>
    </div>

    <form action="{{ route('catalog.store-order') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="cart_data" :value="JSON.stringify(cart)">

        <div class="row g-4">
            <!-- Left: Form -->
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3 pb-2 border-bottom">1. Data Pembeli</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name', $user->name ?? '') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nomor WhatsApp</label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone ?? $customer->phone ?? '') }}" placeholder="0812xxxxxxxx" required>
                            </div>
                        </div>

                        <h5 class="fw-bold mb-3 pb-2 border-bottom">2. Metode Pengiriman</h5>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="sb-choice-card p-3 d-flex align-items-start gap-2 w-100 cursor-pointer" :class="shippingMethod === 'antar' ? 'is-active' : ''">
                                    <input class="form-check-input mt-1" type="radio" name="shipping_method" value="antar" x-model="shippingMethod" required>
                                    <div>
                                        <div class="fw-bold"><i class="ph ph-truck me-1"></i> Antar Armada Toko</div>
                                        <small class="text-muted">Rp 25.000 (Gratis min. belanja Rp 1 Jt)</small>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="sb-choice-card p-3 d-flex align-items-start gap-2 w-100 cursor-pointer" :class="shippingMethod === 'ambil' ? 'is-active' : ''">
                                    <input class="form-check-input mt-1" type="radio" name="shipping_method" value="ambil" x-model="shippingMethod" required>
                                    <div>
                                        <div class="fw-bold"><i class="ph ph-storefront me-1"></i> Ambil di Toko</div>
                                        <small class="text-muted">Gratis tanpa ongkos kirim</small>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="mb-4" x-show="shippingMethod === 'antar'" x-transition>
                            <label class="form-label">Alamat Pengiriman Lengkap</label>
                            <textarea name="address" class="form-control" rows="3" placeholder="Tulis alamat lengkap beserta patokan lokasi...">{{ old('address', $user->address ?? $customer->address ?? '') }}</textarea>
                        </div>

                        <h5 class="fw-bold mb-3 pb-2 border-bottom">3. Metode Pembayaran</h5>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="sb-choice-card p-3 d-flex align-items-center gap-2 w-100 h-100 cursor-pointer" :class="paymentMethod === 'cash' ? 'is-active' : ''">
                                    <input class="form-check-input mt-0" type="radio" name="payment_method" value="cash" x-model="paymentMethod" required>
                                    <div>
                                        <div class="fw-bold">Cash / COD</div>
                                        <small class="text-muted">Bayar tunai saat tiba / ambil</small>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <label class="sb-choice-card p-3 d-flex align-items-center gap-2 w-100 h-100 cursor-pointer" :class="paymentMethod === 'transfer' ? 'is-active' : ''">
                                    <input class="form-check-input mt-0" type="radio" name="payment_method" value="transfer" x-model="paymentMethod" required>
                                    <div>
                                        <div class="fw-bold">Transfer Bank</div>
                                        <small class="text-muted">
                                            {{ $bankWallets->isNotEmpty() ? $bankWallets->pluck('name')->implode(' / ') : 'Konfirmasi rekening ke toko' }}
                                        </small>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <label class="sb-choice-card p-3 d-flex align-items-center gap-2 w-100 h-100 cursor-pointer" :class="paymentMethod === 'qris' ? 'is-active' : ''">
                                    <input class="form-check-input mt-0" type="radio" name="payment_method" value="qris" x-model="paymentMethod" required>
                                    <div>
                                        <div class="fw-bold"><i class="ph ph-qr-code me-1 text-accent"></i>QRIS</div>
                                        <small class="text-muted">Scan QRIS semua e-wallet &amp; m-banking</small>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div x-show="paymentMethod === 'transfer'" x-transition class="sb-payment-panel small mb-4">
                            <h6 class="fw-bold mb-2 text-dark"><i class="ph ph-bank me-1 text-accent"></i> Rekening Transfer Resmi {{ $storeSetting->store_name }}</h6>
                            @include('catalog.partials.bank-account-cards', ['enableCopyButton' => true, 'copyFn' => 'copyCheckoutBank'])
                            <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                                <span class="text-muted">Total yang harus ditransfer:</span>
                                <strong class="text-danger tabular-nums" x-text="'Rp ' + formatRupiah(grandTotal)"></strong>
                            </div>
                        </div>

                        <div x-show="paymentMethod === 'qris'" x-transition class="sb-payment-panel small mb-4">
                            <div class="fw-bold text-dark mb-2"><i class="ph ph-qr-code text-accent me-1"></i>Scan QRIS {{ $storeSetting->store_name }} &amp; Upload Bukti Bayar</div>
                            @if(!empty($storeSetting->qris_image))
                                <div class="text-center bg-white border rounded-3 p-3 mb-2">
                                    <img src="{{ asset('storage/' . $storeSetting->qris_image) }}" alt="QRIS {{ $storeSetting->store_name }}" class="img-fluid rounded shadow-sm" style="max-height: 250px;">
                                    <div class="fw-bold small text-dark mt-2">{{ $storeSetting->qris_label ?: $storeSetting->store_name }}</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">Scan menggunakan GoPay, OVO, DANA, ShopeePay, atau Mobile Banking (QRIS).</div>
                                </div>
                            @else
                                <div class="p-2 rounded bg-warning bg-opacity-10 text-dark mb-2">
                                    <i class="ph ph-warning me-1 text-warning"></i> Gambar QRIS toko belum diunggah admin. Hubungi kasir <strong>{{ $storeSetting->store_name }}</strong> {{ $storeSetting->store_phone ? '(' . $storeSetting->store_phone . ')' : '' }} sebelum transfer QRIS.
                                </div>
                            @endif

                            <div class="d-flex justify-content-between align-items-center py-2 px-3 rounded bg-white border mb-3">
                                <span class="text-muted">Total Nominal Scan QRIS:</span>
                                <strong class="text-danger fs-6 tabular-nums" x-text="'Rp ' + formatRupiah(grandTotal)"></strong>
                            </div>

                            <div class="bg-white border rounded-3 p-3">
                                <label class="form-label small fw-bold text-dark mb-1">
                                    Upload Bukti Pembayaran QRIS <span class="text-danger">* (Wajib)</span>
                                </label>
                                <input type="file"
                                       name="payment_proof"
                                       class="form-control form-control-sm @error('payment_proof') is-invalid @enderror"
                                       accept="image/jpeg,image/png,image/webp"
                                       :required="paymentMethod === 'qris'"
                                       @change="previewProof($event)">
                                @error('payment_proof')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text" style="font-size: 0.74rem;">
                                    Setelah selesai membayar lewat QRIS di atas, unggah screenshot bukti berhasil (JPG/PNG/WEBP, maks 3 MB). Notifikasi otomatis masuk ke kasir.
                                </div>
                                <div x-show="qrisProofPreview" class="mt-2">
                                    <img :src="qrisProofPreview" alt="Preview Bukti Bayar" class="rounded border shadow-sm" style="max-height: 120px;">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="form-label">Catatan Pesanan (Opsional)</label>
                            <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" placeholder="Contoh: Kirim pagi sebelum jam 11">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Summary -->
            <div class="col-lg-5">
                <div class="card sticky-top" style="top: 90px;">
                    <div class="card-header">Ringkasan Keranjang</div>
                    <div class="card-body p-4">
                        <template x-for="(item, index) in cart" :key="item.id">
                            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                                <div>
                                    <div class="fw-semibold small text-dark" x-text="item.name"></div>
                                    <div class="text-muted" style="font-size: 0.78rem;" x-text="item.qty + ' x Rp ' + formatRupiah(item.price)"></div>
                                </div>
                                <div class="fw-bold small" x-text="'Rp ' + formatRupiah(item.price * item.qty)"></div>
                            </div>
                        </template>

                        <div x-show="cart.length === 0" class="text-center py-4 text-muted">
                            Keranjang kosong. <a href="{{ route('catalog.index') }}">Belanja dulu</a>.
                        </div>

                        <div class="mt-3 pt-2">
                            <div class="d-flex justify-content-between mb-2 small text-muted">
                                <span>Subtotal Produk</span>
                                <span class="tabular-nums" x-text="'Rp ' + formatRupiah(subtotal)"></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2 small text-muted">
                                <span>Ongkos Kirim</span>
                                <span class="tabular-nums" :class="shippingCost === 0 ? 'text-success fw-bold' : ''" x-text="shippingCost === 0 ? 'Gratis' : 'Rp ' + formatRupiah(shippingCost)"></span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <span class="fw-bold fs-6">Total Pembayaran</span>
                                <span class="fw-bold fs-4 text-accent tabular-nums" x-text="'Rp ' + formatRupiah(grandTotal)"></span>
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg w-100" :disabled="cart.length === 0">
                                <i class="ph ph-check-circle"></i> Buat Pesanan Sekarang
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sb-checkout-mobile-bar d-lg-none">
            <div class="container px-0 d-flex justify-content-between align-items-center gap-3">
                <div>
                    <div class="text-muted" style="font-size: 0.72rem;">Total Tagihan</div>
                    <div class="fw-bold fs-5 text-accent tabular-nums lh-1" x-text="'Rp ' + formatRupiah(grandTotal)"></div>
                </div>
                <button type="submit" class="btn btn-primary px-4" :disabled="cart.length === 0">
                    <i class="ph ph-check-circle"></i> Buat Pesanan
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function checkoutApp() {
        const dbCart = @json($dbCart);
        let localCart = [];
        try {
            localCart = JSON.parse(localStorage.getItem('public_cart')) || [];
        } catch (e) {
            localCart = [];
        }
        const initialCart = localCart.length > 0 ? localCart : dbCart;

        return {
            cart: initialCart,
            shippingMethod: '{{ old("shipping_method", "antar") }}',
            paymentMethod: '{{ old("payment_method", "cash") }}',
            qrisProofPreview: '',
            previewProof(event) {
                const file = event.target?.files?.[0];
                if (!file) {
                    this.qrisProofPreview = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => { this.qrisProofPreview = e.target?.result || ''; };
                reader.readAsDataURL(file);
            },
            get subtotal() {
                return this.cart.reduce((total, item) => total + (Number(item.price) * Number(item.qty)), 0);
            },
            get shippingCost() {
                if (this.shippingMethod === 'ambil' || this.subtotal >= 1000000 || this.cart.length === 0) {
                    return 0;
                }
                return 25000;
            },
            get grandTotal() {
                return this.subtotal + this.shippingCost;
            },
            formatRupiah(value) {
                return new Intl.NumberFormat('id-ID').format(value || 0);
            }
        }
    }

    function copyCheckoutBank(btn, text) {
        const done = () => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="ph ph-check"></i> Tersalin!';
            setTimeout(() => { btn.innerHTML = orig; }, 2000);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done).catch(() => fallbackCheckoutCopy(text, done));
        } else {
            fallbackCheckoutCopy(text, done);
        }
    }

    function fallbackCheckoutCopy(text, cb) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
        cb();
    }
</script>
@endpush
