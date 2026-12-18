<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ControlCenterController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\DailyReportController;
use App\Http\Controllers\Finance\CashFlowController;
use App\Http\Controllers\Finance\CashLedgerController;
use App\Http\Controllers\Finance\WalletController;
use App\Http\Controllers\Fleet\AssetController;
use App\Http\Controllers\Fleet\TransportJobController;
use App\Http\Controllers\Fleet\VehicleController;
use App\Http\Controllers\Hr\AttendanceController;
use App\Http\Controllers\Hr\EmployeeController;
use App\Http\Controllers\Hr\PayrollController;
use App\Http\Controllers\Inventory\PurchaseOrderController;
use App\Http\Controllers\Inventory\PurchaseReturnController;
use App\Http\Controllers\Inventory\StockMutationController;
use App\Http\Controllers\Inventory\SupplierInvoiceController;
use App\Http\Controllers\Master\CategoryController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\CustomerRequestController;
use App\Http\Controllers\Master\OnlineUserController;
use App\Http\Controllers\Master\ProductController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\UnitController;
use App\Http\Controllers\Finance\AgentTransactionController;
use App\Http\Controllers\Inventory\JitPurchaseController;
use App\Http\Controllers\Pos\ManualProductController;
use App\Http\Controllers\Pos\CashSessionController;
use App\Http\Controllers\Pos\PosController;
use App\Http\Controllers\Project\ProjectController;
use App\Http\Controllers\PublicCatalogController;
use App\Http\Controllers\PublicOrderController;
use App\Http\Controllers\Report\SalesReportController;
use App\Http\Controllers\Setting\AccessController;
use App\Http\Controllers\Setting\BackupController;
use App\Http\Controllers\Setting\ChecklistTemplateController;
use App\Http\Controllers\Setting\SalesTargetController;
use App\Http\Controllers\Setting\StoreSettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->role === 'pelanggan'
            ? redirect()->route('catalog.index')
            : redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

// --- AUTH ---
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:15,1');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// --- MENU PUBLIK (KATALOG, CHECKOUT, TRACKING, AKUN PELANGGAN) ---
Route::get('/katalog', [PublicCatalogController::class, 'index'])->name('catalog.index');
Route::post('/katalog/cart-sync', [PublicCatalogController::class, 'syncCart'])->name('catalog.cart-sync');
Route::get('/katalog/checkout', [PublicCatalogController::class, 'checkoutForm'])->name('catalog.checkout');
Route::post('/katalog/checkout', [PublicCatalogController::class, 'storeOrder'])->name('catalog.store-order');
Route::get('/katalog/sukses/{order_code}', [PublicCatalogController::class, 'success'])->name('catalog.success');
Route::post('/katalog/pesanan/{order_code}/konfirmasi-bayar', [PublicCatalogController::class, 'confirmPayment'])->name('catalog.confirm-payment');
Route::get('/lacak-pesanan', [PublicCatalogController::class, 'track'])->name('catalog.track');

Route::get('/masuk', [CustomerAuthController::class, 'showLogin'])->name('customer.login');
Route::post('/masuk', [CustomerAuthController::class, 'login'])->middleware('throttle:15,1');
Route::get('/daftar', [CustomerAuthController::class, 'showRegister'])->name('customer.register');
Route::post('/daftar', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1');
Route::middleware('auth')->group(function () {
    Route::get('/akun', [CustomerAuthController::class, 'account'])->name('catalog.account');
    Route::put('/akun', [CustomerAuthController::class, 'updateProfile'])->name('catalog.account.update');
});

// --- MENU UTAMA (STAFF TOKO: OWNER / KEPALA TOKO / SUPER ADMIN / KASIR / GUDANG / DRIVER / KARYAWAN) ---
Route::middleware(['auth', 'role:owner,admin,super_admin,kasir,gudang,driver,karyawan'])->group(function () {

    // Dashboard & Ubah Password Pribadi Staff
    Route::get('/dashboard', [ControlCenterController::class, 'index'])->name('dashboard');
    Route::get('/akun/password', [LoginController::class, 'showChangePasswordForm'])->name('profile.password');
    Route::put('/akun/password', [LoginController::class, 'updatePassword'])->name('profile.password.update');
    Route::get('/qr-katalog', [PublicCatalogController::class, 'qrPoster'])
        ->middleware('role:owner,admin,super_admin,kasir')
        ->name('catalog.qr');

    // --- LAPORAN HARIAN & PENJUALAN (Disesuaikan otomatis per Role) ---
    Route::get('daily-reports/pos-summary', [DailyReportController::class, 'posSummary'])
        ->middleware('role:owner,admin,kasir')
        ->name('daily-reports.pos-summary');
    Route::get('daily-reports/export', [DailyReportController::class, 'export'])
        ->middleware('role:owner,admin')
        ->name('daily-reports.export');
    Route::resource('daily-reports', DailyReportController::class)->only(['index', 'create', 'store', 'update', 'destroy']);
    Route::post('daily-reports/{dailyReport}/verify', [DailyReportController::class, 'verify'])
        ->middleware('role:owner,admin')
        ->name('daily-reports.verify');

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('sales', [SalesReportController::class, 'index'])
            ->middleware('role:owner,admin,super_admin,kasir')
            ->name('sales.index');
        Route::get('sales/export', [SalesReportController::class, 'export'])
            ->middleware('role:owner,admin,kasir')
            ->name('sales.export');
    });

    // --- MASTER DATA OPERASIONAL KASIR & GUDANG (Kategori, Produk, Pelanggan, Pembeli Online, Supplier) ---
    Route::prefix('master')->name('master.')->group(function () {
        Route::middleware('role:owner,admin,super_admin,kasir,gudang')->group(function () {
            Route::resource('categories', CategoryController::class)->except(['show']);
            Route::get('products/template/download', [ProductController::class, 'downloadTemplate'])->name('products.template');
            Route::get('products/export/excel', [ProductController::class, 'export'])->name('products.export');
            Route::post('products/import', [ProductController::class, 'import'])->name('products.import');
            Route::post('products/import/inspect', [ProductController::class, 'inspectImport'])->name('products.import.inspect');
            Route::post('products/import/custom', [ProductController::class, 'importCustom'])->name('products.import.custom');
            Route::get('products/images/template', [ProductController::class, 'downloadImageTemplate'])->name('products.images.template');
            Route::post('products/images/import', [ProductController::class, 'importImages'])->name('products.images.import');
            Route::post('products/images/batch', [ProductController::class, 'importImagesBatch'])->name('products.images.batch');
            Route::get('products/barcode/print', [ProductController::class, 'barcodeIndex'])->name('products.barcode');
            Route::post('products/barcode/generate', [ProductController::class, 'generateBarcodes'])->name('products.barcode.generate');
            Route::resource('products', ProductController::class)->except(['show']);
            Route::resource('units', UnitController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::get('customer-requests', [CustomerRequestController::class, 'index'])->name('customer-requests.index');
            Route::post('customer-requests', [CustomerRequestController::class, 'store'])->name('customer-requests.store');
            Route::post('customer-requests/{customerRequest}/status', [CustomerRequestController::class, 'updateStatus'])->name('customer-requests.status');
            Route::delete('customer-requests/{customerRequest}', [CustomerRequestController::class, 'destroy'])->name('customer-requests.destroy');
        });

        Route::middleware('role:owner,admin,super_admin,kasir')->group(function () {
            Route::post('customers/import', [CustomerController::class, 'import'])->name('customers.import');
            Route::resource('customers', CustomerController::class);
        });

        Route::middleware('role:owner,admin,kasir')->group(function () {
            Route::post('customers/{customer}/deposit', [CustomerController::class, 'addDeposit'])->name('customers.deposit');
            Route::post('customers/{customer}/debt', [CustomerController::class, 'recordDebt'])->name('customers.debt');
        });

        // User Pembeli Online (Terpisah total dari Data Karyawan)
        Route::middleware('role:owner,admin,super_admin')->prefix('online-users')->name('online-users.')->group(function () {
            Route::get('/', [OnlineUserController::class, 'index'])->name('index');
            Route::post('/{user}/toggle-status', [OnlineUserController::class, 'toggleStatus'])->name('toggle');
            Route::delete('/{user}', [OnlineUserController::class, 'destroy'])->name('destroy');
        });

        // Master Supplier khusus Owner / Kepala Toko / Super Admin / Gudang
        Route::resource('suppliers', SupplierController::class)->middleware('role:owner,admin,super_admin,gudang');
    });

    // --- INVENTORY & PEMBELIAN (Khusus Owner / Kepala Toko / Super Admin / Kasir / Gudang) ---
    Route::middleware('role:owner,admin,super_admin,kasir,gudang')->prefix('inventory')->name('inventory.')->group(function () {
        Route::resource('po', PurchaseOrderController::class)->except(['show', 'destroy']);
        Route::post('po/{po}/receive', [PurchaseOrderController::class, 'receive'])->name('po.receive');
        Route::post('po/{po}/cancel', [PurchaseOrderController::class, 'cancel'])->name('po.cancel');
        Route::get('po/{po}/print', [PurchaseOrderController::class, 'printPo'])->name('po.print');
        Route::get('/supplier-invoices', [SupplierInvoiceController::class, 'index'])->name('invoices.index');
        Route::middleware('role:owner,admin,kasir,gudang')->group(function () {
            Route::post('/supplier-invoices', [SupplierInvoiceController::class, 'store'])->name('invoices.store');
            Route::post('/supplier-invoices/{invoice}/pay', [SupplierInvoiceController::class, 'pay'])->name('invoices.pay');
        });
        Route::resource('returns', PurchaseReturnController::class)->only(['index', 'create', 'store']);
        Route::get('/stock-mutations', [StockMutationController::class, 'index'])->name('stock.index');
        Route::get('/stock-mutations/export', [StockMutationController::class, 'export'])->name('stock.export');
        Route::post('/stock-mutations/opname', [StockMutationController::class, 'opname'])->name('stock.opname');
        Route::post('/stock-mutations/batch-opname', [StockMutationController::class, 'batchOpname'])->name('stock.batch-opname');
        Route::get('/jit', [JitPurchaseController::class, 'index'])->name('jit.index');
        Route::middleware('role:owner,admin,kasir,gudang')->group(function () {
            Route::post('/jit', [JitPurchaseController::class, 'store'])->name('jit.store');
            Route::post('/jit/{jitPurchase}/status', [JitPurchaseController::class, 'updateStatus'])->name('jit.status');
            Route::delete('/jit/{jitPurchase}', [JitPurchaseController::class, 'destroy'])->name('jit.destroy');
        });
    });

    // --- POS & KASIR (Khusus Owner / Kepala Toko / Super Admin / Kasir) ---
    Route::middleware('role:owner,admin,super_admin,kasir')->prefix('kasir')->name('pos.')->group(function () {
        Route::get('sesi', [CashSessionController::class, 'index'])->name('session.index');
        Route::post('sesi/buka', [CashSessionController::class, 'open'])->name('session.open');
        Route::get('/kembali-ke-sistem', [CashSessionController::class, 'exitFullscreen'])->name('exit-fullscreen');
        Route::get('/barang-manual', [ManualProductController::class, 'index'])->name('manual-products.index');
        Route::post('/barang-manual', [ManualProductController::class, 'store'])->name('manual-products.store');
        Route::put('/barang-manual/{manualProduct}', [ManualProductController::class, 'update'])->name('manual-products.update');
        Route::delete('/barang-manual/{manualProduct}', [ManualProductController::class, 'destroy'])->name('manual-products.destroy');
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::get('/produk', [PosController::class, 'searchProducts'])->name('products.search');
        Route::post('/checkout', [PosController::class, 'store'])->name('store');
        Route::get('/struk/{sale}', [PosController::class, 'receipt'])->name('receipt');
        Route::get('/struk/{sale}/escpos', [PosController::class, 'escpos'])->name('receipt.escpos');
        Route::post('/struk/{sale}/thermal-print', [PosController::class, 'thermalPrint'])->name('receipt.thermal-print');
        Route::post('/buka-laci', [PosController::class, 'openDrawer'])->name('open-drawer');
        Route::post('/struk/{sale}/void', [PosController::class, 'voidSale'])->name('void');
        Route::post('/tutup-kasir', [CashSessionController::class, 'close'])->name('session.close');
    });

    // --- PESANAN ONLINE ---
    Route::middleware('role:owner,admin,super_admin,kasir,gudang')->group(function () {
        Route::get('/public-orders', [PublicOrderController::class, 'index'])->name('public-orders.index');
        Route::get('/public-orders/pending-count', [PublicOrderController::class, 'pendingCount'])->name('public-orders.pending-count');
        Route::get('/public-orders/{order}/print', [PublicOrderController::class, 'printSlip'])->name('public-orders.print');
        Route::post('/public-orders/{order}/process', [PublicOrderController::class, 'process'])->name('public-orders.process');
        Route::post('/public-orders/{order}/status', [PublicOrderController::class, 'updateStatus'])->name('public-orders.status');
    });
    Route::post('/public-orders/{order}/verify-payment', [PublicOrderController::class, 'verifyPayment'])
        ->middleware('role:owner,admin,kasir')
        ->name('public-orders.verify-payment');

    // --- FINANCE (Dilarang untuk Super Admin) ---
    Route::prefix('finance')->name('finance.')->group(function () {
        // Buku Kas bisa diakses Owner, Kepala Toko, dan Kasir untuk kas kecil shift
        Route::middleware('role:owner,admin,kasir')->group(function () {
            Route::get('cash-ledger/export', [CashLedgerController::class, 'export'])->name('cash-ledger.export');
            Route::resource('cash-ledger', CashLedgerController::class)->except(['show', 'edit', 'update']);
            Route::get('agent-transactions', [AgentTransactionController::class, 'index'])->name('agent-transactions.index');
            Route::post('agent-transactions', [AgentTransactionController::class, 'store'])->name('agent-transactions.store');
            Route::delete('agent-transactions/{agentTransaction}', [AgentTransactionController::class, 'destroy'])->name('agent-transactions.destroy');
        });

        // Dompet Multi-Rekening & Arus Kas khusus Owner / Kepala Toko
        Route::middleware('role:owner,admin')->group(function () {
            Route::get('wallets', [WalletController::class, 'index'])->name('wallets.index');
            Route::post('wallets', [WalletController::class, 'store'])->name('wallets.store');
            Route::put('wallets/{wallet}', [WalletController::class, 'update'])->name('wallets.update');
            Route::delete('wallets/{wallet}', [WalletController::class, 'destroy'])->name('wallets.destroy');
            Route::post('wallets/transfer', [WalletController::class, 'transfer'])->name('wallets.transfer');
            Route::get('cash-flow', [CashFlowController::class, 'index'])->name('cash-flow.index');
        });
    });

    // --- HR (SDM & PAYROLL) ---
    Route::prefix('hr')->name('hr.')->group(function () {
        // Absensi pribadi & Scan QR bisa diakses semua staff
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
        Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');
        Route::post('/attendance/scan-qr', [AttendanceController::class, 'scanQr'])->name('attendance.scan-qr');

        // Rekap Absensi, Kiosk QR & Data Karyawan (tanpa nominal gaji untuk Super Admin)
        Route::middleware('role:owner,admin,super_admin')->group(function () {
            Route::get('/attendance/qr-kiosk', [AttendanceController::class, 'qrKiosk'])->name('attendance.qr-kiosk');
            Route::post('/attendance/qr-refresh', [AttendanceController::class, 'refreshQr'])->name('attendance.qr-refresh');
            Route::post('/attendance/mark-status', [AttendanceController::class, 'markStatus'])->name('attendance.mark-status');
            Route::post('/attendance/sync-alpha', [AttendanceController::class, 'syncAlpha'])->name('attendance.sync-alpha');
            Route::resource('/employees', EmployeeController::class)->except(['show']);
            Route::post('/employees/import', [EmployeeController::class, 'import'])->name('employees.import');
        });

        // Payroll, Slip Gaji & Export Rekap Gaji khusus Owner / Kepala Toko (Dilarang untuk Super Admin)
        Route::middleware('role:owner,admin')->group(function () {
            Route::get('/attendance/export-monthly', [AttendanceController::class, 'exportMonthly'])->name('attendance.export-monthly');
            Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
            Route::get('/payroll/export', [PayrollController::class, 'export'])->name('payroll.export');
            Route::post('/payroll/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
            Route::put('/payroll/salary-config/{employee}', [PayrollController::class, 'updateSalaryConfig'])->name('payroll.salary-config');
            Route::put('/payroll/{payroll}/bonus', [PayrollController::class, 'updateBonus'])->name('payroll.bonus');
            Route::post('/payroll/{payroll}/pay', [PayrollController::class, 'markPaid'])->name('payroll.pay');
            Route::get('/payroll/{payroll}/slip', [PayrollController::class, 'slip'])->name('payroll.slip');
        });
    });

    // --- FLEET (ARMADA & PENGIRIMAN) ---
    Route::prefix('fleet')->name('fleet.')->group(function () {
        // Baca daftar armada, perjalanan, surat jalan & selesai antar (termasuk Driver)
        Route::middleware('role:owner,admin,super_admin,gudang,driver')->group(function () {
            Route::get('vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
            Route::get('jobs', [TransportJobController::class, 'index'])->name('jobs.index');
            Route::post('jobs/{job}/complete', [TransportJobController::class, 'complete'])->name('jobs.complete');
            Route::get('jobs/{job}/waybill', [TransportJobController::class, 'waybill'])->name('jobs.waybill');
        });

        // Kelola armada, tarif ongkir & buat/edit/hapus tugas armada (tanpa Driver)
        Route::middleware('role:owner,admin,super_admin,gudang')->group(function () {
            Route::resource('vehicles', VehicleController::class)->except(['index', 'show']);
            Route::post('jobs/import', [TransportJobController::class, 'import'])->name('jobs.import');
            Route::post('rates', [TransportJobController::class, 'storeRate'])->name('rates.store');
            Route::delete('rates/{rate}', [TransportJobController::class, 'destroyRate'])->name('rates.destroy');
            Route::resource('jobs', TransportJobController::class)->except(['index', 'show']);
        });

        // Register Aset & Nilai Penyusutan (Hanya Owner, Kepala Toko & Super Admin)
        Route::middleware('role:owner,admin,super_admin')->group(function () {
            Route::post('assets/checklists', [AssetController::class, 'storeChecklist'])->name('assets.checklists.store');
            Route::delete('assets/checklists/{checklist}', [AssetController::class, 'destroyChecklist'])->name('assets.checklists.destroy');
            Route::resource('assets', AssetController::class)->except(['show']);
        });
    });

    // --- PROJECT & MATERIAL (Khusus Owner / Kepala Toko / Super Admin) ---
    Route::middleware('role:owner,admin,super_admin')->prefix('project')->name('project.')->group(function () {
        Route::post('projects/import', [ProjectController::class, 'import'])->name('projects.import');
        Route::resource('projects', ProjectController::class);
        Route::post('projects/{project}/materials', [ProjectController::class, 'storeMaterial'])->name('projects.materials.store');
        Route::post('projects/{project}/materials/return', [ProjectController::class, 'returnMaterial'])->name('projects.materials.return');
        Route::post('projects/{project}/payments', [ProjectController::class, 'recordPayment'])
            ->middleware('role:owner,admin')
            ->name('projects.payments.store');
        Route::post('projects/{project}/loans', [ProjectController::class, 'storeLoan'])
            ->middleware('role:owner,admin')
            ->name('projects.loans.store');
        Route::post('projects/loans/{loan}/pay', [ProjectController::class, 'payLoan'])
            ->middleware('role:owner,admin')
            ->name('projects.loans.pay');
        Route::get('projects/{project}/invoice', [ProjectController::class, 'printInvoice'])->name('projects.invoice');
    });

    // --- SETTING & AKSES ---
    Route::prefix('setting')->name('setting.')->group(function () {
        Route::middleware('role:owner,admin,super_admin')->group(function () {
            Route::get('/checklists', [ChecklistTemplateController::class, 'index'])->name('checklists.index');
            Route::post('/checklists', [ChecklistTemplateController::class, 'store'])->name('checklists.store');
            Route::put('/checklists/{checklist}', [ChecklistTemplateController::class, 'update'])->name('checklists.update');
            Route::delete('/checklists/{checklist}', [ChecklistTemplateController::class, 'destroy'])->name('checklists.destroy');
        });

        Route::middleware('role:owner,super_admin')->group(function () {
            Route::get('/access', [AccessController::class, 'index'])->name('access.index');
            Route::post('/access', [AccessController::class, 'store'])->name('access.store');
            Route::put('/access/{user}', [AccessController::class, 'update'])->name('access.update');
            Route::put('/access/{user}/menus', [AccessController::class, 'updateMenus'])->name('access.menus');
            Route::post('/access/{user}/toggle-status', [AccessController::class, 'toggleStatus'])->name('access.toggle');
        });

        Route::middleware('role:owner,admin')->group(function () {
            Route::get('/targets', [SalesTargetController::class, 'index'])->name('targets.index');
            Route::post('/targets', [SalesTargetController::class, 'store'])->name('targets.store');
            Route::delete('/targets/{target}', [SalesTargetController::class, 'destroy'])->name('targets.destroy');
            Route::post('/period-locks', [SalesTargetController::class, 'storeLock'])->name('period-locks.store');
            Route::post('/period-locks/{periodLock}/toggle', [SalesTargetController::class, 'toggleLock'])->name('period-locks.toggle');

            Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
            Route::get('/backup/export-reports', [BackupController::class, 'exportReports'])->name('backup.export-reports');
            Route::get('/backup/download-sql', [BackupController::class, 'downloadSql'])->name('backup.download-sql');
            Route::post('/backup/run-auto', [BackupController::class, 'runBackupNow'])->name('backup.run');
            Route::get('/backup/file/{filename}', [BackupController::class, 'downloadBackupFile'])->name('backup.download-file');
            Route::delete('/backup/file/{filename}', [BackupController::class, 'deleteBackupFile'])->name('backup.delete-file');

            Route::get('/store', [StoreSettingController::class, 'index'])->name('store.index');
            Route::put('/store', [StoreSettingController::class, 'update'])->name('store.update');
            Route::put('/store/thermal', [StoreSettingController::class, 'updateThermal'])->name('store.thermal');
            Route::post('/store/thermal-test', [StoreSettingController::class, 'testThermal'])->name('store.thermal-test');
        });
    });
});
