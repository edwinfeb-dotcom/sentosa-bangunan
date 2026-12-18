@extends('layouts.app')

@section('title', 'Master Produk')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Master Produk</h2>
        <p class="page-subtitle">Kelola daftar produk, barcode, harga beli/jual, dan stok barang.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('master.products.barcode') }}" class="btn btn-outline-dark">
            <i class="ph ph-barcode"></i> Cetak Label
        </a>
        <div class="dropdown">
            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="ph ph-file-xls"></i> Import / Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li>
                    <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('master.products.export') }}">
                        <i class="ph ph-download-simple text-accent"></i> Export Excel (.xlsx)
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#importModal">
                        <i class="ph ph-upload-simple text-success"></i> Import Produk (Excel / Makro)
                    </button>
                </li>
                <li>
                    <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#importImagesModal">
                        <i class="ph ph-image text-secondary"></i> Import Gambar (Excel)
                    </button>
                </li>
            </ul>
        </div>
        <a href="{{ route('master.products.create') }}" class="btn btn-primary">
            <i class="ph ph-plus"></i> Tambah Produk
        </a>
    </div>
</div>

@include('partials.inventory-tabs')

<!-- Search & Filter -->
<div class="card mb-4">
    <div class="card-body p-3">
        <form action="{{ route('master.products.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Cari Nama atau Barcode</label>
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Nama / barcode...">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label">Kategori</label>
                <select name="category_id" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Supplier</label>
                <select name="supplier_id" class="form-select">
                    <option value="">Semua Supplier</option>
                    @foreach($suppliers ?? [] as $sup)
                        <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Kondisi Stok</label>
                <select name="stock_status" class="form-select">
                    <option value="">Semua Stok</option>
                    <option value="critical" {{ request('stock_status') === 'critical' ? 'selected' : '' }}>Stok Kritis (&le; Min)</option>
                    <option value="empty" {{ request('stock_status') === 'empty' ? 'selected' : '' }}>Stok Habis (0)</option>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Cari</button>
                <a href="{{ route('master.products.index') }}" class="btn btn-light border">Reset</a>
            </div>
        </form>
        @if(request()->anyFilled(['search', 'category_id', 'supplier_id', 'stock_status']))
            <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center gap-2">
                <span class="small text-muted fw-semibold">Filter aktif:</span>
                @if(request()->filled('search'))
                    <span class="sb-filter-chip"><i class="ph ph-magnifying-glass"></i> "{{ request('search') }}"</span>
                @endif
                @if(request()->filled('category_id'))
                    @php $activeCat = $categories->firstWhere('id', request('category_id')); @endphp
                    @if($activeCat)
                        <span class="sb-filter-chip"><i class="ph ph-tag"></i> {{ $activeCat->name }}</span>
                    @endif
                @endif
                @if(request()->filled('supplier_id'))
                    @php $activeSup = collect($suppliers ?? [])->firstWhere('id', request('supplier_id')); @endphp
                    @if($activeSup)
                        <span class="sb-filter-chip"><i class="ph ph-buildings"></i> {{ $activeSup->name }}</span>
                    @endif
                @endif
                @if(request()->filled('stock_status'))
                    <span class="sb-filter-chip"><i class="ph ph-warning-circle"></i> {{ request('stock_status') === 'empty' ? 'Stok Habis (0)' : 'Stok Kritis' }}</span>
                @endif
                <a href="{{ route('master.products.index') }}" class="small text-decoration-none fw-semibold text-danger ms-1">Hapus Semua Filter</a>
            </div>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table sb-responsive-table">
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th>Produk</th>
                        <th>Barcode</th>
                        <th>Kategori</th>
                        <th>Harga Jual</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th width="14%" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $index => $product)
                    <tr>
                        <td class="text-muted tabular-nums" data-label="No">{{ $products->firstItem() + $index }}</td>
                        <td data-label="Produk">
                            <div class="d-flex align-items-center gap-2">
                                @if($product->image)
                                    <button type="button"
                                            class="btn p-0 border-0 bg-transparent flex-shrink-0"
                                            aria-label="Perbesar foto {{ $product->name }}"
                                            onclick="showProductPreview('{{ asset('storage/' . $product->image) }}', '{{ addslashes($product->name) }}')">
                                        <img src="{{ asset('storage/' . $product->image) }}"
                                             alt="{{ $product->name }}"
                                             width="38"
                                             height="38"
                                             class="rounded border"
                                             style="width: 38px; height: 38px; object-fit: cover; cursor: zoom-in;"
                                             loading="lazy"
                                             decoding="async">
                                    </button>
                                @else
                                    <div class="bg-light rounded border d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                        <i class="ph ph-package text-muted"></i>
                                    </div>
                                @endif
                                <div>
                                    <div class="fw-semibold text-dark">{{ $product->name }}</div>
                                    <small class="text-muted">
                                        Satuan: {{ $product->unit }}
                                        @if($product->rack_location)
                                            &middot; Rak {{ $product->rack_location }}
                                        @endif
                                        @if($product->margin_code)
                                            &middot; <span class="badge bg-light text-dark border">{{ $product->margin_code }}</span>
                                        @endif
                                    </small>
                                    @if($product->secondary_unit && $product->secondary_price)
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            Ecer {{ $product->secondary_unit }}: Rp {{ number_format($product->secondary_price, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td data-label="Barcode">
                            <span class="badge bg-secondary bg-opacity-10 text-secondary font-monospace">
                                {{ $product->barcode ?? '-' }}
                            </span>
                        </td>
                        <td data-label="Kategori">{{ $product->category->name ?? '-' }}</td>
                        <td class="fw-semibold tabular-nums" data-label="Harga Jual">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</td>
                        <td data-label="Stok">
                            <a href="{{ route('master.products.edit', $product->id) }}#initial_stock"
                               class="badge text-decoration-none {{ $product->current_stock <= $product->stock_minimum ? 'bg-danger bg-opacity-10 text-danger' : 'bg-success bg-opacity-10 text-success' }}"
                               title="Klik untuk menyesuaikan stok">
                                {{ $product->current_stock }} {{ $product->unit }} <i class="ph ph-pencil-simple ms-1" style="font-size: 0.65rem;"></i>
                            </a>
                        </td>
                        <td data-label="Status">
                            @if($product->is_active)
                                <span class="badge bg-success bg-opacity-10 text-success">Aktif</span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end" data-label="Aksi">
                            <div class="sb-row-actions">
                                <a href="{{ route('master.products.edit', $product->id) }}" class="btn btn-sm btn-light border" title="Edit">
                                    <i class="ph ph-pencil-simple text-accent"></i>
                                </a>
                                <div class="sb-btn-divider" aria-hidden="true"></div>
                                <form action="{{ route('master.products.destroy', $product->id) }}" method="POST" class="d-inline" data-sb-confirm="Yakin ingin menghapus produk ini?" data-sb-item="{{ $product->name }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border" title="Hapus">
                                        <i class="ph ph-trash text-danger"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted sb-empty-cell">
                            <i class="ph ph-package fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada data produk.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($products->hasPages())
        <div class="card-footer bg-white">{{ $products->links() }}</div>
    @endif
</div>

<!-- Modal Import -->
<div class="modal fade" id="importModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Import Data Produk dari Excel / Makro (.xlsx, .xlsm, .xls, .csv)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <ul class="nav nav-pills mb-3 gap-2" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-auto-import-btn" data-bs-toggle="pill" data-bs-target="#tab-auto-import" type="button" role="tab">
                            <i class="ph ph-table me-1"></i> Auto-Deteksi / Template Cepat
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-custom-mapper-btn" data-bs-toggle="pill" data-bs-target="#tab-custom-mapper" type="button" role="tab">
                            <i class="ph ph-sliders-horizontal me-1"></i> Mapping Kolom Bebas (Excel / Makro Custom)
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Tab 1: Auto Deteksi & Template -->
                    <div class="tab-pane fade show active" id="tab-auto-import" role="tabpanel">
                        <form action="{{ route('master.products.import') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 rounded bg-light border mb-3">
                                <div>
                                    <div class="fw-bold text-dark small">1. Download Template Resmi (Opsional)</div>
                                    <div class="text-muted small">Berisi format 19 kolom standar Owner (ID Kategori, Harga Beli, Rak, Supplier, Stok, Multi-Satuan &amp; Kode Margin).</div>
                                </div>
                                <a href="{{ route('master.products.template') }}" class="btn btn-sm btn-success">
                                    <i class="ph ph-download-simple"></i> Download Template (.xlsx)
                                </a>
                            </div>

                            <div class="alert alert-info border-0 small mb-3">
                                <div class="fw-bold mb-1">Sistem Otomatis Mengenali Berbagai Format Excel / Makro (`.xlsm` / `.xlsx`):</div>
                                <ul class="mb-0 ps-3">
                                    <li><strong>Template Owner &amp; File Makro (`.xlsm`):</strong> Langsung membaca data kategori, supplier, barang, modal, rumus margin, eceran, dan stok.</li>
                                    <li><strong>Header Bebas Umum:</strong> Kolom seperti <code>Nama Barang / Item</code>, <code>SKU / Barcode</code>, <code>Modal / HPP</code>, <code>Harga Jual</code>, <code>Qty / Stok</code> dikenali otomatis.</li>
                                    <li><em>Jika nama kolom di file Excel buatan Owner benar-benar berbeda, gunakan tab <strong>Mapping Kolom Bebas</strong> di sebelah agar tidak perlu ubah format Excel sama sekali.</em></li>
                                </ul>
                            </div>

                            <label for="file" class="form-label">2. Pilih File Excel / Makro / CSV (.xlsx, .xlsm, .xls, .csv, Maks 25MB)</label>
                            <input type="file" class="form-control mb-3" id="file" name="file" accept=".xlsx, .xls, .xlsm, .csv" required>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" name="ignore_template_sheet" value="1" id="ignoreTemplateSheet">
                                <label class="form-check-label small" for="ignoreTemplateSheet">
                                    Hanya baca sheet <code>kategori</code> &amp; <code>BARANG</code> (centang jika memakai file <strong>UPDATE HARGA BARANG</strong> milik Owner agar baris contoh di sheet <code>Template Import</code> tidak ikut masuk)
                                </label>
                            </div>

                            <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="ph ph-upload-simple"></i> Upload &amp; Import Sekarang
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab 2: Smart Custom Column Mapper -->
                    <div class="tab-pane fade" id="tab-custom-mapper" role="tabpanel" x-data="smartProductMapper()">
                        <div class="alert alert-light border small mb-3">
                            <strong>Tanpa perlu mengikuti template!</strong> Upload file <code>.xlsm</code> / <code>.xlsx</code> buatan Owner langsung ke sini, pilih Sheet &amp; baris judul kolomnya, lalu pasangkan kolom ke data sistem. <em>(Pastikan file Excel sudah di-Save agar nilai hasil rumus/makro ikut tersimpan.)</em>
                        </div>

                        <div class="row g-2 align-items-end mb-3">
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold mb-1">1. Pilih File Excel / Makro Owner (.xlsm / .xlsx / .xls / .csv)</label>
                                <input type="file" class="form-control" x-ref="mapperFile" accept=".xlsx,.xls,.xlsm,.csv">
                            </div>
                            <div class="col-md-4">
                                <button type="button" class="btn btn-dark w-100" @click="inspectFile()" :disabled="loading">
                                    <i class="ph ph-magnifying-glass"></i>
                                    <span x-text="loading ? 'Membaca File...' : 'Analisa Isi & Kolom Excel'"></span>
                                </button>
                            </div>
                        </div>

                        <div x-show="errorMsg" class="alert alert-danger py-2 small" x-text="errorMsg"></div>

                        <template x-if="token && sheets.length > 0">
                            <form action="{{ route('master.products.import.custom') }}" method="POST">
                                @csrf
                                <input type="hidden" name="token" :value="token">

                                <div class="row g-3 mb-3 p-3 rounded border bg-light">
                                    <div class="col-md-5">
                                        <label class="form-label small fw-bold mb-1">2. Pilih Nama Sheet</label>
                                        <select name="sheet_name" class="form-select form-select-sm" x-model="selectedSheetName" @change="onSheetChange()">
                                            <template x-for="s in sheets" :key="s.name">
                                                <option :value="s.name" x-text="s.name + ' (' + s.total_rows + ' baris)'"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div class="col-md-7">
                                        <label class="form-label small fw-bold mb-1">3. Pilih Baris Judul Kolom (Header)</label>
                                        <select name="header_row_index" class="form-select form-select-sm" x-model.number="headerRowIdx" @change="autoGuessMapping()">
                                            <template x-for="(row, rIdx) in currentSheetRows" :key="rIdx">
                                                <option :value="rIdx" x-text="'Baris ' + (rIdx + 1) + ': ' + row.filter(Boolean).slice(0, 6).join(' | ')"></option>
                                            </template>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="fw-bold small mb-2">4. Pasangkan Kolom Excel ke Data Produk Sistem:</div>
                                    <div class="row g-2">
                                        <template x-for="field in targetFields" :key="field.key">
                                            <div class="col-6 col-md-4 col-lg-3">
                                                <label class="form-label mb-1" style="font-size: 0.74rem;" :class="field.required ? 'fw-bold text-danger' : 'text-muted'">
                                                    <span x-text="field.label"></span>
                                                </label>
                                                <select :name="'map[' + field.key + ']'" class="form-select form-select-sm" x-model="mapping[field.key]" :required="field.required">
                                                    <option value="">-- Abaikan --</option>
                                                    <template x-for="col in currentHeaderColumns" :key="col.idx">
                                                        <option :value="col.idx" x-text="col.label"></option>
                                                    </template>
                                                </select>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <div class="mb-3" x-show="previewDataRows.length > 0">
                                    <div class="small fw-semibold text-muted mb-1">Pratinjau 5 Baris Data Pertama (di bawah baris header):</div>
                                    <div class="table-responsive border rounded" style="max-height: 190px;">
                                        <table class="table table-sm table-bordered mb-0" style="font-size: 0.75rem;">
                                            <thead class="table-light">
                                                <tr>
                                                    <template x-for="col in currentHeaderColumns" :key="'h-' + col.idx">
                                                        <th class="text-nowrap" x-text="col.label"></th>
                                                    </template>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="(row, idx) in previewDataRows" :key="'r-' + idx">
                                                    <tr>
                                                        <template x-for="col in currentHeaderColumns" :key="'c-' + idx + '-' + col.idx">
                                                            <td class="text-nowrap" x-text="row[col.idx] ?? ''"></td>
                                                        </template>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary" :disabled="mapping.name === ''">
                                        <i class="ph ph-check-circle"></i> Import Data Sesuai Mapping Ini
                                    </button>
                                </div>
                            </form>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Import Gambar -->
<div class="modal fade" id="importImagesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ph ph-images text-primary me-2"></i>Upload Banyak Gambar Produk Sekaligus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 rounded bg-light border mb-3">
                    <div>
                        <div class="fw-bold text-dark small">Download Template Lengkap (Kode, Produk, Harga, Stok &amp; Kolom Foto)</div>
                        <div class="text-muted small">Berisi <code>kode_barang</code>, <code>nama_produk</code>, <code>harga_beli</code>, <code>harga_jual</code>, <code>stok</code>, dan kolom biru untuk foto (1x upload langsung masuk semua!).</div>
                    </div>
                    <a href="{{ route('master.products.images.template') }}" class="btn btn-sm btn-success">
                        <i class="ph ph-download-simple"></i> Download Template Lengkap (.xlsx)
                    </a>
                </div>

                <ul class="nav nav-pills mb-3 gap-2" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-excel-img-btn" data-bs-toggle="pill" data-bs-target="#tab-excel-img" type="button" role="tab">
                            <i class="ph ph-file-xls me-1"></i> Upload Excel Bergambar (.xlsx)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-batch-btn" data-bs-toggle="pill" data-bs-target="#tab-batch" type="button" role="tab">
                            <i class="ph ph-upload-simple me-1"></i> Pilih Banyak Foto Sekaligus (PNG/JPG)
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Tab 1 (Default): Embedded Excel Drawings & Place in Cell -->
                    <div class="tab-pane fade show active" id="tab-excel-img" role="tabpanel">
                        <form action="{{ route('master.products.images.import') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="alert alert-light border small mb-3">
                                <div class="fw-bold mb-1">Masukkan Data, Stok, &amp; Foto Sekaligus di Excel (.xlsx):</div>
                                <ol class="mb-0 ps-3">
                                    <li>Download template di atas: sudah tersedia kolom <code>kode_barang</code>, <code>nama_produk</code>, <code>kategori</code>, <code>satuan</code>, <code>harga_beli</code>, <code>harga_jual</code>, <code>stok</code>, <code>minimal_stok</code>, dan <strong>Kolom I (biru muda)</strong> untuk foto.</li>
                                    <li>Isi data/stok dan sisipkan foto lewat <strong>Insert &rarr; Pictures &rarr; This Device</strong> pada Kolom I (PNG/JPG/WEBP).</li>
                                    <li>Simpan <code>.xlsx</code> lalu upload di bawah ini agar seluruh produk, harga, stok, dan foto langsung terupdate sekali klik.</li>
                                </ol>
                            </div>
                            <label for="image_excel_file" class="form-label fw-semibold">Pilih File Excel Berisi Gambar (.xlsx, Maks 25MB)</label>
                            <input type="file" class="form-control mb-3" id="image_excel_file" name="file" accept=".xlsx,.xls" required>
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="ph ph-upload-simple"></i> Upload &amp; Import Gambar Excel
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab 2: Batch Picker Multi File PNG/JPG -->
                    <div class="tab-pane fade" id="tab-batch" role="tabpanel">
                        <form action="{{ route('master.products.images.batch') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="alert alert-info border-0 small mb-3">
                                <div class="fw-bold mb-1">Upload 100+ File Foto Sekaligus Tanpa Excel (PNG, JPG, JPEG, WEBP):</div>
                                <ol class="mb-0 ps-3">
                                    <li>Beri nama file tiap foto sesuai <strong>kode_barang / barcode</strong> atau <strong>nama produk</strong> (misal: <code>8991234560001.jpg</code> atau <code>PRD-15.png</code>).</li>
                                    <li>Tekan <strong>Ctrl + A</strong> dan pilih semua foto sekaligus pada input di bawah; sistem otomatis memasangkan setiap foto ke barang yang sesuai.</li>
                                </ol>
                            </div>
                            <label for="batch_images_input" class="form-label fw-semibold">Pilih Banyak File Foto (PNG/JPG/WEBP atau .xlsx)</label>
                            <input type="file" class="form-control mb-2" id="batch_images_input" name="images[]" accept=".png,.jpg,.jpeg,.gif,.webp,.xlsx,.xls" multiple required>
                            <div id="batch_images_preview" class="small text-muted mb-3"></div>
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="ph ph-cloud-arrow-up"></i> Upload &amp; Pasangkan Semua Foto
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview Gambar Produk -->
<div class="modal fade" id="productImagePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2 px-3">
                <h6 class="modal-title fw-bold small mb-0" id="productImagePreviewTitle">Foto Produk</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 text-center bg-light">
                <img id="productImagePreviewSrc" src="" alt="Preview" class="img-fluid rounded border bg-white" style="max-height: 280px; object-fit: contain;">
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function showProductPreview(src, title) {
    document.getElementById('productImagePreviewSrc').src = src;
    document.getElementById('productImagePreviewTitle').innerText = title;
    if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(document.getElementById('productImagePreviewModal')).show();
    }
}
document.getElementById('batch_images_input')?.addEventListener('change', function (e) {
    const files = Array.from(e.target.files || []);
    const box = document.getElementById('batch_images_preview');
    if (!box) return;
    if (files.length === 0) {
        box.innerText = '';
        return;
    }
    const sample = files.slice(0, 5).map(f => f.name).join(', ');
    box.innerHTML = `<span class="badge bg-success bg-opacity-10 text-success">${files.length} foto dipilih</span> <span class="ms-1">Contoh: ${sample}${files.length > 5 ? ', ...' : ''}</span>`;
});

function smartProductMapper() {
    return {
        loading: false,
        errorMsg: '',
        token: '',
        sheets: [],
        selectedSheetName: '',
        headerRowIdx: 0,
        targetFields: [
            { key: 'name', label: 'Nama Produk (Wajib)', required: true, hints: ['nama', 'item', 'barang', 'produk', 'uraian', 'product', 'material'] },
            { key: 'category', label: 'Kategori', required: false, hints: ['kategori', 'ktg', 'kelompok', 'golongan', 'category'] },
            { key: 'barcode', label: 'Barcode / Kode Barang', required: false, hints: ['barcode', 'sku', 'plu', 'kode barang', 'kode item', 'kode'] },
            { key: 'unit', label: 'Satuan Utama', required: false, hints: ['satuan', 'unit', 'uom'] },
            { key: 'purchase_price', label: 'Harga Beli / Modal', required: false, hints: ['modal', 'beli', 'hpp', 'pokok'] },
            { key: 'margin_code', label: 'Kode Margin (K5/K10)', required: false, hints: ['margin', 'rumus'] },
            { key: 'selling_price', label: 'Harga Jual', required: false, hints: ['jual', 'price', 'harga toko', 'bandrol', 'retail'] },
            { key: 'stock', label: 'Stok Awal / Terkini', required: false, hints: ['stok', 'stock', 'qty', 'jumlah', 'saldo'] },
            { key: 'min_stock', label: 'Min Stok', required: false, hints: ['min'] },
            { key: 'supplier', label: 'Supplier', required: false, hints: ['supplier', 'suplayer', 'pemasok', 'distributor'] },
            { key: 'rack', label: 'Rak / Lokasi', required: false, hints: ['rak', 'lokasi'] },
            { key: 'description', label: 'Deskripsi / Catatan', required: false, hints: ['deskripsi', 'keterangan', 'catatan', 'ket'] },
        ],
        mapping: {
            name: '', category: '', barcode: '', unit: '', purchase_price: '',
            margin_code: '', selling_price: '', stock: '', min_stock: '',
            supplier: '', rack: '', description: ''
        },
        colLetter(idx) {
            let n = idx + 1, s = '';
            while (n > 0) {
                const rem = (n - 1) % 26;
                s = String.fromCharCode(65 + rem) + s;
                n = Math.floor((n - 1) / 26);
            }
            return s;
        },
        get currentSheetRows() {
            const found = this.sheets.find(s => s.name === this.selectedSheetName);
            return found ? (found.rows || []) : [];
        },
        get currentHeaderColumns() {
            const row = this.currentSheetRows[this.headerRowIdx] || [];
            const cols = [];
            for (let i = 0; i < row.length; i++) {
                const txt = String(row[i] ?? '').trim();
                cols.push({
                    idx: i,
                    raw: txt,
                    label: 'Kolom ' + this.colLetter(i) + (txt ? ': ' + txt : ' (Kosong)')
                });
            }
            return cols;
        },
        get previewDataRows() {
            return this.currentSheetRows.slice(this.headerRowIdx + 1, this.headerRowIdx + 6);
        },
        async inspectFile() {
            const input = this.$refs.mapperFile;
            if (!input || !input.files || !input.files.length) {
                this.errorMsg = 'Pilih file Excel atau CSV terlebih dahulu.';
                return;
            }
            this.errorMsg = '';
            this.loading = true;
            try {
                const fd = new FormData();
                fd.append('file', input.files[0]);
                const res = await fetch(@json(route('master.products.import.inspect')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || data.status !== 'success') {
                    this.errorMsg = data.message || 'Gagal membaca isi file Excel.';
                    return;
                }
                this.token = data.token;
                this.sheets = data.sheets || [];
                const preferred = this.sheets.find(s => /barang|produk|master|item|data/i.test(s.name)) || this.sheets[0];
                this.selectedSheetName = preferred ? preferred.name : '';
                this.onSheetChange();
            } catch (e) {
                this.errorMsg = 'Terjadi kesalahan saat menganalisa file Excel.';
            } finally {
                this.loading = false;
            }
        },
        onSheetChange() {
            // Pilih otomatis baris dengan jumlah sel terisi terbanyak sebagai baris header
            const rows = this.currentSheetRows;
            let bestIdx = 0, bestScore = -1;
            rows.slice(0, 8).forEach((row, idx) => {
                const filled = (row || []).filter(v => String(v ?? '').trim() !== '').length;
                if (filled > bestScore) {
                    bestScore = filled;
                    bestIdx = idx;
                }
            });
            this.headerRowIdx = bestIdx;
            this.autoGuessMapping();
        },
        autoGuessMapping() {
            Object.keys(this.mapping).forEach(k => this.mapping[k] = '');
            const cols = this.currentHeaderColumns;
            const usedCols = new Set();
            this.targetFields.forEach(field => {
                for (const hint of field.hints) {
                    const match = cols.find(c => !usedCols.has(c.idx) && c.raw.toLowerCase().includes(hint));
                    if (match) {
                        this.mapping[field.key] = String(match.idx);
                        usedCols.add(match.idx);
                        break;
                    }
                }
            });
        }
    };
}
</script>
@endpush
@endsection
