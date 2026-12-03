@if($bankWallets->isNotEmpty())
    <p class="mb-2 small">Silakan transfer ke salah satu rekening resmi kami:</p>
    <div class="d-flex flex-column gap-2 mb-2">
        @foreach($bankWallets as $bank)
            <div class="bg-white border rounded p-2 px-3 d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0">
                    <div class="fw-bold text-dark small">{{ $bank->name }}</div>
                    <div class="fw-bold text-primary font-monospace fs-6 text-break">{{ $bank->account_number }}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">a.n. <strong>{{ $bank->account_holder ?: $storeSetting->store_name }}</strong></div>
                </div>
                @if(!empty($enableCopyButton))
                    <button type="button" class="btn btn-sm btn-light border flex-shrink-0" onclick="{{ $copyFn ?? 'copyOrderCode' }}(this, '{{ $bank->account_number }}')">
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
    <p class="mb-0 small">
        Nomor rekening transfer belum dilengkapi di pengaturan toko. Silakan hubungi kasir / admin <strong>{{ $storeSetting->store_name }}</strong> {{ $storeSetting->store_phone ? '(' . $storeSetting->store_phone . ')' : '' }} untuk konfirmasi rekening tujuan.
    </p>
@endif
