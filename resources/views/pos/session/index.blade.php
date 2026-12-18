@extends('layouts.app')

@section('title', 'Buka Kasir')

@section('content')
<div class="row justify-content-center align-items-center" style="min-height: 60vh;">
    <div class="col-md-5">
        <div class="card text-center">
            <div class="card-body p-5">
                <div class="mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-3 border mb-2" style="width: 72px; height: 72px; background-color: var(--sb-accent-soft); border-color: var(--sb-accent-border) !important; color: var(--sb-accent);">
                        <i class="ph ph-lock-key-open fs-1"></i>
                    </div>
                </div>
                <h4 class="fw-bold mb-2 text-dark" style="letter-spacing: -0.02em;">Buka Sesi Kasir</h4>
                <p class="text-muted small mb-4">Masukkan saldo awal (uang kecil) di laci kasir sebelum memulai transaksi.</p>

                <form action="{{ route('pos.session.open') }}" method="POST" id="open-pos-session-form"
                      x-data="{ balance: {{ (int) old('opening_balance', 0) }}, fullscreen: true }"
                      @sb-denom-change="if ($event.detail.target === 'balance') balance = $event.detail.total"
                      @submit="if (fullscreen) { sessionStorage.setItem('sb_pos_wants_browser_fs', '1'); } else { sessionStorage.removeItem('sb_pos_wants_browser_fs'); }">
                    @csrf
                    <div class="mb-3 text-start">
                        <label class="form-label fw-medium">Saldo Awal (Rp)</label>
                        <input type="number" name="opening_balance" x-model="balance" class="form-control form-control-lg tabular-nums @error('opening_balance') is-invalid @enderror" required min="0">
                        @error('opening_balance')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <button type="button" class="btn btn-sm btn-light border" @click="balance = 0">Rp 0</button>
                            <button type="button" class="btn btn-sm btn-light border" @click="balance = 100000">100rb</button>
                            <button type="button" class="btn btn-sm btn-light border" @click="balance = 200000">200rb</button>
                            <button type="button" class="btn btn-sm btn-light border" @click="balance = 300000">300rb</button>
                            <button type="button" class="btn btn-sm btn-light border" @click="balance = 500000">500rb</button>
                        </div>
                        @include('partials.cash-denomination-calculator', ['targetVar' => 'balance', 'uid' => 'open_session_denom'])
                    </div>

                    <input type="hidden" name="fullscreen_mode" value="0">
                    <label for="fullscreen_mode" class="sb-choice-card d-flex align-items-start gap-3 text-start p-3 mb-4 cursor-pointer"
                           :class="fullscreen ? 'is-active' : ''"
                           style="cursor: pointer;">
                        <div class="form-check form-switch m-0 pt-1">
                            <input class="form-check-input" type="checkbox" role="switch" id="fullscreen_mode" name="fullscreen_mode" value="1" x-model="fullscreen" checked>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold text-dark small d-flex align-items-center gap-1">
                                <i class="ph ph-arrows-out text-primary"></i>
                                <span>Mulai dalam Mode Fullscreen Kasir</span>
                            </div>
                            <div class="text-muted" style="font-size: 0.76rem;">
                                Layar kasir tampil penuh tanpa menu samping agar lebih luas dan nyaman. Anda tetap bisa klik <strong>Kembali ke Sistem</strong> kapan saja.
                            </div>
                        </div>
                    </label>

                    <button type="submit" class="btn btn-primary w-100 btn-lg mb-3">
                        <i class="ph" :class="fullscreen ? 'ph-arrows-out' : 'ph-lock-key-open'"></i>
                        <span x-text="fullscreen ? 'Buka Kasir & Masuk Fullscreen' : 'Buka Kasir Sekarang'"></span>
                    </button>

                    <a href="{{ route('dashboard') }}" class="btn btn-light border w-100">
                        <i class="ph ph-arrow-u-up-left"></i> Kembali ke Sistem
                    </a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
