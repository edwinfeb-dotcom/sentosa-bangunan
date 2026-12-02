@extends('layouts.public')

@section('title', 'Pesanan Berhasil')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5 text-center">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 84px; height: 84px;">
                        <i class="ph ph-check-circle" style="font-size: 3rem;"></i>
                    </div>

                    <h3 class="fw-bold mb-2 text-dark">Pesanan Berhasil Dibuat!</h3>
                    <p class="text-muted mb-3">Terima kasih, <strong>{{ $order->customer_name }}</strong>. Simpan kode pesanan berikut untuk melacak status pengiriman:</p>

                    <div class="bg-light border rounded-3 p-3 mb-4 d-flex justify-content-between align-items-center">
                        <div class="text-start">
                            <div class="small text-muted">Kode Pesanan</div>
                            <div class="fw-bold fs-5 text-primary font-monospace" id="orderCodeText">{{ $order->order_code }}</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyOrderCode(this, '{{ $order->order_code }}')">
                            <i class="ph ph-copy"></i> Salin
                        </button>
                    </div>

                    @include('catalog.partials.payment-instructions', ['enableCopyButton' => true])

                    <div class="text-start mb-4">
                        <h6 class="fw-bold border-bottom pb-2 mb-2">Rincian Item</h6>
                        @foreach($order->items as $item)
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">{{ $item->qty }}x {{ $item->product->name ?? 'Produk' }}</span>
                                <span class="fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                        @if($order->shipping_cost > 0)
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Ongkos Kirim</span>
                                <span class="fw-semibold">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between border-top pt-2 mt-2 fw-bold">
                            <span>Total Tagihan</span>
                            <span class="text-primary">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <a href="{{ route('catalog.track', ['order_code' => $order->order_code]) }}" class="btn btn-primary w-100">
                            <i class="ph ph-map-pin"></i> Lacak Pesanan
                        </a>
                        <a href="{{ route('catalog.index') }}" class="btn btn-light border w-100">
                            Kembali ke Katalog
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    localStorage.removeItem('public_cart');
    function copyOrderCode(btn, code) {
        const done = () => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="ph ph-check"></i> Tersalin!';
            setTimeout(() => { btn.innerHTML = orig; }, 2000);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(code).then(done).catch(() => fallbackCopy(code, done));
        } else {
            fallbackCopy(code, done);
        }
    }
    function fallbackCopy(text, cb) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            cb();
        } catch (e) {}
        document.body.removeChild(ta);
    }
</script>
@endsection
