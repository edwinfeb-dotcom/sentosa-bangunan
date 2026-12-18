# DESIGN.md - Sentosa Bangunan

## Design Direction & Identity
- **Brand:** Sentosa Bangunan (Sistem Operasional, Pergudangan, Kasir POS, dan Katalog E-Commerce Bahan Bangunan)
- **Direction Source:** Dipilih langsung pada sesi `2026-12-17` (**Opsi 4: Concrete Monochrome & Burnt Copper**, Light & Dark High Contrast)
- **Design Read:** Sistem operasional gudang/kasir dan toko online bahan bangunan untuk staf toko, kasir, gudang, driver, owner, serta pembeli proyek/rumah tangga, dengan bahasa visual tegas monokrom semen bersih, kontras maksimal angka Rupiah, dan 1 aksen Burnt Copper.
- **Dial:** `ENERGY 1 / RHYTHM 2 / MOTION 1`
  - **ENERGY 1:** Tenang dan presisi agar layar kerja gudang/kasir nyaman ditatap berjam-jam tanpa silau atau warna mencolok berlebihan.
  - **RHYTHM 2:** Konsisten pada pola kartu/tabel kerja ERP, namun memberi pemisahan ritme visual yang jelas pada katalog E-Commerce (hero informasi + grid katalog + laci keranjang).
  - **MOTION 1:** Fokus pada respons hover, fokus keyboard, dan transisi fungsional laci/notifikasi; tanpa animasi berulang (*infinite pulse/loop*) yang mengganggu kerja kasir.

## Color System (Concrete Monochrome & Burnt Copper)
Semua warna dibatasi maksimal 2 warna inti netral/gelap, 1 warna aksen tunggal, plus warna status fungsional murni.

| Token | Mode Terang | Mode Gelap | Peran & Alasan Pemilihan (R-31) |
|---|---|---|---|
| `--sb-canvas` | `#EAECEF` | `#09090B` | Latar kanvas Concrete Light / Zinc Black agar permukaan kartu terpisah tegas |
| `--sb-surface` | `#FFFFFF` | `#18181B` | Permukaan kartu, modal, dan tabel untuk keterbacaan angka Rupiah maksimal |
| `--sb-card-header` | `#E4E4E7` | `#27272A` | Latar header/footer kartu agar bingkai komponen terlihat jelas |
| `--sb-surface-muted` | `#DCDCE0` | `#2A2A2F` | Latar header tabel & panel ringkasan sekunder monokrom |
| `--sb-nav-dark` | `#18181B` | `#000000` | Panel sidebar ERP, navbar, & footer etalase Jet Zinc / Hitam sebagai jangkar kontras |
| `--sb-border` | `#D4D4D8` | `#3F3F46` | Garis pemisah kartu dan tabel 1px agar hierarki tajam |
| `--sb-border-strong` | `#A1A1AA` | `#71717A` | Garis batas input form dan header agar field terbaca jelas |
| `--sb-ink` | `#09090B` | `#FAFAFA` | Teks utama Zinc Ink & bar total kasir kontras tinggi |
| `--sb-ink-secondary` | `#27272A` | `#E4E4E7` | Label sekunder & subtitle memenuhi WCAG AA (>= 4.5:1) |
| `--sb-ink-muted` | `#52525B` | `#D4D4D8` | Label kategori bagian & keterangan bantu yang tetap terbaca jelas |
| `--sb-accent` | `#C2410C` | `#C2410C` | Aksen tunggal Burnt Copper untuk tombol aksi utama (kontras 5.18:1 vs teks putih) |
| `--sb-accent-text` | `#9A3412` | `#FDBA74` | Teks & ikon aksen yang tetap kontras tinggi di masing-masing tema |
| `--sb-accent-soft` | `#FFEDD5` | `rgba(249, 115, 22, 0.18)` | Latar halus penanda item terpilih (dengan border `--sb-accent-border`) |

### Functional Status Palette (Khusus Indikator Status Nyata)
- **Aman / Lunas / Aktif:** Pine Green `#15803D`
- **Peringatan / Stok Menipis / Menunggu Verifikasi:** Amber `#B45309`
- **Stok Habis / Batal / Bon Jatuh Tempo:** Brick Red `#B91C1C`
- **Informasi Pengiriman / Netral Teknis:** Steel Blue `#0369A1`

## Typography & Numeric Precision
- **Font Family:** `Plus Jakarta Sans` (dibundel lokal via `@fontsource/plus-jakarta-sans` agar cepat dan konsisten saat offline/LAN toko).
- **Numeric Precision:** Semua nominal Rupiah, stok barang, jam live, dan kode invoice wajib memakai `font-variant-numeric: tabular-nums` agar kolom angka sejajar rapi saat dipindai mata.

## Component, Surface & Accessibility Rules
1. **Radius Scale (R-11):** Badge `6px`, input/button/sidebar link `8px`, kartu `12px`, modal/drawer `14px`. Tidak mengubah semua elemen menjadi kapsul/pill.
2. **Elevation & Blur Caps (R-10, R-12):** Kartu memakai border 1px datar; bayangan lembut hanya untuk hover kartu interaktif, modal, dan floating cart button. `backdrop-filter` dibatasi hanya pada topbar/navbar lengket dan checkout bar mobile.
3. **Interactive & Keyboard Standards (R-03, R-32, R-39):**
   - Semua kontrol interaktif aktif wajib menampilkan `cursor: pointer`, kontrol nonaktif `cursor: not-allowed`.
   - Navigasi keyboard (`Tab`, `Enter`, `Escape` untuk modal/drawer) wajib menampilkan `:focus-visible` ring warna aksen (`#C2410C`).
   - Tombol ikon wajib punya `aria-label`, gambar produk punya `alt` & dimensi/rasio tetap agar tidak menggeser tata letak, serta menghormati `prefers-reduced-motion: reduce`.
4. **Functional Integrity (C-2, R-24, R-26):** Tidak ada tautan menu mati atau tombol dekoratif tanpa aksi; setiap halaman data menyediakan kondisi kosong (*empty state*), proses kirim (*loading*), dan pesan gagal (*error state*) yang jelas.
