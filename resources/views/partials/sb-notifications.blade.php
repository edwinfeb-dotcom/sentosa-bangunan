<style>
    .sb-toast-stack {
        position: fixed;
        top: 1.15rem;
        right: 1.15rem;
        z-index: 1095;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        width: min(390px, calc(100vw - 1.5rem));
        pointer-events: none;
    }

    .sb-toast-card {
        pointer-events: auto;
        background: var(--sb-surface);
        color: var(--sb-ink);
        border: 1px solid var(--sb-border-strong);
        border-left-width: 4px;
        border-radius: 12px;
        box-shadow: 0 14px 32px rgba(0, 0, 0, 0.22);
        padding: 0.85rem 0.95rem;
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        position: relative;
        overflow: hidden;
        animation: sbToastIn 0.24s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .sb-toast-card.sb-toast-success { border-left-color: #16a34a; }
    .sb-toast-card.sb-toast-error { border-left-color: #dc2626; }
    .sb-toast-card.sb-toast-warning { border-left-color: #d97706; }
    .sb-toast-card.sb-toast-info { border-left-color: #2563eb; }

    .sb-toast-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.15rem;
    }
    .sb-toast-success .sb-toast-icon { background: #dcfce7; color: #15803d; }
    .sb-toast-error .sb-toast-icon { background: #fee2e2; color: #b91c1c; }
    .sb-toast-warning .sb-toast-icon { background: #fef3c7; color: #b45309; }
    .sb-toast-info .sb-toast-icon { background: #dbeafe; color: #1d4ed8; }
    html[data-theme="dark"] .sb-toast-success .sb-toast-icon { background: rgba(34, 197, 94, 0.2); color: #86efac; }
    html[data-theme="dark"] .sb-toast-error .sb-toast-icon { background: rgba(239, 68, 68, 0.2); color: #fca5a5; }
    html[data-theme="dark"] .sb-toast-warning .sb-toast-icon { background: rgba(234, 179, 8, 0.2); color: #fde047; }
    html[data-theme="dark"] .sb-toast-info .sb-toast-icon { background: rgba(59, 130, 246, 0.2); color: #93c5fd; }

    .sb-toast-progress {
        position: absolute;
        left: 0;
        bottom: 0;
        height: 3px;
        width: 100%;
        transform-origin: left center;
        animation: sbToastProgress 5s linear forwards;
    }
    .sb-toast-success .sb-toast-progress { background: #16a34a; }
    .sb-toast-error .sb-toast-progress { background: #dc2626; }
    .sb-toast-warning .sb-toast-progress { background: #d97706; }
    .sb-toast-info .sb-toast-progress { background: #2563eb; }

    .sb-toast-closing {
        opacity: 0;
        transform: translateX(18px);
        transition: opacity 0.2s ease, transform 0.2s ease;
    }

    @keyframes sbToastIn {
        from { opacity: 0; transform: translateY(-10px) translateX(12px); }
        to { opacity: 1; transform: translateY(0) translateX(0); }
    }
    @keyframes sbToastProgress {
        from { transform: scaleX(1); }
        to { transform: scaleX(0); }
    }
</style>

<!-- Stack Notifikasi Custom Sentosa Bangunan -->
<div id="sb-toast-stack" class="sb-toast-stack d-print-none" aria-live="polite">
    @if(session('success'))
        <div class="sb-toast-card sb-toast-success" data-sb-auto-dismiss="5200" role="alert">
            <span class="sb-toast-icon">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <div class="flex-grow-1 small">
                <div class="fw-bold text-dark">Berhasil</div>
                <div class="text-secondary mt-1">{{ session('success') }}</div>
            </div>
            <button type="button" class="btn-close btn-sm mt-1" onclick="window.sbCloseToast(this.closest('.sb-toast-card'))" aria-label="Tutup"></button>
            <div class="sb-toast-progress"></div>
        </div>
    @endif

    @if(session('error'))
        <div class="sb-toast-card sb-toast-error" data-sb-auto-dismiss="8000" role="alert">
            <span class="sb-toast-icon">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
            </span>
            <div class="flex-grow-1 small">
                <div class="fw-bold text-dark">Gagal / Perhatian</div>
                <div class="text-secondary mt-1">{{ session('error') }}</div>
            </div>
            <button type="button" class="btn-close btn-sm mt-1" onclick="window.sbCloseToast(this.closest('.sb-toast-card'))" aria-label="Tutup"></button>
            <div class="sb-toast-progress" style="animation-duration: 8s;"></div>
        </div>
    @endif

    @if($errors->any())
        <div class="sb-toast-card sb-toast-error" data-sb-auto-dismiss="9000" role="alert">
            <span class="sb-toast-icon">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
            </span>
            <div class="flex-grow-1 small">
                <div class="fw-bold text-dark">Periksa Input Anda</div>
                <ul class="mb-0 ps-3 mt-1 text-secondary">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="btn-close btn-sm mt-1" onclick="window.sbCloseToast(this.closest('.sb-toast-card'))" aria-label="Tutup"></button>
            <div class="sb-toast-progress" style="animation-duration: 9s;"></div>
        </div>
    @endif
</div>

<!-- Modal Konfirmasi Custom Sentosa (Opsi 3: Strip Aksen Atas + Ikon SVG + Sorot Target) -->
<div class="modal fade d-print-none" id="sbConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 430px;">
        <div class="modal-content border-0 shadow-lg overflow-hidden" id="sbConfirmCard" style="border-radius: 14px; border-top: 4px solid #dc2626 !important;">
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span id="sbConfirmBadge" class="badge bg-danger bg-opacity-10 text-danger px-2 py-1 fw-semibold" style="font-size: 0.7rem; letter-spacing: 0.03em;">
                        KONFIRMASI HAPUS
                    </span>
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="d-flex align-items-start gap-3">
                    <div id="sbConfirmIconWrap" class="rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 44px; height: 44px; background: #fee2e2; color: #dc2626;">
                        <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                        </svg>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <h6 class="fw-bold text-dark mb-1" id="sbConfirmTitle">Konfirmasi Hapus Data</h6>
                        <div id="sbConfirmItemName" class="small fw-bold text-danger text-truncate mb-1 d-none"></div>
                        <p class="small text-secondary mb-0" id="sbConfirmMessage">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
                    </div>
                </div>
            </div>
            <div class="bg-light border-top px-4 py-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light border btn-sm px-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger btn-sm px-3 fw-semibold d-inline-flex align-items-center gap-1" id="sbConfirmProceedBtn">
                    <svg id="sbConfirmProceedIcon" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7h6m2 0H7m3-3h4a1 1 0 011 1v2H9V5a1 1 0 011-1z"/>
                    </svg>
                    <span id="sbConfirmProceedText">Ya, Hapus</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Peringatan Form Belum Selesai (Tinggalkan vs Simpan Draft) -->
<style>
    #sbUnsavedModal .sb-unsaved-card {
        border-radius: 18px;
        background-color: var(--sb-surface);
        color: var(--sb-ink);
        border: 1px solid var(--sb-border);
    }
    #sbUnsavedModal .sb-unsaved-icon {
        width: 54px;
        height: 54px;
        border-radius: 14px;
        background-color: #ffedd5;
        color: #c2410c;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 0.85rem;
    }
    html[data-theme="dark"] #sbUnsavedModal .sb-unsaved-icon {
        background-color: rgba(249, 115, 22, 0.18);
        color: #fdba74;
    }
    #sbUnsavedModal .sb-unsaved-eyebrow {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        color: #c2410c;
        text-transform: uppercase;
        margin-bottom: 0.45rem;
    }
    html[data-theme="dark"] #sbUnsavedModal .sb-unsaved-eyebrow {
        color: #fdba74;
    }
    #sbUnsavedModal .sb-unsaved-btn-leave {
        background-color: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
        font-weight: 700;
        border-radius: 10px;
        min-height: 44px;
    }
    #sbUnsavedModal .sb-unsaved-btn-leave:hover {
        background-color: #fee2e2;
        color: #991b1b;
    }
    html[data-theme="dark"] #sbUnsavedModal .sb-unsaved-btn-leave {
        background-color: rgba(220, 38, 38, 0.18);
        border-color: rgba(248, 113, 113, 0.45);
        color: #fca5a5;
    }
    #sbUnsavedModal .sb-unsaved-btn-save {
        background-color: #c2410c;
        border: 1px solid #c2410c;
        color: #ffffff;
        font-weight: 700;
        border-radius: 10px;
        min-height: 44px;
    }
    #sbUnsavedModal .sb-unsaved-btn-save:hover {
        background-color: #9a3412;
        border-color: #9a3412;
        color: #ffffff;
    }
</style>
<div class="modal fade d-print-none" id="sbUnsavedModal" tabindex="-1" aria-labelledby="sbUnsavedTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content sb-unsaved-card shadow-lg overflow-hidden">
            <div class="modal-body p-4 text-center position-relative">
                <button type="button" class="btn-close btn-sm position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Tutup"></button>
                <div class="sb-unsaved-icon" aria-hidden="true">
                    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                    </svg>
                </div>
                <div class="sb-unsaved-eyebrow">FORM BELUM SELESAI</div>
                <h5 class="fw-bold text-dark mb-2" id="sbUnsavedTitle" style="line-height: 1.3;">
                    Apakah ingin meninggalkan menu sebelum penyelesaian?
                </h5>
                <p class="small text-secondary mb-4" style="line-height: 1.55;">
                    Isian pada <strong class="text-dark" id="sbUnsavedFormName">Form ini</strong> belum selesai. Simpan sebagai draft untuk melanjutkannya saat menu ini dibuka kembali.
                </p>
                <div class="row g-2">
                    <div class="col-6">
                        <button type="button" class="btn w-100 sb-unsaved-btn-leave" id="sbUnsavedLeaveBtn">
                            Tinggalkan form
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="button" class="btn w-100 sb-unsaved-btn-save" id="sbUnsavedSaveBtn">
                            Simpan form
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.sbCloseToast = function (el) {
        if (!el || el.dataset.sbClosing === '1') return;
        el.dataset.sbClosing = '1';
        el.classList.add('sb-toast-closing');
        setTimeout(() => el.remove(), 220);
    };

    window.sbPlayChime = function () {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            const now = ctx.currentTime;
            [660, 880].forEach((freq, idx) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + idx * 0.11);
                gain.gain.setValueAtTime(0.06, now + idx * 0.11);
                gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.11 + 0.18);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now + idx * 0.11);
                osc.stop(now + idx * 0.11 + 0.19);
            });
        } catch (e) {}
    };

    window.sbToast = function (message, type = 'info', options = {}) {
        const stack = document.getElementById('sb-toast-stack');
        if (!stack) return;

        const normType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';
        const titles = {
            success: options.title || 'Berhasil',
            error: options.title || 'Perhatian',
            warning: options.title || 'Peringatan',
            info: options.title || 'Informasi',
        };
        const icons = {
            success: '<svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
            error: '<svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>',
            warning: '<svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>',
            info: '<svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>',
        };

        const duration = Number(options.duration || 5200);
        const card = document.createElement('div');
        card.className = `sb-toast-card sb-toast-${normType}`;
        card.setAttribute('role', 'alert');

        const safeAction = options.actionUrl
            ? `<a href="${options.actionUrl}" class="btn btn-dark btn-sm mt-2 py-1 px-2">${options.actionLabel || 'Lihat Detail'}</a>`
            : '';

        card.innerHTML = `
            <span class="sb-toast-icon">${icons[normType]}</span>
            <div class="flex-grow-1 small">
                <div class="fw-bold text-dark"></div>
                <div class="text-secondary mt-1 sb-toast-body-text"></div>
                ${safeAction}
            </div>
            <button type="button" class="btn-close btn-sm mt-1" aria-label="Tutup"></button>
            <div class="sb-toast-progress" style="animation-duration: ${duration}ms;"></div>
        `;
        card.querySelector('.fw-bold').textContent = titles[normType];
        card.querySelector('.sb-toast-body-text').textContent = String(message || '');
        card.querySelector('.btn-close').addEventListener('click', () => window.sbCloseToast(card));

        stack.appendChild(card);
        if (options.chime) window.sbPlayChime();
        setTimeout(() => window.sbCloseToast(card), duration);
    };

    window.sbConfirm = function (message, options = {}) {
        const opts = typeof options === 'string' ? { title: options } : (options || {});
        return new Promise((resolve) => {
            const modalEl = document.getElementById('sbConfirmModal');
            if (!modalEl || !window.bootstrap || !window.bootstrap.Modal) {
                resolve(true);
                return;
            }

            const msgText = String(message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?');
            const isDanger = opts.variant
                ? opts.variant === 'danger'
                : /hapus|batalkan|retur|nonaktif|delete|kosongkan/i.test(msgText);

            const cardEl = document.getElementById('sbConfirmCard');
            const badgeEl = document.getElementById('sbConfirmBadge');
            const iconWrapEl = document.getElementById('sbConfirmIconWrap');
            const titleEl = document.getElementById('sbConfirmTitle');
            const itemNameEl = document.getElementById('sbConfirmItemName');
            const messageEl = document.getElementById('sbConfirmMessage');
            const proceedBtn = document.getElementById('sbConfirmProceedBtn');
            const proceedIcon = document.getElementById('sbConfirmProceedIcon');
            const proceedText = document.getElementById('sbConfirmProceedText');

            if (isDanger) {
                cardEl.style.borderTopColor = '#dc2626';
                badgeEl.className = 'badge bg-danger bg-opacity-10 text-danger px-2 py-1 fw-semibold';
                badgeEl.textContent = opts.badge || 'KONFIRMASI HAPUS';
                iconWrapEl.style.background = '#fee2e2';
                iconWrapEl.style.color = '#dc2626';
                iconWrapEl.innerHTML = '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>';
                titleEl.textContent = opts.title || 'Konfirmasi Hapus Data';
                proceedBtn.className = 'btn btn-danger btn-sm px-3 fw-semibold d-inline-flex align-items-center gap-1';
                proceedIcon.classList.remove('d-none');
                proceedText.textContent = opts.confirmText || 'Ya, Hapus';
            } else {
                cardEl.style.borderTopColor = '#d97706';
                badgeEl.className = 'badge bg-warning bg-opacity-10 text-dark px-2 py-1 fw-semibold';
                badgeEl.textContent = opts.badge || 'KONFIRMASI';
                iconWrapEl.style.background = '#fef3c7';
                iconWrapEl.style.color = '#b45309';
                iconWrapEl.innerHTML = '<svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z"/></svg>';
                titleEl.textContent = opts.title || 'Konfirmasi Tindakan';
                proceedBtn.className = 'btn btn-dark btn-sm px-3 fw-semibold d-inline-flex align-items-center gap-1';
                proceedIcon.classList.add('d-none');
                proceedText.textContent = opts.confirmText || 'Ya, Lanjutkan';
            }

            const itemLabel = (opts.itemName || '').trim();
            if (itemLabel) {
                itemNameEl.textContent = itemLabel;
                itemNameEl.className = 'small fw-bold text-truncate mb-1 ' + (isDanger ? 'text-danger' : 'text-dark');
                itemNameEl.classList.remove('d-none');
            } else {
                itemNameEl.textContent = '';
                itemNameEl.classList.add('d-none');
            }

            messageEl.textContent = msgText;

            const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
            let decided = false;

            const onProceed = () => {
                decided = true;
                cleanup();
                modal.hide();
                resolve(true);
            };
            const onHide = () => {
                if (!decided) {
                    cleanup();
                    resolve(false);
                }
            };
            const cleanup = () => {
                proceedBtn.removeEventListener('click', onProceed);
                modalEl.removeEventListener('hidden.bs.modal', onHide);
            };

            proceedBtn.addEventListener('click', onProceed);
            modalEl.addEventListener('hidden.bs.modal', onHide);
            modal.show();
        });
    };

    // Gantikan alert() bawaan browser dengan toast custom
    window.alert = function (msg) {
        window.sbToast(msg, 'warning', { title: 'Pemberitahuan' });
    };

    // Guard Form Belum Selesai + Simpan Draft (untuk Laporan Harian, Kasir POS, & form penting lainnya)
    (function () {
        let activeGuard = null;
        let bypassUnload = false;

        window.sbRegisterFormGuard = function (config) {
            activeGuard = config || null;
        };

        window.sbClearFormGuardBypass = function () {
            bypassUnload = true;
        };

        window.sbPromptUnsavedDraft = function (onNavigate) {
            if (!activeGuard || typeof activeGuard.isDirty !== 'function' || !activeGuard.isDirty()) {
                onNavigate();
                return;
            }

            const modalEl = document.getElementById('sbUnsavedModal');
            if (!modalEl || !window.bootstrap || !window.bootstrap.Modal) {
                onNavigate();
                return;
            }

            const formNameEl = document.getElementById('sbUnsavedFormName');
            const leaveBtn = document.getElementById('sbUnsavedLeaveBtn');
            const saveBtn = document.getElementById('sbUnsavedSaveBtn');
            if (formNameEl) {
                formNameEl.textContent = activeGuard.label || 'Form ini';
            }

            const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
            const cleanup = () => {
                leaveBtn.removeEventListener('click', onLeave);
                saveBtn.removeEventListener('click', onSave);
                modalEl.removeEventListener('hidden.bs.modal', cleanup);
            };

            const onLeave = () => {
                cleanup();
                bypassUnload = true;
                if (typeof activeGuard.discardDraft === 'function') {
                    activeGuard.discardDraft();
                }
                modal.hide();
                onNavigate();
            };

            const onSave = () => {
                cleanup();
                bypassUnload = true;
                if (typeof activeGuard.saveDraft === 'function') {
                    activeGuard.saveDraft();
                }
                modal.hide();
                onNavigate();
            };

            leaveBtn.addEventListener('click', onLeave);
            saveBtn.addEventListener('click', onSave);
            modalEl.addEventListener('hidden.bs.modal', cleanup);
            modal.show();
        };

        window.sbNavigateWithDraftCheck = function (url) {
            if (!url) return;
            window.sbPromptUnsavedDraft(function () {
                window.location.href = url;
            });
        };

        document.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
            if (!activeGuard || typeof activeGuard.isDirty !== 'function' || !activeGuard.isDirty()) return;

            const anchor = e.target.closest('a[href]');
            if (!anchor) return;
            if (anchor.hasAttribute('data-no-guard') || anchor.hasAttribute('download')) return;
            if (anchor.getAttribute('target') === '_blank') return;
            if (anchor.hasAttribute('data-bs-toggle')) return;

            const rawHref = (anchor.getAttribute('href') || '').trim();
            if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) {
                return;
            }
            if (anchor.href === window.location.href) return;

            e.preventDefault();
            e.stopPropagation();
            const targetUrl = anchor.href;
            window.sbPromptUnsavedDraft(function () {
                window.location.href = targetUrl;
            });
        }, true);

        window.addEventListener('beforeunload', function (e) {
            if (bypassUnload) return;
            if (activeGuard && typeof activeGuard.isDirty === 'function' && activeGuard.isDirty()) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    })();

    document.addEventListener('DOMContentLoaded', function () {
        // Auto-dismiss flash toast bawaan server
        document.querySelectorAll('#sb-toast-stack [data-sb-auto-dismiss]').forEach(function (card) {
            const ms = Number(card.getAttribute('data-sb-auto-dismiss')) || 5200;
            setTimeout(() => window.sbCloseToast(card), ms);
        });

        // Konversi otomatis seluruh form onsubmit="return confirm('...')" ke Modal Konfirmasi Custom Sentosa
        document.querySelectorAll('form[onsubmit]').forEach(function (form) {
            const raw = form.getAttribute('onsubmit') || '';
            const match = raw.match(/confirm\((['"`])([\s\S]*?)\1\)/);
            if (match && match[2]) {
                form.dataset.sbConfirm = match[2];
                form.removeAttribute('onsubmit');
            }
        });

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || !form.dataset.sbConfirm || form.dataset.sbConfirmed === '1') {
                return;
            }
            e.preventDefault();
            e.stopPropagation();

            const methodInput = form.querySelector('input[name="_method"]');
            const isDeleteMethod = methodInput && String(methodInput.value).toUpperCase() === 'DELETE';
            let itemName = form.dataset.sbItem || '';
            if (!itemName) {
                const row = form.closest('tr');
                const rowTitle = row?.querySelector('.fw-bold, .fw-semibold, td');
                if (rowTitle) {
                    const txt = (rowTitle.textContent || '').replace(/\s+/g, ' ').trim();
                    if (txt && txt.length <= 70) {
                        itemName = txt;
                    }
                }
            }

            window.sbConfirm(form.dataset.sbConfirm, {
                variant: form.dataset.sbVariant || (isDeleteMethod ? 'danger' : undefined),
                title: form.dataset.sbTitle || undefined,
                badge: form.dataset.sbBadge || undefined,
                confirmText: form.dataset.sbBtn || undefined,
                itemName: itemName,
            }).then((ok) => {
                if (ok) {
                    form.dataset.sbConfirmed = '1';
                    const btn = form.querySelector('button[type="submit"]');
                    if (btn) {
                        btn.disabled = true;
                        btn.classList.add('opacity-75');
                    }
                    form.submit();
                }
            });
        }, true);
    });
</script>
