@php
    $denomTarget = $targetVar ?? 'balance';
    $denomUid = $uid ?? 'denom_' . uniqid();
@endphp
<div x-data="{
    openCalc: false,
    denoms: [
        { nominal: 100000, label: 'Rp 100.000', qty: 0 },
        { nominal: 50000, label: 'Rp 50.000', qty: 0 },
        { nominal: 20000, label: 'Rp 20.000', qty: 0 },
        { nominal: 10000, label: 'Rp 10.000', qty: 0 },
        { nominal: 5000, label: 'Rp 5.000', qty: 0 },
        { nominal: 2000, label: 'Rp 2.000', qty: 0 },
        { nominal: 1000, label: 'Rp 1.000', qty: 0 },
        { nominal: 500, label: 'Rp 500 (Koin)', qty: 0 }
    ],
    get denomTotal() {
        return this.denoms.reduce((sum, d) => sum + (d.nominal * (parseInt(d.qty, 10) || 0)), 0);
    },
    syncDenoms() {
        this.$dispatch('sb-denom-change', { target: '{{ $denomTarget }}', total: this.denomTotal });
    },
    resetDenoms() {
        this.denoms.forEach(d => d.qty = 0);
        this.syncDenoms();
    },
    fmtIdr(v) {
        return new Intl.NumberFormat('id-ID').format(v || 0);
    }
}" class="mt-2 text-start">
    <button type="button"
            class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"
            @click="openCalc = !openCalc"
            :aria-expanded="openCalc.toString()">
        <i class="ph ph-calculator"></i>
        <span x-text="openCalc ? 'Sembunyikan Hitung Pecahan' : 'Hitung Pecahan Uang Laci'"></span>
    </button>

    <div x-show="openCalc" x-transition x-cloak class="mt-2 p-3 rounded-3 border" style="background-color: var(--sb-card-header);">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold small text-dark"><i class="ph ph-money text-accent me-1"></i>Kalkulator Pecahan Fisik</span>
            <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" @click="resetDenoms()">Reset</button>
        </div>
        <div class="row g-2">
            <template x-for="d in denoms" :key="d.nominal">
                <div class="col-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white fw-semibold tabular-nums" style="min-width: 86px; font-size: 0.76rem;" x-text="d.label"></span>
                        <input type="number"
                               min="0"
                               class="form-control text-end tabular-nums"
                               placeholder="0"
                               x-model.number="d.qty"
                               @input="syncDenoms()">
                    </div>
                </div>
            </template>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
            <span class="text-muted">Total Pecahan Terhitung:</span>
            <strong class="text-accent tabular-nums" x-text="'Rp ' + fmtIdr(denomTotal)"></strong>
        </div>
    </div>
</div>
