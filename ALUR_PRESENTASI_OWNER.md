# Alur Presentasi, Penjelasan Tiap Menu & Panduan Klik (Demo ke Owner)

Dokumen ini lengkap memuat **3 hal untuk setiap menu (30 menu)**:
1. **Fungsi & Isi Menu Ini:** Penjelasan rinci guna menu dan fungsi tiap tombol/bagian di dalamnya (kalau Owner bertanya detail salah satu tombol, Anda langsung siap jawab).
2. **Yang Harus Anda Klik:** Urutan klik persis saat demo.
3. **Skrip Kalimat ke Owner:** Kalimat siap ucap saat menjelaskan di depan Owner.

*(Panduan latihan klik sendiri: [PANDUAN_UJI_COBA_SEMUA_MENU.md](file:///c:/laragon/www/sentosa-bangunan/PANDUAN_UJI_COBA_SEMUA_MENU.md) • Referensi sistem umum: [MANUAL_BOOK.md](file:///c:/laragon/www/sentosa-bangunan/MANUAL_BOOK.md))*

---

## Persiapan 2 Menit Sebelum Presentasi

1. Pastikan **MySQL di Laragon** sudah **Start**.
2. Buka Terminal Laragon di `c:\laragon\www\sentosa-bangunan` lalu jalankan:
   ```bash
   php artisan serve --host=127.0.0.1 --port=8001
   ```
3. Buka **2 jendela browser**:
   - **Browser Utama:** `http://127.0.0.1:8001/login`
   - **Browser Incognito:** `http://127.0.0.1:8001/katalog` *(untuk simulasi HP pelanggan scan QR tanpa keluar dari akun Owner)*.

---

## BABAK 1 — Pembukaan, Dashboard & Kontrol Target Owner

### 1. Halaman Login (`/login`)
- **Fungsi & Isi Menu Ini:** Gerbang keamanan sistem untuk 6 peran internal (`Owner`, `Admin`, `Kasir`, `Gudang`, `Driver`, `Karyawan`). Setiap role punya tampilan menu yang berbeda otomatis sesuai tugasnya.
- **Yang Harus Anda Klik:** Tunjukkan logo Sentosa Bangunan dan panel info portal internal, lalu login sebagai `owner@sentosa.test` (password: `password`).
- **Skrip Kalimat ke Owner:**
  > *"Ini gerbang masuk internal Sentosa Bangunan. Setiap staf punya akun masing-masing supaya jelas siapa input transaksi apa dan menu keuangan Owner aman tidak terbuka di akun kasir atau gudang."*

### 2. Menu `Dashboard` (`/dashboard`) *(Sidebar: Utama & Strategi → Dashboard)*
- **Fungsi & Isi Menu Ini:** Ringkasan kondisi toko *real-time* dalam satu layar — menampilkan omzet hari ini, perkiraan laba kotor, grafik tren penjualan, daftar produk stok menipis/habis, ringkasan bon/pesanan online baru, serta tombol cepat **Buka POS** di topbar. *(Catatan: Dashboard tampil beda jika dibuka akun Kasir, Gudang, Driver, atau Karyawan.)*
- **Yang Harus Anda Klik:** Arahkan kursor ke kartu statistik atas, grafik penjualan, dan peringatan stok kritis.
- **Skrip Kalimat ke Owner:**
  > *"Begitu Bapak buka sistem dari laptop atau HP, langsung kelihatan denyut nadi toko hari ini: uang masuk berapa, laba berapa, barang apa yang hampir habis, dan ada pesanan online baru atau tidak."*

### 3. Menu `Strategi & Target` (`/setting/targets`) *(Sidebar: Utama & Strategi → Strategi & Target)*
- **Fungsi & Isi Menu Ini:** Khusus `Owner` dan `Admin` untuk merencanakan target bulanan. Berisi input **Bulan/Tahun**, **Target Omzet**, **Target Laba Kotor (Profit)**, **Plafon Biaya Operasional**, **Hari Kerja**, **Kategori Fokus**, dan **Catatan Rencana Strategi**. Di bawahnya ada panel otomatis **Simulasi Pace Harian** (sisa target dibagi sisa hari kerja) serta **Top 5 Barang Terlaris vs Mengendap**.
- **Yang Harus Anda Klik:** Klik `Strategi & Target` → tunjukkan form target bulanan, angka pace harian, dan daftar 5 produk terlaris vs barang yang tidak bergerak.
- **Skrip Kalimat ke Owner:**
  > *"Di sini Bapak bisa pasang target omzet dan batas biaya bulanan. Sistem otomatis menghitung toko harus jual minimal berapa per hari untuk mengejar target, sekaligus memberitahu barang mana yang paling laris dan barang mana yang stoknya mengendap tidak laku."*

---

## BABAK 2 — Master Data, Import Excel Makro & Pelanggan Bon

### 4. Menu `Kategori` (`/master/categories`) *(Sidebar: Master Data → Kategori)*
- **Fungsi & Isi Menu Ini:** Mengelola kelompok barang (seperti Material Dasar, Cat & Keramik, Pemipaan, Paku & Baut, Kelistrikan). Kategori dipakai untuk filter di layar Kasir POS, Katalog Pembeli, dan pengelompokan Laporan Penjualan.
- **Yang Harus Anda Klik:** Klik `Kategori` → tunjukkan daftar kategori serta tombol tambah/edit kategori.
- **Skrip Kalimat ke Owner:**
  > *"Semua barang dikelompokkan per kategori seperti struktur kategori toko Bapak. Fungsinya supaya kasir cari barang lebih cepat dan laporan omzet bisa dipecah per jenis kategori."*

### 5. Menu `Produk` (`/master/products`) *(Sidebar: Master Data → Produk)*
- **Fungsi & Isi Menu Ini:** Pusat seluruh data barang toko beserta harga & stoknya. Fitur di dalamnya:
  - **Filter & Cari:** cari by nama/barcode, saring per Kategori, Supplier, atau **Kondisi Stok** (`Stok Kritis` / `Stok Habis`).
  - **Tambah / Edit Produk:** atur satuan utama (misal `Sak`) sekaligus **satuan eceran** (misal `Kg` dengan rasio & harga ecer terpisah), harga modal/beli, harga jual, kode margin (`K5`, `K20`, dll), lokasi gudang/rak, stok minimum/maksimum, serta foto barang.
  - **`Cetak Label`:** mencetak stiker barcode untuk ditempel di rak atau kemasan barang.
  - **`Export Excel`:** mengunduh seluruh database produk ke file **`.xlsx` rapi** (berborder, format ribuan angka siap hitung, freeze header).
  - **`Import Excel` (2 Tab):**
    - *Tab 1 (`Auto-Deteksi / Template Cepat`):* otomatis membaca template 19 kolom Owner, file **`.xlsm` Makro Owner** (`UPDATE HARGA BARANG`), maupun header custom umum (`SKU`, `Nama Item`, `Modal`, `Harga Toko`, `Qty`).
    - *Tab 2 (`Mapping Kolom Bebas`):* untuk file Excel/Makro `.xlsm` buatan sendiri yang judul sheet, baris header, atau nama kolomnya bebas tanpa harus ikut template. Tinggal klik **`Analisa Isi & Kolom Excel`**, pilih sheet & baris header, pasangkan kolom, lihat pratinjau 5 baris, lalu import.
  - **`Import Gambar (Excel)`:** bisa upload Excel yang ada fotonya di sel kolom I, atau langsung pilih puluhan/ratusan file foto PNG/JPG sekaligus (nama file sesuai kode/nama produk).
- **Yang Harus Anda Klik:**
  1. Tunjukkan kotak pencarian & filter Kondisi Stok.
  2. Klik **`Cetak Label`** sebentar untuk tunjukkan stiker barcode.
  3. Klik **`Export Excel`** untuk tunjukkan hasil `.xlsx` rapi.
  4. Klik **`Import Excel`** → tunjukkan **Tab 1** lalu pindah ke **Tab 2 (`Mapping Kolom Bebas`)**.
- **Skrip Kalimat ke Owner:**
  > *"Semua daftar harga barang di Excel atau file makro `.xlsm` Bapak bisa masuk sekaligus tanpa input manual satu-satu. Kalau nanti Bapak punya file Excel baru yang susunan kolomnya beda dari template, tinggal pakai **Mapping Kolom Bebas**, langsung terpetakan dan masuk. Bisa jual grosir sekaligus eceran, cetak label rak, dan export-nya keluar rapi berbentuk `.xlsx`."*

### 6. Menu `Supplier` (`/master/suppliers`) *(Sidebar: Master Data → Supplier)*
- **Fungsi & Isi Menu Ini:** Khusus `Owner`, `Admin`, dan `Gudang`. Menyimpan data distributor/pemasok (nama, nomor telepon, alamat) serta halaman **Detail Supplier** yang merekam seluruh riwayat Purchase Order (PO) dan sisa hutang Nota Supplier ke pemasok tersebut.
- **Yang Harus Anda Klik:** Klik `Supplier` → klik Detail pada salah satu supplier.
- **Skrip Kalimat ke Owner:**
  > *"Data semua pemasok tersimpan di sini, lengkap dengan riwayat kita pernah PO apa saja dan masih ada hutang nota berapa ke supplier tersebut."*

### 7. Menu `Pelanggan` (`/master/customers`) *(Sidebar: Master Data → Pelanggan)*
- **Fungsi & Isi Menu Ini:** Mengelola pelanggan reguler, toko langganan, maupun kontraktor. Bagian pentingnya:
  - **Kartu KPI Atas:** `Total Deposit Pelanggan` (uang titipan pelanggan di toko) & `Total Sisa Bon` (total piutang yang belum dibayar pelanggan).
  - **Filter `Punya Sisa Bon`:** menyaring cepat siapa saja pelanggan yang masih punya hutang.
  - **`Import Excel (Bon Pelanggan)`:** impor daftar pelanggan, saldo deposit, dan sisa bon lama dari Excel/Makro Owner.
  - **`Top Up Deposit`:** mencatat uang muka/deposit yang dititipkan pelanggan (otomatis masuk Buku Kas).
  - **Detail Pelanggan (ikon mata) → `Catat / Lunasi Bon`:** tempat kasir/admin mencatat **Pelunasan / Bayar Bon (Masuk Kas)** saat pelanggan datang membayar besoknya (bisa dicicil atau langsung lunas), maupun menambah catatan bon manual.
  - **`Follow-Up WA`:** membuka WhatsApp dengan teks tagihan bon yang sudah terisi nominal sisa hutangnya.
- **Yang Harus Anda Klik:** Klik `Pelanggan` → tunjukkan kartu `Total Sisa Bon` → aktifkan filter `Punya Sisa Bon` → tunjukkan tombol `Follow-Up WA` dan masuk ke Detail (ikon mata) → tunjukkan tombol `Catat / Lunasi Bon` & `Top Up Deposit`.
- **Skrip Kalimat ke Owner:**
  > *"Ini buku hutang dan deposit pelanggan versi digital. Tidak perlu cari buku catatan bon lagi. Begitu pelanggan datang bayar bon besoknya, klik Detail → **Catat / Lunasi Bon**, sisa hutangnya berkurang/lunas dan uangnya langsung masuk ke Buku Kas hari itu juga. Mau menagih tinggal klik **Follow-Up WA**."*

---

## BABAK 3 — Operasional Kasir (Mode Fullscreen), Printer Thermal & Pesanan Online

### 8. Menu `Kasir (POS)` (`/kasir/sesi` → `/kasir`) *(Sidebar: Kasir & Toko Online → Kasir (POS))*
- **Fungsi & Isi Menu Ini:** Terminal transaksi harian di meja kasir. Terdiri dari 3 layar:
  1. **Layar Buka Sesi (`/kasir/sesi`):** kasir mengisi **Saldo Awal (Rp)** uang receh/modal di laci + tombol cepat nominal (`Rp 0` s/d `500rb`) + switch **`Mulai dalam Mode Fullscreen Kasir`** (aktif default).
  2. **Layar Terminal POS (`/kasir`):**
     - **Header Fullscreen Kasir (`.pos-kiosk-topbar`):** menghilangkan menu samping ERP supaya kasir fokus & layar luas (`100vh`). Memuat tombol **`Buka Laci`** (buka laci uang RJ-11 kapan saja), **`Printer`** (hubungkan printer USB/Bluetooth sekali klik), **`Struk Shift`** (lihat daftar struk pada shift berjalan), **`Layar Penuh`** (F11 tingkat browser), **`Sidebar`** (munculkan sidebar lagi tanpa keluar POS), **`Kembali ke Sistem`** (kembali ke Dashboard **tanpa menutup shift laci**), dan **`Tutup Kasir`** (rekonsiliasi hitung uang fisik laci vs hitungan sistem).
     - **Panel Kiri (Produk):** pencarian cepat / scan barcode (tekan **`F2`**) dan filter kategori pills.
     - **Panel Kanan (Keranjang & Bayar):** bisa ubah qty, pilih satuan utama vs **satuan eceran**, pilih Pelanggan (untuk poin, deposit, atau bon), Diskon Karyawan, **`Potongan / Diskon Manual (Rp)` + `Catatan Diskon`**, serta **5 Metode Bayar**: `Tunai (Cash)`, `Transfer Bank`, `Potong Saldo Deposit`, **`Bon / Piutang Pelanggan`**, dan `Potong Gaji`.
  3. **Layar Struk (`/kasir/struk/{id}`):** menampilkan nota transaksi plus panel **Printer Thermal (`58mm`/`80mm`)**:
     - **`Cetak Thermal 1-Klik` (+ `& Buka Laci`):** cetak diam-diam tanpa pop-up dialog browser & otomatis membuka laci uang untuk transaksi Tunai.
     - **`Buka Laci Uang`**, **`Preview Teks`** (intip format 32/42 kolom sebelum cetak), **`Hubungkan`**, dan cadangan **`Dialog Browser / PDF`**.
     - **`Batalkan / Retur Struk Ini`:** membatalkan transaksi yang salah/retur sehingga **stok barang & kas/deposit/bon kembali otomatis** tanpa hapus jejak.
- **Yang Harus Anda Klik (Demo Langsung):**
  1. Klik `Kasir (POS)` → klik **`200rb`** → pastikan switch **`Mulai dalam Mode Fullscreen Kasir`** menyala → klik **`Buka Kasir & Masuk Fullscreen`**.
  2. Tunjukkan tampilan fullscreen tanpa sidebar, tekan **`F2`**, pilih 1 barang → pilih `Tunai (Cash)` → klik **`Proses & Cetak Struk`**.
  3. Di halaman Struk, klik **`Preview Teks`** untuk memperlihatkan kerapian struk thermal, lalu tunjukkan tombol **`Cetak Thermal 1-Klik`**.
  4. Klik **`Kembali ke POS`** → tambah 1 barang → pilih Pelanggan → pilih **`Bon / Piutang Pelanggan`** → proses struk → klik **`Kembali ke Sistem`** → buka `Pelanggan` → Detail → **`Catat / Lunasi Bon`** → simulasikan pelunasan masuk kas.
  5. Kembali ke `Kasir (POS)` → klik **`Tutup Kasir`** untuk menunjukkan hitung selisih uang laci.
- **Skrip Kalimat ke Owner:**
  > *"Kasir dibuat punya **Mode Fullscreen khusus** supaya layarnya lega dan kasir tidak bingung lihat menu admin. Scan barcode tekan `F2`, bisa jual sak maupun eceran, bisa potong deposit atau **ngebon**. Cetak struk pakai **Thermal 1-Klik tanpa pop-up** dan **laci uang otomatis kebuka** untuk pembayaran tunai. Akhir shift kasir tutup laci, sistem hitung uang seharusnya berapa vs uang fisik ada selisih atau tidak."*

### 9. Menu `QR Web Pelanggan` (`/qr-katalog`) & Katalog Publik (`/katalog`)
- **Fungsi & Isi Menu Ini:**
  - **`/qr-katalog`:** menghasilkan **QR Code resmi toko** berbentuk poster siap cetak & tempel di meja kasir / brosur.
  - **`/katalog` (Sisi Pembeli):** halaman toko online publik — pelanggan yang scan QR **langsung masuk ke daftar produk, harga, & ketersediaan stok terkini** tanpa wajib login, bisa masukkan barang ke keranjang, checkout (`/katalog/checkout`), melihat rekening bank aktif toko bila pilih transfer, dan melacak progres pesanannya di **`/lacak-pesanan`**.
- **Yang Harus Anda Klik:**
  1. Di tab Owner, klik **`QR Web Pelanggan`**.
  2. Pindah ke **tab Incognito (`/katalog`)**: klik 1 barang → masuk keranjang → Checkout → isi nama & no WA → kirim pesanan → salin kode pesanan dan cek di **`/lacak-pesanan`**.
- **Skrip Kalimat ke Owner:**
  > *"Pembeli yang scan QR ini dari HP langsung masuk ke katalog harga & stok toko — tidak perlu download aplikasi. Mereka bisa langsung pesan dari rumah atau saat antre di toko, lalu cek sendiri status pesanannya lagi dikemas atau sedang diantar."*

### 10. Menu `Pesanan Online` (`/public-orders`) *(Sidebar: Kasir & Toko Online → Pesanan Online)*
- **Fungsi & Isi Menu Ini:** Kotak masuk seluruh pesanan dari Katalog Publik `/katalog`. Dilengkapi badge angka otomatis & **notifikasi suara/toast kustom** tiap 20 detik bila ada order baru masuk. Tiap baris pesanan punya aksi: **Detail (Mata)**, **Cetak Nota Pesanan (Printer)**, **`WA`** (chat otomatis ke pembeli), **Tugaskan Armada (Truk)**, alur status **`Kemas` → `Kirim` → `Selesai`**, serta tombol **`X`** (batalkan pesanan). *(Saat selesai/lunas, stok otomatis terpotong dan uang masuk laporan.)*
- **Yang Harus Anda Klik:** Kembali ke tab Owner → klik **`Pesanan Online`** → tunjukkan pesanan uji coba dari babak sebelumnya → klik **Detail**, **WA**, lalu klik **`Kemas`** → **`Kirim`** → **`Selesai`**.
- **Skrip Kalimat ke Owner:**
  > *"Setiap pesanan dari QR Katalog langsung bunyi notifikasinya di layar kasir. Kasir tinggal cetak nota untuk disiapkan gudang, kirim info ke WA pembeli sekali klik, tugaskan truk pengiriman kalau diantar, dan ubah status sampai Selesai."*

---

## BABAK 4 — Gudang, Pembelian & Kontrol Stok

### 11. Menu `Purchase Order` (`/inventory/po`) *(Sidebar: Gudang & Pembelian → Purchase Order)*
- **Fungsi & Isi Menu Ini:** Mencatat pemesanan barang (kulakan) ke supplier. Fitur di dalamnya: **`Buat PO Baru`**, **`Print PO`** (surat pesanan ke supplier), **`Edit PO`**, **`Batalkan PO`**, dan 2 cara terima barang: **`Terima Penuh`** (datang semua sekaligus) atau lewat `Detail` → **`Terima Parsial`** (misal pesan 100 sak, baru dikirim truk pertama 40 sak). Barang yang diterima langsung menambah stok gudang dan bisa membentuk Nota Supplier.
- **Yang Harus Anda Klik:** Klik `Purchase Order` → tunjukkan `Buat PO Baru`, `Print PO`, dan `Detail` (form terima parsial).
- **Skrip Kalimat ke Owner:**
  > *"Waktu belanja stok ke distributor, PO-nya dibuat dari sini. Kalau pengiriman datang bertahap bisa diterima parsial dulu sesuai surat jalan yang datang, jadi stok gudang tidak pernah tercatat dobel atau kelebihan."*

### 12. Menu `Nota Supplier (Bon)` (`/inventory/invoices`) *(Sidebar: Gudang & Pembelian → Nota Supplier (Bon))*
- **Fungsi & Isi Menu Ini:** Mengelola seluruh tagihan/bon hutang toko ke supplier (baik yang otomatis muncul dari PO maupun dicatat lewat **`Catat Nota Manual`**). Bisa disaring berdasarkan status (`Belum Bayar`, `Sebagian`, `Lunas`) dan dilunasi bertahap lewat tombol **`Bayar`** (memilih dompet/rekening toko pembayar).
- **Yang Harus Anda Klik:** Klik `Nota Supplier (Bon)` → tunjukkan filter status, tombol `Catat Nota Manual`, dan tombol `Bayar`.
- **Skrip Kalimat ke Owner:**
  > *"Bapak selalu tahu toko masih punya tagihan tempo ke supplier mana saja dan berapa sisanya. Begitu dibayar lewat tombol **Bayar**, status nota otomatis lunas dan saldo rekening toko langsung terpotong."*

### 13. Menu `Retur Supplier` (`/inventory/returns`) *(Sidebar: Gudang & Pembelian → Retur Supplier)*
- **Fungsi & Isi Menu Ini:** Mencatat pengembalian barang rusak/salah kirim ke supplier supaya stok gudang berkurang resmi dengan keterangan retur yang jelas.
- **Yang Harus Anda Klik:** Klik `Retur Supplier` → tunjukkan form catat retur & daftar riwayat retur.
- **Skrip Kalimat ke Owner:**
  > *"Barang rusak atau salah kirim yang dipulangkan ke pabrik dicatat di sini supaya pengurangan stoknya tercatat sah di kartu stok."*

### 14. Menu `Kartu Stok & Opname` (`/inventory/stock-mutations`) *(Sidebar: Gudang & Pembelian → Kartu Stok & Opname)*
- **Fungsi & Isi Menu Ini:** Buku besar mutasi keluar-masuk seluruh barang (setiap penjualan kasir, void struk, terima PO, pesanan online, ambil material proyek, retur, dan opname terekam otomatis beserta jam, petugas, stok sebelum & stok sesudah). Memiliki 3 tombol aksi penting: **`Input Stock Opname`** (koreksi 1 produk), **`Opname Massal`** (input stok fisik banyak barang sekaligus dalam 1 tabel), dan **`Export Kartu Stok`** (file `.xlsx` rapi).
- **Yang Harus Anda Klik:** Klik `Kartu Stok & Opname` → tunjukkan histori masuk/keluar otomatis → buka sebentar `Opname Massal` → tunjukkan tombol `Export Kartu Stok`.
- **Skrip Kalimat ke Owner:**
  > *"Ini CCTV-nya stok gudang. Setiap perubahan jumlah barang kelihatan siapa yang mengubah, jam berapa, dari transaksi nomor berapa. Kalau akhir bulan gudang cek fisik, tinggal buka **Opname Massal** untuk menyamakan stok sistem dan stok gudang."*

---

## BABAK 5 — Keuangan & Laporan Usaha

### 15. Menu `Dompet & Kas` (`/finance/wallets`) *(Sidebar: Keuangan → Dompet & Kas)*
- **Fungsi & Isi Menu Ini:** Khusus `Owner` dan `Admin`. Mengelola semua kantong uang toko (misal *Kas Laci Kasir*, *Brankas Toko*, *Bank BCA*, *Bank Kalbar*, *QRIS/E-Wallet*) beserta saldo akhirnya secara real-time, serta fitur **Transfer Antar Dompet** (misal setor uang tunai laci ke rekening bank).
- **Yang Harus Anda Klik:** Klik `Dompet & Kas` → tunjukkan saldo masing-masing dompet & form Transfer Antar Dompet.
- **Skrip Kalimat ke Owner:**
  > *"Uang tunai di toko dan uang di rekening bank terpisah saldonya di sini. Kalau kasir setor tunai ke bank, catat sebagai **Transfer Antar Dompet** supaya saldo bank naik dan kas laci turun dengan rapi."*

### 16. Menu `Buku Kas` (`/finance/cash-ledger`) *(Sidebar: Keuangan → Buku Kas)*
- **Fungsi & Isi Menu Ini:** Jurnal seluruh uang masuk & keluar di semua dompet (otomatis terisi dari penjualan POS, pelunasan bon, top-up deposit, bayar nota supplier, bayar gaji) ditambah tombol **`Catat Kas Baru`** untuk biaya operasional harian (listrik, BBM, makan, ATK, dll). Dilengkapi cetak dan **`Export Excel (.xlsx)`** lengkap dengan total netto.
- **Yang Harus Anda Klik:** Klik `Buku Kas` → tunjukkan mutasi otomatis & tombol `Catat Kas Baru` + `Export Excel (.xlsx)`.
- **Skrip Kalimat ke Owner:**
  > *"Semua uang masuk dan keluar harian tercatat kronologis seperti buku kas tulis, tapi otomatis tanpa salah jumlah."*

### 17. Menu `Laporan Arus Kas` (`/finance/cash-flow`) *(Sidebar: Keuangan → Laporan Arus Kas)*
- **Fungsi & Isi Menu Ini:** Khusus `Owner` dan `Admin`. Meringkas total arus kas masuk, arus kas keluar, dan selisih kas bersih (*net cash flow*) dalam rentang tanggal tertentu serta rekap per kategori pemasukan/pengeluaran.
- **Yang Harus Anda Klik:** Klik `Laporan Arus Kas` → tunjukkan filter tanggal & ringkasan kas masuk vs keluar.
- **Skrip Kalimat ke Owner:**
  > *"Dalam periode tertentu — seminggu atau sebulan — Bapak bisa langsung lihat total uang yang masuk dibanding total uang yang keluar."*

### 18. Menu `Laporan Penjualan` (`/reports/sales`) *(Sidebar: Utama & Strategi → Laporan Penjualan)*
- **Fungsi & Isi Menu Ini:** Laporan detail omzet penjualan berdasarkan rentang tanggal & kategori barang. Menampilkan Qty Terjual, **Omzet (Rp)**, **HPP Modal (Rp)** (dihitung akurat baik grosir maupun eceran), **Laba Kotor (Rp)**, **Margin (%)**, ringkasan per kategori, per metode bayar, dan omzet online. Tersedia **`Export Excel (.xlsx)`** rapi dengan total otomatis dan **`Cetak Laporan`**.
- **Yang Harus Anda Klik:** Klik `Laporan Penjualan` → tunjukkan kolom Omzet, HPP, Laba Kotor, Margin %, dan tombol `Export Excel (.xlsx)`.
- **Skrip Kalimat ke Owner:**
  > *"Di laporan ini bukan cuma omzet yang kelihatan, tapi langsung dihitung modal HPP dan laba bersih kotormnya per produk — walaupun barang tersebut dijual eceran."*

### 19. Menu `Laporan Harian` (`/daily-reports`) *(Sidebar: Utama & Strategi → Laporan Harian)*
- **Fungsi & Isi Menu Ini:** Menggantikan form laporan harian kertas/Excel 8 sheet. Berisi **Wizard 8 Langkah** (piket, rekap kasir uang kecil/besar/transfer dengan tombol **`Isi Otomatis dari POS`**, barang datang, cek aset, absensi, ceklis operasional, dan catatan tutup toko) yang menghasilkan **kode verifikasi 8 karakter**. Owner/Admin bisa klik **`Verifikasi`** sebagai tanda laporan harian disahkan, dan semua rekap bisa diekspor ke `.xlsx`.
- **Yang Harus Anda Klik:** Klik `Laporan Harian` → buka form buat laporan (`/daily-reports/create`) → tunjukkan tombol **`Isi Otomatis dari POS`** di langkah 2 → kembali ke daftar dan tunjukkan tombol **`Verifikasi`**.
- **Skrip Kalimat ke Owner:**
  > *"Staf tutup toko tinggal isi laporan harian 8 langkah ini — angka uang kasir tinggal klik `Isi Otomatis dari POS` biar tidak salah ketik. Selesai diisi, Bapak tinggal klik **Verifikasi** tanda sudah diperiksa."*

---

## BABAK 6 — SDM, Absensi QR & Penggajian Otomatis

### 20. Menu `Data Karyawan` (`/hr/employees`) *(Sidebar: SDM & Payroll → Data Karyawan)*
- **Fungsi & Isi Menu Ini:** Khusus `Owner` dan `Admin`. Mengelola profil staf (nama, jabatan/role, no HP, gaji harian, tanggal masuk, status `aktif` / `training` / `nonaktif`) serta tombol **`Import Excel`** (bisa membaca sheet `MANAGEMENT` dari Excel `.xlsm` milik Owner beserta saldo kasbon karyawan yang masih aktif).
- **Yang Harus Anda Klik:** Klik `Data Karyawan` → tunjukkan tabel daftar karyawan & tombol Import Excel.
- **Skrip Kalimat ke Owner:**
  > *"Data seluruh pegawai dan status kerja atau kasbon lamanya bisa langsung masuk dari Excel dan dikelola di sini."*

### 21. Menu `Absensi & Scan QR` (`/hr/attendance`) *(Sidebar: SDM & Payroll → Absensi & Scan QR)*
- **Fungsi & Isi Menu Ini:** Mengelola kehadiran harian staff. Karyawan/Kasir/Gudang/Driver bisa **`Clock In` / `Clock Out`** atau **Scan QR** langsung dari halaman ini. Owner/Admin memiliki kontrol penuh:
  - **`Buka Kiosk QR`:** menampilkan QR Code besar berisi mode **`POSTER QR PERMANEN`** (untuk dicetak & ditempel di dinding toko) maupun **`QR Harian`** (ganti kode setiap hari).
  - **Ubah Status Manual & `Sync Alpha`:** menandai karyawan Sakit/Izin, dan menandai otomatis karyawan yang tidak masuk tanpa keterangan menjadi **Alpha / Bolos**.
  - **`Export Bulanan`:** mengunduh rekap absensi bulanan (Hadir, Izin, Sakit, Alpha, Lembur, Gaji Full) ke `.xlsx` rapi.
- **Yang Harus Anda Klik:** Klik `Absensi & Scan QR` → klik **`Buka Kiosk QR`** untuk tunjukkan Poster QR Permanen & Harian → kembali dan tunjukkan **`Sync Alpha`** + **`Export Bulanan`**.
- **Skrip Kalimat ke Owner:**
  > *"Poster QR ini tinggal dicetak dan ditempel di toko. Karyawan datang dan pulang tinggal scan pakai akun HP masing-masing. Yang tidak hadir tanpa izin tinggal klik **Sync Alpha**, otomatis masuk hitungan potongan gaji."*

### 22. Menu `Payroll & Bonus` (`/hr/payroll`) *(Sidebar: SDM & Payroll → Payroll & Bonus)*
- **Fungsi & Isi Menu Ini:** Khusus `Owner` dan `Admin`. Menghitung penggajian karyawan bulanan secara otomatis:
  - **`Atur Gaji Full & Potongan Bolos`:** set gaji pokok bulanan & nominal potongan per 1 hari Alpha.
  - **`Generate Gaji Bulanan`:** otomatis merekap hadir/alpha, menghitung gaji bersih setelah dikurangi potongan Alpha DAN **potongan kasbon/belanja karyawan dari POS** (`Potong Gaji`).
  - **`Bonus`:** tambah bonus atau lembur tambahan per karyawan.
  - **`Bayar`:** menandai gaji sudah dibayarkan dan otomatis mencatat pengeluaran ke **Buku Kas** dompet yang dipilih.
  - **`Slip Gaji` & `Export Excel (.xlsx)`:** mencetak slip gaji resmi berlogo toko dan mengunduh rekap payroll bulanan rapi ke Excel.
- **Yang Harus Anda Klik:** Klik `Payroll & Bonus` → buka sebentar panel `Atur Gaji Full & Potongan Bolos` → tunjukkan tombol `Generate Gaji Bulanan`, `Bonus`, `Bayar`, `Slip Gaji`, dan `Export Excel (.xlsx)`.
- **Skrip Kalimat ke Owner:**
  > *"Akhir bulan hitung gaji tinggal klik `Generate Gaji` — hadir, bolos, bonus, sampai potongan kasbon belanja karyawan di kasir otomatis terhitung semua, langsung bisa bayar dan cetak Slip Gaji."*

---

## BABAK 7 — Armada, Pengiriman, Aset & Proyek Kontraktor

### 23. Menu `Armada` (`/fleet/vehicles`) *(Sidebar: Armada, Aset & Proyek → Armada)*
- **Fungsi & Isi Menu Ini:** Mengelola daftar truk/mobil operasional toko (misal Dump Truck, Pick-up Strada) beserta nomor plat, jenis kendaraan, **Tanggal Servis Terakhir**, **Jadwal Servis Berikut**, **Jatuh Tempo Pajak/KIR**, dan catatan servis.
- **Yang Harus Anda Klik:** Klik `Armada` → tunjukkan jadwal servis & pajak/KIR pada tabel kendaraan.
- **Skrip Kalimat ke Owner:**
  > *"Setiap truk dan mobil toko tercatat jadwal servis berkala dan jatuh tempo pajak/KIR-nya di sini supaya tidak ada kendaraan yang telat servis atau mati pajak."*

### 24. Menu `Perjalanan Armada` (`/fleet/jobs`) *(Sidebar: Armada, Aset & Proyek → Perjalanan Armada)*
- **Fungsi & Isi Menu Ini:** Mengatur pengiriman barang & ongkos angkutan. Fitur di dalamnya:
  - **`Import Excel Angkutan`:** mengimpor daftar tarif rute & armada langsung dari file `ANGKUTAN` Owner (sheet `HARGA`, `DAM`, `STRADA`).
  - **`Daftar Tarif Ongkos Angkutan`:** menyimpan tarif ongkos per rute asal–tujuan untuk kapasitas **`4m³`** dan **`6m³`**.
  - **`Buat Perjalanan`:** saat memilih rute tersimpan & kapasitas angkutan, ongkos otomatis terisi. Setelah dibuat, tersedia tombol **`Surat Jalan`** (ikon printer, mencetak surat jalan resmi beridentitas toko), **`Edit`**, **`Selesai`**, dan **`Hapus`**.
- **Yang Harus Anda Klik:** Klik `Perjalanan Armada` → tunjukkan tabel tarif 4m³/6m³ → tunjukkan `Buat Perjalanan` → klik ikon printer **`Surat Jalan`** untuk memperlihatkan format cetaknya.
- **Skrip Kalimat ke Owner:**
  > *"Tarif angkut 4 kubik dan 6 kubik per kecamatan sudah tersimpan di sini dari Excel Bapak. Setiap ada pengiriman, pilih rute dan driver-nya, ongkos langsung keluar dan tinggal cetak **Surat Jalan** resmi."*

### 25. Menu `Register Aset` (`/fleet/assets`) *(Sidebar: Armada, Aset & Proyek → Register Aset)*
- **Fungsi & Isi Menu Ini:** Mencatat barang inventaris modal toko yang tidak dijual (misal forklift, genset, komputer kasir, scanner, printer thermal, mesin potong), tanggal perolehan, nilai aset, dan kondisinya (*Baik* / *Perlu Servis* / *Rusak*).
- **Yang Harus Anda Klik:** Klik `Register Aset`.
- **Skrip Kalimat ke Owner:**
  > *"Seluruh aset peralatan mahal milik toko didata nilai dan kondisinya di sini agar jelas inventarisnya."*

### 26. Menu `Proyek & Material` (`/project/projects`) *(Sidebar: Armada, Aset & Proyek → Proyek & Material)*
- **Fungsi & Isi Menu Ini:** Mengelola transaksi proyek borongan/kontraktor yang mengambil material bertahap dan membayar secara termin. Fitur di dalamnya:
  - **`Import Excel Proyek`:** impor data proyek dari `MASTER PROJECT SENTOSA`.
  - **Detail Proyek (klik tombol `Material`):**
    - **`Catat Pengambilan Material`:** mencatat material yang diambil untuk proyek tersebut → stok gudang langsung berkurang dan tagihan proyek bertambah.
    - **`Retur Sisa Material`:** mengembalikan sisa material proyek ke gudang → stok bertambah kembali dan mengurangi beban material proyek.
    - **`Catat Pembayaran / Termin Proyek`:** mencatat DP atau pembayaran termin kontraktor (masuk ke Buku Kas).
    - **`Invoice Tagihan Proyek`:** mencetak rekap tagihan material dikurangi retur & termin terbayar dalam format invoice resmi.
- **Yang Harus Anda Klik:** Klik `Proyek & Material` → klik tombol **`Material`** pada salah satu proyek → tunjukkan form ambil material, retur sisa, pembayaran termin, dan tombol `Invoice Tagihan Proyek`.
- **Skrip Kalimat ke Owner:**
  > *"Untuk proyek konstruksi atau kontraktor yang ambil barang bertahap, semuanya dipantau di menu ini. Ambil barang langsung potong stok, sisa barang balik ke toko bisa diretur, bayar bertahap per termin, dan kapan saja siap cetak **Invoice Tagihan Proyek**."*

---

## BABAK 8 — Pengaturan Sistem, Printer Thermal, Hak Akses & Keamanan Data

### 27. Menu `Profil Toko & Rekening` (`/setting/store`) *(Sidebar: Pengaturan → Profil Toko & Rekening)*
- **Fungsi & Isi Menu Ini:** Khusus `Owner` dan `Admin`. Berisi 3 pengaturan pusat:
  1. **Identitas Resmi Toko:** Nama Toko, Alamat Lengkap (otomatis tercetak di Struk Kasir & Surat Jalan), No. Telepon/WA, Catatan Instruksi Transfer, dan toggle akun pembeli di Katalog.
  2. **Daftar Rekening Bank & E-Wallet:** tambah/edit rekening bank yang ditampilkan ke pembeli saat checkout transfer, serta toggle **Aktif/Nonaktif** (jika salah satu bank sedang gangguan, langsung matikan supaya pembeli tidak transfer ke rekening tersebut).
  3. **Printer Thermal Kasir & Laci Uang (ESC/POS):** atur mode koneksi (`WebSerial` Bluetooth/USB COM, `WebUSB` USB Direct, `Windows Printer Share`, atau `RawBT Android`), ukuran kertas (`58 mm` / `80 mm`), baud rate, catatan kaki struk, switch **Auto-Cetak**, switch **Auto Buka Laci Uang (RJ-11)**, tombol **`Hubungkan Printer (Browser)`**, dan **`Test Print & Buka Laci`**.
- **Yang Harus Anda Klik:** Klik `Profil Toko & Rekening` → tunjukkan identitas toko + daftar rekening → scroll ke bawah ke kartu `Printer Thermal Kasir & Laci Uang (ESC/POS)` → tunjukkan pilihan kertas & tombol `Test Print & Buka Laci`.
- **Skrip Kalimat ke Owner:**
  > *"Kalau nanti alamat/nomor WA berubah, atau salah satu rekening bank sedang gangguan, Bapak tinggal ubah dari sini. Pengaturan printer thermal 58mm/80mm dan laci uang kasirnya juga diatur di halaman ini."*

### 28. Menu `Master Form Ceklis` (`/setting/checklists`) *(Sidebar: Pengaturan → Master Form Ceklis)*
- **Fungsi & Isi Menu Ini:** Khusus `Owner` dan `Admin`. Mengatur daftar poin ceklis harian operasional toko (misal cek kebersihan, cek gembok gudang, cek komputer kasir) yang muncul otomatis pada **Form Laporan Harian 8 Langkah**.
- **Yang Harus Anda Klik:** Klik `Master Form Ceklis`.
- **Skrip Kalimat ke Owner:**
  > *"Daftar pekerjaan ceklis harian karyawan bisa Bapak tambah atau sesuaikan kapan saja dari sini."*

### 29. Menu `Akses & Sandi` (`/setting/access`) *(Sidebar: Pengaturan → Akses & Sandi — **Hanya Muncul di Akun Owner**)*
- **Fungsi & Isi Menu Ini:** Menu eksklusif khusus **Owner**. Untuk **`Buat Akun Staff / Kasir Baru`**, **`Ubah Akses / Reset Sandi`** jika staf lupa password/pindah posisi, dan tombol **`Nonaktifkan` / `Aktifkan`** bila karyawan berhenti bekerja tanpa menghapus catatan transaksi lamanya.
- **Yang Harus Anda Klik:**
  1. Klik `Akses & Sandi` → tunjukkan tombol `Buat Akun`, `Reset Sandi`, dan `Nonaktifkan`.
  2. *(Demo Penutup 1 Menit)* Klik tombol Logout di pojok kanan atas → login sebentar memakai `kasir@sentosa.test` (`password`) supaya Owner melihat menu kasir otomatis bersih tanpa menu rahasia keuangan/gaji!
- **Skrip Kalimat ke Owner:**
  > *"Menu ini cuma ada di akun Bapak sebagai Owner. Kalau ada kasir resign atau lupa sandi, Bapak bisa nonaktifkan akunnya atau reset sandi dalam 5 detik. Dan lihat tampilan akun **Kasir** — menu gaji, modal, dompet, dan pengaturan Owner otomatis disembunyikan."*

### 30. Menu `Backup & Export` (`/setting/backup`) *(Sidebar: Pengaturan → Backup & Export)*
- **Fungsi & Isi Menu Ini:** Khusus `Owner` dan `Admin`. Menjaga keamanan data database toko:
  - Jadwal backup otomatis berjalan **setiap malam pukul `00:00`** (menyimpan 14 snapshot terakhir di server).
  - Tombol **`Buat Snapshot Backup Sekarang`**, **`Download Backup SQL`** (unduh penuh ke laptop/flashdisk Owner), **`Export Laporan Harian`** (`.xlsx`), serta unduh/hapus riwayat snapshot.
- **Yang Harus Anda Klik:** Klik `Backup & Export` → klik **`Buat Snapshot Backup Sekarang`** → tunjukkan file `.sql` yang bisa diunduh.
- **Skrip Kalimat ke Owner:**
  > *"Data toko dicadangkan otomatis setiap malam jam 12, dan kapan pun Bapak mau pegang salinan database di flashdisk tinggal klik **Download Backup SQL**."*

---

## BABAK 9 — Contekan Jawaban Cepat Saat Sesi Tanya-Jawab Owner

| Pertanyaan Owner | Jawaban Praktis Siap Ucap |
| :--- | :--- |
| **"Ini bisa jalan online dan offline?"** | *"Bisa dipasang **Offline lokal di komputer & Wi-Fi toko** (internet mati tetap jalan, tapi cuma bisa diakses di area toko) atau dipasang **Online di server internet** (Bapak bisa pantau omzet dari rumah, QR Katalog & driver jalan dari luar). Kalau pilih Online lalu Wi-Fi toko mati, kasir tinggal sambung hotspot HP karena kuotanya ringan sekali."* |
| **"Excel/makro buatan kami kolomnya tidak sama dengan template, bisa masuk?"** | *"Bisa Pak. Di menu Produk ada tab **Mapping Kolom Bebas**: upload file `.xlsm`/`.xlsx` milik Bapak apa adanya (asal sudah di-Save di Excel), pilih sheet dan baris judulnya, lalu tinggal pasangkan kolomnya — langsung masuk ke sistem."* |
| **"Bisa langsung cetak printer kasir tanpa pop-up & buka laci?"** | *"Bisa Pak. Sudah mendukung **Cetak Thermal 1-Klik ESC/POS (58mm/80mm) + Auto Buka Laci Uang RJ-11** tanpa dialog print browser."* |
| **"Berapa harganya dan cara bayarnya?"** | *"Untuk beli putus sistem lengkap khusus Sentosa Bangunan ini **Rp 25.000.000** (sudah termasuk instalasi, import data Excel lama toko, setting printer, training tim, dan garansi penyesuaian awal; di luar biaya domain/hosting tahunan bila versi online dan alat fisik toko). Pembayaran bisa bertahap: **DP 40% (Rp 10 jt)** saat mulai pasang, **Termin 2 40% (Rp 10 jt)** saat sistem mulai live dipakai, dan **Pelunasan 20% (Rp 5 jt)** setelah stabil 1–2 minggu."* |

---

## BABAK 10 — Penjelasan Lengkap Semua Akun Staff (Tampilan & Batasan Per Role)

Bagian ini penting supaya saat Owner bertanya *"Nanti di HP driver tampilannya kayak gimana?"* atau *"Kasir bisa lihat saldo bank atau gaji gak?"*, Anda bisa langsung login dan menjelaskan **isi + batasan tiap akun** dengan tepat. *(Semua akun uji coba memakai password: `password`.)*

### A. Akun `Admin / Kepala Toko` (`admin@sentosa.test`)
- **Halaman Awal:** Masuk ke **Dashboard Utama** (`/dashboard`) — melihat ringkasan omzet, profit, stok kritis, dan kontrol toko.
- **Semua Menu yang Muncul:** Mempunyai akses operasional selengkap akun Owner:
  - *Utama & Strategi:* `Dashboard`, `Strategi & Target`, `Laporan Harian` (+ bisa klik `Verifikasi`), `Laporan Penjualan`.
  - *Kasir & Toko Online:* `Kasir (POS)`, `Pesanan Online`, `QR Web Pelanggan`.
  - *Master Data:* `Kategori`, `Produk`, `Supplier`, `Pelanggan`.
  - *Gudang & Pembelian:* `Purchase Order`, `Nota Supplier (Bon)`, `Retur Supplier`, `Kartu Stok & Opname`.
  - *Keuangan:* `Dompet & Kas`, `Buku Kas`, `Laporan Arus Kas`.
  - *SDM & Payroll:* `Absensi & Scan QR`, `Data Karyawan`, `Payroll & Bonus`.
  - *Armada, Aset & Proyek:* `Armada`, `Perjalanan Armada`, `Register Aset`, `Proyek & Material`.
  - *Pengaturan:* `Profil Toko & Rekening`, `Master Form Ceklis`, `Backup & Export`.
- **Yang Sengaja Dibatasi (Hanya Milik Owner):**
  - Menu **`Akses & Sandi`** tidak muncul di akun Admin/Kepala Toko, sehingga hanya Owner yang berhak membuat/menghapus/menonaktifkan akun staf maupun mengubah sandi dan role.
- **Kalimat Penjelasan ke Owner:**
  > *"Akun Admin atau Kepala Toko bisa menjalankan seluruh operasional toko harian, memverifikasi laporan harian, hingga mengurus gaji dan stok. Tapi hak untuk mengatur akun karyawan (`Akses & Sandi`) tetap terkunci khusus di tangan Bapak sebagai Owner."*

### B. Akun `Kasir` (`kasir@sentosa.test`)
- **Halaman Awal:** Masuk ke **Workspace Khusus Kasir (`Beranda Kasir`)** (`/dashboard`) — menampilkan status shift (*Sesi Terbuka* / *Belum Buka*), estimasi uang laci shift berjalan, omzet & jumlah struk hari ini, alert pesanan online baru, tombol utama **`Buka Sesi Kasir`** / **`Masuk Layar Fullscreen (POS)`**, serta ubin akses cepat kasir.
- **Daftar Menu di Sidebar Kasir:**
  - *Menu Kasir:* `Beranda Kasir`, `Kasir (POS)` (langsung support **Mode Fullscreen Kasir** + Thermal 1-Klik + Buka Laci), `Pesanan Online` (notifikasi popup & kelola order QR pembeli), `QR Web Pelanggan`.
  - *Produk & Pelanggan:* `Kategori`, `Produk & Barcode`, `Pelanggan & Poin` (bisa catat/lunasi bon & top up deposit).
  - *Pembelian & Retur:* `Purchase Order`, `Nota Supplier (Bon)`, `Retur Supplier`, `Kartu Stok & Opname`.
  - *Laporan & Kas:* `Laporan Penjualan`, `Laporan Harian` (kirim laporan tutup shift), `Buku Kas Shift` (catat kas kecil laci shift).
  - *Pribadi:* `Absensi & Scan QR` (untuk absen datang/pulang dirinya sendiri).
- **Yang Sengaja Disembunyikan / Diblokir:**
  - `Dompet & Kas` (saldo rekening bank utama Owner), `Laporan Arus Kas`, `Strategi & Target`, `Data Karyawan`, `Payroll & Bonus`, `Armada / Proyek`, serta seluruh menu `Pengaturan` (`Profil Toko`, `Akses & Sandi`, `Backup`).
- **Kalimat Penjelasan ke Owner:**
  > *"Kasir dibuat sangat fokus untuk melayani pembeli, buka laci Fullscreen, kelola pesanan QR online, dan terima pelunasan bon. Rahasia toko seperti gaji pegawai lain, saldo bank pribadi toko, strategi Owner, dan pengaturan sistem otomatis tidak bisa dibuka oleh kasir."*

### C. Akun `Bagian Gudang` (`gudang@sentosa.test`)
- **Halaman Awal:** Masuk ke **Workspace Operasional Gudang (`Dashboard Gudang`)** (`/dashboard`) — menampilkan 4 angka penting gudang (**Produk Aktif**, **Stok Menipis**, **PO Menunggu Datang**, **Pesanan Online Masuk**), tabel prioritas **Barang Stok Kritis / Perlu Restock** lengkap dengan lokasi rak, serta tombol cepat **`Kartu Stok & Opname`** dan **`Buat PO Barang`**.
- **Daftar Menu di Sidebar Gudang:**
  - *Menu Gudang & Stok:* `Dashboard Gudang`, `Pesanan Online` (supaya gudang langsung siapkan barang orderan online), `Kartu Stok & Opname`, `Purchase Order` (terima barang datang parsial/penuh), `Nota Supplier (Bon)`, `Retur Supplier`, `Jadwal Pengiriman` (`/fleet/jobs` untuk koordinasi muatan barang ke truk).
  - *Pribadi:* `Absensi & Scan QR`, `Laporan Harian`.
- **Yang Sengaja Disembunyikan / Diblokir:**
  - Seluruh menu `Kasir (POS)`, `Keuangan / Buku Kas / Dompet`, `Laporan Penjualan / Omzet`, `Payroll & Gaji`, `Strategi & Target`, dan seluruh `Pengaturan`. *(Gudang murni fokus pada barang, stok fisik, surat jalan, dan penerimaan PO tanpa mengurusi uang kasir maupun gaji.)*
- **Kalimat Penjelasan ke Owner:**
  > *"Begitu staf gudang login, layarnya langsung memperlihatkan barang mana saja yang stoknya kritis beserta nomor raknya, PO apa yang mau datang, dan pesanan online apa yang harus disiapkan — tanpa bisa melihat omzet toko, buku kas, atau mesin kasir."*

### D. Akun `Driver` (`driver@sentosa.test`)
- **Halaman Awal:** Masuk ke **Workspace Driver & Pengiriman (`Dashboard Driver`)** (`/dashboard`) — menampilkan jumlah **Tugas Sedang Berjalan**, **Trip Selesai**, **Estimasi Komisi Bulan Ini**, dan daftar **Tugas Pengiriman Aktif Anda** lengkap dengan tombol cetak **`Surat Jalan`** dan tombol **`Selesai`** ketika barang sudah dibongkar di lokasi pembeli.
- **Daftar Menu di Sidebar Driver:**
  - *Menu Driver & Armada:* `Dashboard Driver`, `Jadwal Pengiriman` (`/fleet/jobs` — lihat rute tujuan, armada, & surat jalan), `Master Armada` (`/fleet/vehicles` — cek kondisi/servis/KIR kendaraan), `Aset & Peralatan` (`/fleet/assets`).
  - *Pribadi:* `Absensi & Scan QR`, `Laporan Harian`.
- **Yang Sengaja Disembunyikan / Diblokir:**
  - Seluruh menu Kasir POS, Master Harga/Produk, Pelanggan/Bon, Gudang/PO, Keuangan/Buku Kas, Payroll, Strategi, dan Pengaturan.
- **Kalimat Penjelasan ke Owner:**
  > *"Di HP driver tampilannya sangat ringkas: hanya tugas pengantaran hari ini, plat armada yang dipakai, cetak Surat Jalan, klik Selesai setelah bongkar, dan absen QR pribadi."*

### E. Akun `Karyawan` (`karyawan@sentosa.test`)
- **Halaman Awal:** Saat login otomatis diarahkan langsung ke **`Absensi & Scan QR`** (`/hr/attendance`) sebagai **Beranda Karyawan**.
- **Daftar Menu di Sidebar Karyawan:**
  - *Menu Karyawan:* `Beranda Karyawan`, `Absensi & Scan QR` (scan QR datang/pulang + lihat riwayat absensi pribadinya), `Laporan Harian` (isi ceklis harian/piket toko), dan `QR Web Pelanggan` (bisa bantu tunjukkan QR Katalog ke pembeli yang datang ke toko).
- **Yang Sengaja Disembunyikan / Diblokir:**
  - Tidak bisa membuka POS kasir, harga modal, stok gudang, buku kas, daftar bon pelanggan, gaji karyawan lain, armada, ataupun pengaturan toko.
- **Kalimat Penjelasan ke Owner:**
  > *"Untuk karyawan umum atau helper toko, tampilannya paling sederhana: cuma dipakai untuk scan QR absen datang-pulang, isi ceklis piket/laporan harian, dan bantu pelanggan scan QR katalog."*

### F. Akun `Pembeli / Katalog Publik` (`/katalog` & `pembeli@sentosa.test` di `/masuk`)
- **Fungsi & Tampilan:** Halaman belanja publik tanpa sidebar admin.
  - **Tanpa Login:** Pembeli scan QR langsung masuk `/katalog`, bebas melihat produk, harga, ketersediaan stok, menambah keranjang, checkout (`/katalog/checkout`), dan lacak status (`/lacak-pesanan`).
  - **Bila Pembeli Login/Daftar (`/masuk` atau `/daftar`):** Dapat membuka halaman **`/akun`** untuk menyimpan alamat kirim & memantau riwayat pesanan pribadinya. *(Admin bisa menonaktifkan tombol Login/Daftar di Katalog melalui `Profil Toko & Rekening` bila ingin katalog murni mode lihat & pesan cepat saja.)*
