<?php

namespace App\Http\Controllers\Master;

use App\Exports\ProductImagesTemplateExport;
use App\Exports\ProductsExport;
use App\Exports\ProductsTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\ProductImagesImport;
use App\Imports\ProductsImport;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockLedger;
use App\Support\SimpleXlsxReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'supplier'])->withStock();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->stock_status === 'critical') {
            $query->whereRaw("COALESCE((SELECT SUM(CASE WHEN type = 'in' THEN qty ELSE -qty END) FROM stock_ledgers WHERE stock_ledgers.product_id = products.id), 0) <= products.stock_minimum");
        } elseif ($request->stock_status === 'empty') {
            $query->whereRaw("COALESCE((SELECT SUM(CASE WHEN type = 'in' THEN qty ELSE -qty END) FROM stock_ledgers WHERE stock_ledgers.product_id = products.id), 0) <= 0");
        }

        $products = $query->latest()->paginate(10)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $suppliers = \App\Models\Supplier::where('is_active', true)->orderBy('name')->get();

        return view('master.products.index', compact('products', 'categories', 'suppliers'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $units = \App\Models\Unit::where('is_active', true)->orderBy('name')->pluck('name');
        return view('master.products.form', compact('categories', 'units'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'barcode' => 'nullable|string|max:255|unique:products,barcode',
            'image' => 'nullable|image|max:2048',
            'description' => 'nullable|string',
            'unit' => 'required|string|max:50',
            'rack_location' => 'nullable|string|max:100',
            'margin_code' => 'nullable|string|max:20',
            'secondary_unit' => 'nullable|string|max:50',
            'secondary_price' => 'nullable|numeric|min:0',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock_minimum' => 'required|integer|min:0',
            'initial_stock' => 'nullable|integer|min:0',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product = Product::create([
            'category_id' => $request->category_id,
            'name' => $request->name,
            'barcode' => $request->filled('barcode') ? trim((string) $request->barcode) : Product::generateUniqueBarcode(),
            'image' => $imagePath,
            'description' => $request->description,
            'unit' => $request->unit,
            'rack_location' => $request->rack_location,
            'margin_code' => $request->margin_code,
            'secondary_unit' => $request->secondary_unit,
            'secondary_price' => $request->filled('secondary_price') ? $request->secondary_price : null,
            'purchase_price' => $request->purchase_price,
            'selling_price' => $request->selling_price,
            'stock_minimum' => $request->stock_minimum,
            'is_active' => $request->has('is_active'),
        ]);

        $initialStock = max(0, (int) $request->input('initial_stock', 0));
        if ($initialStock > 0) {
            StockLedger::create([
                'product_id' => $product->id,
                'user_id' => auth()->id() ?? 1,
                'type' => 'in',
                'qty' => $initialStock,
                'stock_before' => 0,
                'stock_after' => $initialStock,
                'reference_type' => 'manual_form',
                'reference_id' => $product->id,
                'description' => 'Stok awal saat tambah produk',
            ]);
        }

        return redirect()->route('master.products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $units = \App\Models\Unit::where('is_active', true)->orderBy('name')->pluck('name');
        return view('master.products.form', compact('product', 'categories', 'units'));
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'barcode' => 'nullable|string|max:255|unique:products,barcode,' . $product->id,
            'image' => 'nullable|image|max:2048',
            'description' => 'nullable|string',
            'unit' => 'required|string|max:50',
            'rack_location' => 'nullable|string|max:100',
            'margin_code' => 'nullable|string|max:20',
            'secondary_unit' => 'nullable|string|max:50',
            'secondary_price' => 'nullable|numeric|min:0',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock_minimum' => 'required|integer|min:0',
            'initial_stock' => 'nullable|integer|min:0',
        ]);

        $data = $request->except(['image', 'initial_stock']);
        if (!$request->filled('secondary_price')) {
            $data['secondary_price'] = null;
        }

        if ($request->hasFile('image')) {
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $data['is_active'] = $request->has('is_active');
        if (!$request->filled('barcode')) {
            $data['barcode'] = Product::generateUniqueBarcode($product->id);
        }
        $product->update($data);

        if ($request->filled('initial_stock')) {
            $targetStock = max(0, (int) $request->input('initial_stock'));
            $currentStock = (int) $product->current_stock;
            $diff = $targetStock - $currentStock;
            if ($diff !== 0) {
                StockLedger::create([
                    'product_id' => $product->id,
                    'user_id' => auth()->id() ?? 1,
                    'type' => $diff > 0 ? 'in' : 'out',
                    'qty' => abs($diff),
                    'stock_before' => $currentStock,
                    'stock_after' => $targetStock,
                    'reference_type' => 'manual_form',
                    'reference_id' => $product->id,
                    'description' => 'Penyesuaian stok via edit produk',
                ]);
            }
        }

        return redirect()->route('master.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        if ($product->image && Storage::disk('public')->exists($product->image)) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();
        return redirect()->route('master.products.index')->with('success', 'Produk berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,xlsm,csv,txt|max:25600',
        ]);

        $uploadedFile = $request->file('file');
        $ext = strtolower($uploadedFile->getClientOriginalExtension());
        $filePath = $uploadedFile->getRealPath();
        $ignoreTemplateSheet = $request->boolean('ignore_template_sheet');

        try {
            @set_time_limit(180);
            $import = new ProductsImport();
            $imageImporter = new ProductImagesImport();

            DB::transaction(function () use ($import, $imageImporter, $uploadedFile, $filePath, $ext, $ignoreTemplateSheet) {
                $this->runProductDataImport($import, $uploadedFile, $filePath, $ext, $ignoreTemplateSheet);

                // Jika file .xlsx / .xlsm juga berisi foto tertanam, langsung impor gambarnya sekaligus!
                if (in_array($ext, ['xlsx', 'xls', 'xlsm'], true)) {
                    $imageImporter->import($filePath);
                }
            });

            if (
                $import->createdCount === 0
                && $import->updatedCount === 0
                && $import->categoriesSynced === 0
                && $import->suppliersSynced === 0
                && $imageImporter->updatedCount === 0
            ) {
                return redirect()->route('master.products.index')->with(
                    'error',
                    'Tidak ada data produk atau gambar yang terdeteksi di file ini. Pastikan header sesuai Template Produk atau Template Lengkap.'
                );
            }

            return redirect()->route('master.products.index')->with(
                'success',
                $this->buildImportSummaryMessage($import, $imageImporter)
            );
        } catch (\Throwable $e) {
            return redirect()->route('master.products.index')->with('error', 'Terjadi kesalahan saat import: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new ProductsTemplateExport, 'Template_Import_Produk_Sentosa.xlsx');
    }

    public function export()
    {
        return Excel::download(new ProductsExport, 'Data_Produk_Sentosa_' . date('Y-m-d') . '.xlsx');
    }

    public function barcodeIndex()
    {
        $products = Product::select(['id', 'name', 'barcode', 'selling_price', 'margin_code'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $missingBarcodeCount = Product::where(function ($q) {
            $q->whereNull('barcode')->orWhere('barcode', '');
        })->count();

        return view('master.products.barcode', compact('products', 'missingBarcodeCount'));
    }

    public function generateBarcodes(Request $request)
    {
        if ($request->filled('product_id')) {
            $product = Product::findOrFail((int) $request->input('product_id'));
            $barcode = $product->ensureBarcode();

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'product_id' => $product->id,
                    'barcode' => $barcode,
                    'message' => "Barcode {$barcode} berhasil dibuat untuk {$product->name}.",
                ]);
            }

            return back()->with('success', "Barcode {$barcode} berhasil dibuat untuk {$product->name}.");
        }

        $generated = 0;
        DB::transaction(function () use (&$generated) {
            $missing = Product::where(function ($q) {
                $q->whereNull('barcode')->orWhere('barcode', '');
            })->orderBy('id')->get();

            foreach ($missing as $product) {
                $product->ensureBarcode();
                $generated++;
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'generated' => $generated,
                'message' => $generated > 0
                    ? "{$generated} produk tanpa barcode berhasil dibuatkan kode otomatis."
                    : 'Semua produk sudah memiliki kode barcode.',
            ]);
        }

        return back()->with(
            'success',
            $generated > 0
                ? "Berhasil membuat barcode otomatis untuk {$generated} produk."
                : 'Semua produk sudah memiliki kode barcode.'
        );
    }

    public function downloadImageTemplate()
    {
        return Excel::download(new ProductImagesTemplateExport, 'Template_Import_Gambar_Sentosa.xlsx');
    }

    public function importImages(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:25600',
        ]);

        $uploadedFile = $request->file('file');
        $ext = strtolower($uploadedFile->getClientOriginalExtension());
        $filePath = $uploadedFile->getRealPath();

        try {
            @set_time_limit(180);
            $import = new ProductsImport();
            $imageImporter = new ProductImagesImport();

            DB::transaction(function () use ($import, $imageImporter, $uploadedFile, $filePath, $ext) {
                // Sekaligus sinkronkan produk, harga, dan stok dari kolom Excel jika ada
                $this->runProductDataImport($import, $uploadedFile, $filePath, $ext);
                $imageImporter->import($filePath);
            });

            $hasUpdates = ($imageImporter->updatedCount > 0 || $import->createdCount > 0 || $import->updatedCount > 0);
            if (!$hasUpdates && $imageImporter->notFoundCount === 0 && $imageImporter->skippedCount === 0) {
                return redirect()->route('master.products.index')->with(
                    'error',
                    'Tidak ada gambar atau perubahan data produk yang terdeteksi di file Excel. Pastikan gambar disisipkan lewat menu Insert -> Pictures di dalam sel kolom foto.'
                );
            }

            return redirect()->route('master.products.index')->with(
                $hasUpdates ? 'success' : 'error',
                $this->buildImportSummaryMessage($import, $imageImporter)
            );
        } catch (\Throwable $e) {
            return redirect()->route('master.products.index')->with('error', 'Gagal mengimport gambar Excel: ' . $e->getMessage());
        }
    }

    private function runProductDataImport(ProductsImport $import, \Illuminate\Http\UploadedFile $uploadedFile, string $filePath, string $ext, bool $ignoreTemplateSheet = false): void
    {
        if ($ignoreTemplateSheet && in_array($ext, ['xlsx', 'xlsm'], true)) {
            $sheets = SimpleXlsxReader::readNamedSheetsAsNumericRows($filePath, ['kategori', 'BARANG']);
            if (!empty($sheets)) {
                foreach ($sheets as $sheetRows) {
                    $import->array($sheetRows);
                }
                return;
            }
        }

        if ($ext === 'xlsm' || (in_array($ext, ['xlsx', 'xlsm'], true) && !class_exists('ZipArchive'))) {
            $sheets = SimpleXlsxReader::readAllSheetsAsNumericRows($filePath);
            if (empty($sheets)) {
                throw new \RuntimeException('File Excel tidak dapat dibaca atau kosong.');
            }
            foreach ($sheets as $sheetRows) {
                $import->array($sheetRows);
            }
            return;
        }

        Excel::import($import, $uploadedFile);
    }

    public function inspectImport(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,xlsm,csv,txt|max:25600',
        ]);

        @set_time_limit(180);
        $uploadedFile = $request->file('file');
        $ext = strtolower($uploadedFile->getClientOriginalExtension() ?: 'xlsx');
        $token = (string) Str::uuid();
        $dir = storage_path('app/smart-imports');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        // Bersihkan berkas sementara yang lebih dari 2 jam
        foreach (glob($dir . '/*') ?: [] as $oldFile) {
            if (is_file($oldFile) && filemtime($oldFile) < time() - 7200) {
                @unlink($oldFile);
            }
        }

        $savedPath = $dir . DIRECTORY_SEPARATOR . $token . '.' . $ext;
        copy($uploadedFile->getRealPath(), $savedPath);

        $sheets = SimpleXlsxReader::inspectWorkbook($savedPath, $ext, 15);
        if (empty($sheets)) {
            @unlink($savedPath);

            return response()->json([
                'status' => 'error',
                'message' => 'File tidak terbaca atau seluruh sheet kosong. Pastikan file sudah di-Save di Excel.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'token' => $token,
            'ext' => $ext,
            'filename' => $uploadedFile->getClientOriginalName(),
            'sheets' => $sheets,
        ]);
    }

    public function importCustom(Request $request)
    {
        $request->validate([
            'token' => 'required|uuid',
            'sheet_name' => 'required|string|max:120',
            'header_row_index' => 'required|integer|min:0|max:50',
            'map' => 'required|array',
            'map.name' => 'required|integer|min:0',
        ], [
            'map.name.required' => 'Kolom "Nama Produk" wajib dipetakan terlebih dahulu.',
        ]);

        $token = $request->string('token')->toString();
        $dir = storage_path('app/smart-imports');
        $matches = glob($dir . DIRECTORY_SEPARATOR . $token . '.*') ?: [];
        if (empty($matches) || !is_file($matches[0])) {
            return redirect()->route('master.products.index')
                ->with('error', 'Sesi file import sudah kedaluwarsa. Silakan upload ulang file Anda.');
        }

        $filePath = $matches[0];
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $sheetName = $request->string('sheet_name')->toString();
        $headerRowIdx = (int) $request->input('header_row_index', 0);
        $colMap = $request->input('map', []);

        try {
            @set_time_limit(180);
            $import = new ProductsImport();
            $imageImporter = new ProductImagesImport();

            $sheets = SimpleXlsxReader::readSpreadsheetRows($filePath, $ext, [$sheetName]);
            if (empty($sheets)) {
                $allSheets = SimpleXlsxReader::readSpreadsheetRows($filePath, $ext);
                if (isset($allSheets[$sheetName])) {
                    $sheets = [$sheetName => $allSheets[$sheetName]];
                }
            }

            $rows = reset($sheets);
            if (!is_array($rows) || empty($rows)) {
                return redirect()->route('master.products.index')
                    ->with('error', "Sheet \"{$sheetName}\" kosong atau tidak dapat dibaca.");
            }

            DB::transaction(function () use ($import, $rows, $headerRowIdx, $colMap) {
                $import->importMappedSheet($rows, $headerRowIdx, $colMap);
            });

            if ($import->createdCount === 0 && $import->updatedCount === 0 && $import->categoriesSynced === 0 && $import->suppliersSynced === 0) {
                return redirect()->route('master.products.index')
                    ->with('error', 'Tidak ada baris produk yang masuk. Periksa kembali baris header & pilihan kolom Nama Produk.');
            }

            return redirect()->route('master.products.index')
                ->with('success', $this->buildImportSummaryMessage($import, $imageImporter));
        } catch (\Throwable $e) {
            return redirect()->route('master.products.index')
                ->with('error', 'Gagal memproses Smart Import: ' . $e->getMessage());
        } finally {
            @unlink($filePath);
        }
    }

    private function buildImportSummaryMessage(ProductsImport $import, ProductImagesImport $imageImporter): string
    {
        $parts = [];
        if ($import->createdCount > 0) {
            $parts[] = "{$import->createdCount} produk baru ditambahkan";
        }
        if ($import->updatedCount > 0) {
            $parts[] = "{$import->updatedCount} data/stok produk diperbarui";
        }
        if ($imageImporter->updatedCount > 0) {
            $parts[] = "{$imageImporter->updatedCount} foto produk berhasil dipasang";
        }
        if ($import->categoriesSynced > 0) {
            $parts[] = "{$import->categoriesSynced} kategori baru dibuat";
        }
        if ($import->suppliersSynced > 0) {
            $parts[] = "{$import->suppliersSynced} supplier baru dibuat";
        }
        if ($imageImporter->notFoundCount > 0) {
            $parts[] = "{$imageImporter->notFoundCount} kode gambar tidak ditemukan";
        }
        if ($import->skippedCount > 0 || $imageImporter->skippedCount > 0) {
            $skipped = $import->skippedCount + $imageImporter->skippedCount;
            $parts[] = "{$skipped} baris dilewati";
        }

        return 'Import selesai! ' . implode(', ', $parts) . '.';
    }

    public function importImagesBatch(Request $request)
    {
        $request->validate([
            'images' => 'required|array|min:1|max:200',
            'images.*' => 'required|file|mimes:png,jpg,jpeg,gif,webp,xlsx,xls|max:25600',
        ], [
            'images.required' => 'Pilih minimal 1 file foto atau file Excel (.xlsx).',
            'images.*.mimes' => 'Format file harus PNG, JPG, JPEG, GIF, WEBP, atau file Excel (.xlsx/.xls).',
            'images.*.max' => 'Ukuran maksimal tiap file adalah 25 MB.',
        ]);

        try {
            @set_time_limit(180);
            $dataImport = new ProductsImport();
            $imageImporter = new ProductImagesImport();
            $imageFiles = [];

            DB::transaction(function () use ($request, $dataImport, $imageImporter, &$imageFiles) {
                foreach ($request->file('images', []) as $file) {
                    $ext = strtolower($file->getClientOriginalExtension());
                    if (in_array($ext, ['xlsx', 'xls'], true)) {
                        $this->runProductDataImport($dataImport, $file, $file->getRealPath(), $ext);
                        $imageImporter->import($file->getRealPath());
                    } else {
                        $imageFiles[] = $file;
                    }
                }

                if (!empty($imageFiles)) {
                    $imageImporter->importBatchFiles($imageFiles);
                }
            });

            $hasUpdates = ($imageImporter->updatedCount > 0 || $dataImport->createdCount > 0 || $dataImport->updatedCount > 0);
            if (!$hasUpdates && $imageImporter->notFoundCount === 0 && $imageImporter->skippedCount === 0) {
                return redirect()->route('master.products.index')->with(
                    'error',
                    'Tidak ada gambar atau data produk yang terdeteksi. Pastikan gambar disisipkan lewat menu Insert -> Pictures di Excel, atau upload file PNG/JPG bernama kode barang.'
                );
            }

            return redirect()->route('master.products.index')->with(
                $hasUpdates ? 'success' : 'error',
                $this->buildImportSummaryMessage($dataImport, $imageImporter)
            );
        } catch (\Throwable $e) {
            return redirect()->route('master.products.index')->with('error', 'Gagal upload foto massal: ' . $e->getMessage());
        }
    }
}
