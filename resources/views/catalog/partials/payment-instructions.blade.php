@if($order->payment_method === 'qris')
    <div class="alert alert-light border text-start mb-4 shadow-sm" style="border-left: 4px solid #ea580c !important;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <h6 class="fw-bold mb-0 text-dark"><i class="ph ph-qr-code text-accent me-1"></i> Pembayaran QRIS Toko</h6>
            <span class="badge {{ $order->payment_status_badge_class }}">{{ $order->payment_status_label }}</span>
        </div>

        @if($order->payment_status === 'paid')
            <div class="p-2 rounded bg-success bg-opacity-10 text-success small fw-semibold">
                <i class="ph ph-check-circle me-1"></i> Pembayaran QRIS telah dikonfirmasi masuk oleh kasir{{ $order->payment_verified_at ? ' pada ' . $order->payment_verified_at->format('d/m/Y H:i') : '' }}.
            </div>
        @else
            @if($storeSetting->qris_image)
                <div class="text-center bg-white border rounded-3 p-3 mb-3">
                    <img src="{{ asset('storage/' . $storeSetting->qris_image) }}" alt="QRIS {{ $storeSetting->store_name }}" class="img-fluid rounded shadow-sm mb-2" style="max-height: 280px;">
                    <div class="fw-bold small text-dark">{{ $storeSetting->qris_label ?: $storeSetting->store_name }}</div>
                    <div class="text-muted" style="font-size: 0.78rem;">Scan menggunakan GoPay, OVO, DANA, ShopeePay, atau Mobile Banking (QRIS).</div>
                </div>
            @else
                <div class="p-3 rounded bg-warning bg-opacity-10 text-dark small mb-3">
                    <i class="ph ph-warning me-1 text-warning"></i> Gambar QRIS toko belum diunggah admin. Silakan hubungi kasir <strong>{{ $storeSetting->store_name }}</strong> {{ $storeSetting->store_phone ? '(' . $storeSetting->store_phone . ')' : '' }} untuk meminta kode QRIS.
                </div>
            @endif

            <div class="d-flex justify-content-between align-items-center py-2 px-3 rounded bg-light border mb-3">
                <span class="small text-muted">Nominal Scan QRIS:</span>
                <strong class="text-danger fs-6 tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>
            </div>

            @if($order->payment_status === 'waiting_verification')
                <div class="p-2 rounded bg-info bg-opacity-10 text-info small mb-2">
                    <i class="ph ph-bell-ringing me-1"></i> Notifikasi bayar sudah dikirim ke kasir{{ $order->paid_notified_at ? ' (' . $order->paid_notified_at->format('H:i') . ')' : '' }}. Menunggu kasir memeriksa mutasi masuk.
                </div>
            @endif

            @if($order->payment_proof_path)
                <div class="mb-2 small">
                    <a href="{{ asset('storage/' . $order->payment_proof_path) }}" target="_blank" class="text-decoration-none fw-semibold">
                        <i class="ph ph-image me-1"></i> Lihat Bukti Bayar Terkirim
                    </a>
                </div>
            @endif

            @if($order->status !== 'cancelled')
                <form action="{{ route('catalog.confirm-payment', $order->order_code) }}" method="POST" enctype="multipart/form-data" class="border-top pt-3 mt-2">
                    @csrf
                    <label class="form-label small fw-semibold mb-1">Upload Screenshot / Bukti QRIS (Opsional)</label>
                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <input type="file" name="payment_proof" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                        <button type="submit" class="btn btn-sm btn-primary text-nowrap fw-semibold">
                            <i class="ph ph-check-circle me-1"></i>
                            {{ $order->payment_status === 'waiting_verification' ? 'Kirim Ulang Konfirmasi' : 'Saya Sudah Bayar QRIS' }}
                        </button>
                    </div>
                </form>
            @endif
        @endif
    </div>
@elseif($order->payment_method === 'transfer')
    <div class="alert alert-info border-0 text-start mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <h6 class="fw-bold mb-0"><i class="ph ph-bank me-1"></i> Instruksi Pembayaran Transfer</h6>
            <span class="badge {{ $order->payment_status_badge_class }}">{{ $order->payment_status_label }}</span>
        </div>
        @if($bankWallets->isNotEmpty())
            <p class="mb-2 small">Silakan transfer ke salah satu rekening resmi kami:</p>
            <div class="d-flex flex-column gap-2 mb-2">
                @foreach($bankWallets as $bank)
                    <div class="bg-white border rounded p-2 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-bold text-dark small">{{ $bank->name }}</div>
                            <div class="fw-bold text-primary font-monospace fs-6">{{ $bank->account_number }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">a.n. <strong>{{ $bank->account_holder ?: $storeSetting->store_name }}</strong></div>
                        </div>
                        @if(!empty($enableCopyButton))
                            <button type="button" class="btn btn-sm btn-light border" onclick="copyOrderCode(this, '{{ $bank->account_number }}')">
                                <i class="ph ph-copy"></i> Salin
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
            @if($storeSetting->bank_transfer_note)
                <div class="small text-muted">{{ $storeSetting->bank_transfer_note }}</div>
            @endif
        @else
            <p class="mb-2 small">
                Silakan hubungi kasir / admin <strong>{{ $storeSetting->store_name }}</strong> {{ $storeSetting->store_phone ? '(' . $storeSetting->store_phone . ')' : '' }} untuk konfirmasi nomor rekening tujuan transfer.
            </p>
        @endif
        <hr class="my-2">
        <div class="d-flex justify-content-between mb-2">
            <span class="small">Total Transfer:</span>
            <strong class="text-danger tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>
        </div>

        @if($order->payment_status !== 'paid' && $order->status !== 'cancelled')
            <form action="{{ route('catalog.confirm-payment', $order->order_code) }}" method="POST" enctype="multipart/form-data" class="border-top pt-2 mt-2">
                @csrf
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <input type="file" name="payment_proof" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                    <button type="submit" class="btn btn-sm btn-dark text-nowrap">
                        <i class="ph ph-upload-simple me-1"></i> Saya Sudah Transfer
                    </button>
                </div>
            </form>
        @endif
    </div>
@else
    <div class="alert alert-warning border-0 text-start mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
            <h6 class="fw-bold mb-0"><i class="ph ph-money me-1"></i> Pembayaran Tunai (Cash)</h6>
            <span class="badge {{ $order->payment_status_badge_class }}">{{ $order->payment_status_label }}</span>
        </div>
        <p class="mb-0 small">Siapkan uang tunai sebesar <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> saat barang tiba / diambil di toko.</p>
    </div>
@endif
