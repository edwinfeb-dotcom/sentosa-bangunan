<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\CashLedger;
use App\Models\CashSession;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Payroll;
use App\Models\Product;
use App\Models\Project;
use App\Models\PublicOrder;
use App\Models\SalesTarget;
use App\Models\StockLedger;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SentosaAppTest extends TestCase
{
    use DatabaseTransactions;

    private function createStaffUser(string $role = 'owner'): User
    {
        return User::create([
            'name' => 'Test ' . ucfirst($role),
            'email' => $role . '_' . Str::random(6) . '@sentosa.test',
            'password' => Hash::make('password'),
            'role' => $role,
            'daily_salary' => 100000,
        ]);
    }

    public function test_public_catalog_checkout_tracking_and_customer_account(): void
    {
        $category = Category::create(['name' => 'Semen Test', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Semen Test 50Kg',
            'unit' => 'Sak',
            'purchase_price' => 50000,
            'selling_price' => 65000,
            'stock_minimum' => 5,
            'is_active' => true,
        ]);

        $owner = $this->createStaffUser('owner');
        StockLedger::create([
            'product_id' => $product->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'qty' => 20,
            'stock_before' => 0,
            'stock_after' => 20,
            'description' => 'Initial Stock',
        ]);

        // Public catalog search & filter
        $this->get(route('catalog.index', ['search' => 'Semen Test', 'sort' => 'price_asc']))
            ->assertStatus(200)
            ->assertSee('Semen Test 50Kg');

        // Customer registration
        $this->post(route('customer.register'), [
            'name' => 'Pembeli Baru',
            'email' => 'pembeli_' . Str::random(5) . '@mail.test',
            'phone' => '081234567890',
            'address' => 'Jl. Merdeka No. 1',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('catalog.account'));

        // Customer cannot access ERP dashboard
        $this->get(route('dashboard'))->assertStatus(403);

        // Cart sync to DB
        $this->postJson(route('catalog.cart-sync'), [
            'cart' => [['id' => $product->id, 'qty' => 2]],
        ])->assertOk()->assertJson(['status' => 'synced']);

        // Store order with ongkir (2 * 65.000 = 130.000 < 1.000.000 => + 25.000)
        $response = $this->post(route('catalog.store-order'), [
            'customer_name' => 'Pembeli Baru',
            'phone' => '081234567890',
            'shipping_method' => 'antar',
            'address' => 'Jl. Merdeka No. 1',
            'payment_method' => 'transfer',
            'cart_data' => json_encode([['id' => $product->id, 'qty' => 2]]),
        ]);

        $order = PublicOrder::latest('id')->first();
        $this->assertNotNull($order);
        $this->assertEquals(25000.0, (float) $order->shipping_cost);
        $this->assertEquals(155000.0, (float) $order->total_amount);
        $response->assertRedirect(route('catalog.success', $order->order_code));

        // Track order publicly
        $this->get(route('catalog.track', ['order_code' => $order->order_code]))
            ->assertStatus(200)
            ->assertSee($order->order_code);
    }

    public function test_staff_dashboard_pos_and_all_new_erp_modules(): void
    {
        $owner = $this->createStaffUser('owner');
        $this->actingAs($owner);

        // Setup product & stock
        $category = Category::create(['name' => 'Material Uji', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'barcode' => 'BRG-' . Str::random(6),
            'name' => 'Cat Tembok 5Kg',
            'unit' => 'Pail',
            'purchase_price' => 100000,
            'selling_price' => 130000,
            'stock_minimum' => 2,
            'is_active' => true,
        ]);
        StockLedger::create([
            'product_id' => $product->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'qty' => 50,
            'stock_before' => 0,
            'stock_after' => 50,
            'description' => 'Initial Stock',
        ]);

        // Sales Target & Dashboard
        $this->post(route('setting.targets.store'), [
            'month' => now('Asia/Pontianak')->month,
            'year' => now('Asia/Pontianak')->year,
            'target_amount' => 10000000,
        ])->assertRedirect();
        $this->assertDatabaseHas('sales_targets', ['target_amount' => 10000000]);

        $this->get(route('dashboard'))->assertStatus(200)->assertSee('Progress Target Penjualan');

        // Open POS & Checkout
        $this->post(route('pos.session.open'), ['opening_balance' => 100000])->assertRedirect(route('pos.index'));
        $this->get(route('pos.index'))->assertStatus(200);

        $this->postJson(route('pos.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [['product_id' => $product->id, 'qty' => 3]],
            'payment_method' => 'cash',
            'paid_amount' => 400000,
        ])->assertOk()->assertJson(['status' => 'success']);

        $this->assertEquals(47, $product->fresh()->current_stock);

        // Sales Report
        $this->get(route('reports.sales.index'))->assertStatus(200)->assertSee('Cat Tembok 5Kg');

        // Supplier, Invoice, and Purchase Return (cut_debt)
        $supplier = Supplier::create(['name' => 'PT Pemasok Uji', 'is_active' => true]);
        SupplierInvoice::create([
            'supplier_id' => $supplier->id,
            'invoice_number' => 'INV-SUP-001',
            'total_amount' => 500000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $this->post(route('inventory.returns.store'), [
            'return_number' => 'RET-TEST-' . Str::random(4),
            'supplier_id' => $supplier->id,
            'return_date' => date('Y-m-d'),
            'resolution' => 'cut_debt',
            'items' => [
                ['product_id' => $product->id, 'qty' => 2, 'price' => 100000, 'reason' => 'Kaleng penyok'],
            ],
        ])->assertRedirect(route('inventory.returns.index'));

        $this->assertEquals(45, $product->fresh()->current_stock);
        $this->assertDatabaseHas('supplier_invoices', ['invoice_number' => 'INV-SUP-001', 'paid_amount' => 200000, 'status' => 'partial']);

        // Wallets & Transfer & Cash Flow
        $wallets = Wallet::take(2)->get();
        $this->assertCount(2, $wallets);
        $this->post(route('finance.wallets.transfer'), [
            'from_wallet_id' => $wallets[0]->id,
            'to_wallet_id' => $wallets[1]->id,
            'amount' => 50000,
            'date' => date('Y-m-d'),
        ])->assertRedirect();
        $this->get(route('finance.wallets.index'))->assertStatus(200);
        $this->get(route('finance.cash-flow.index'))->assertStatus(200);

        // Payroll Bonus & Mark Paid
        $emp = $this->createStaffUser('karyawan');
        $payroll = Payroll::create([
            'user_id' => $emp->id,
            'month' => 11,
            'year' => 2026,
            'basic_salary' => 2000000,
            'allowance' => 0,
            'deduction' => 100000,
            'net_salary' => 1900000,
            'status' => 'draft',
        ]);
        $this->put(route('hr.payroll.bonus', $payroll->id), [
            'allowance' => 250000,
            'bonus_notes' => 'Bonus rajin',
        ])->assertRedirect();
        $this->assertEquals(2150000, (float) $payroll->fresh()->net_salary);

        $this->post(route('hr.payroll.pay', $payroll->id), ['wallet_id' => $wallets[0]->id])->assertRedirect();
        $this->assertEquals('paid', $payroll->fresh()->status);

        // Asset Register & Depreciation
        $this->post(route('fleet.assets.store'), [
            'code' => 'AST-TEST-' . Str::random(4),
            'name' => 'Komputer Kasir Utama',
            'category' => 'IT',
            'purchase_date' => date('Y-m-d'),
            'purchase_price' => 6000000,
            'useful_life_years' => 5,
            'residual_value' => 0,
            'condition' => 'baik',
        ])->assertRedirect(route('fleet.assets.index'));
        $this->get(route('fleet.assets.index'))->assertStatus(200)->assertSee('Komputer Kasir Utama');

        // Project & Material Realization
        $contractor = Customer::create(['name' => 'CV Kontraktor', 'type' => 'kontraktor', 'is_active' => true]);
        $project = Project::create([
            'customer_id' => $contractor->id,
            'name' => 'Renovasi Ruko 3 Lantai',
            'budget' => 5000000,
            'start_date' => date('Y-m-d'),
            'status' => 'active',
        ]);
        $this->post(route('project.projects.materials.store', $project->id), [
            'product_id' => $product->id,
            'qty' => 5,
            'unit_price' => 130000,
            'used_date' => date('Y-m-d'),
        ])->assertRedirect();
        $this->assertEquals(40, $product->fresh()->current_stock);
        $this->get(route('project.projects.show', $project->id))->assertStatus(200)->assertSee('Renovasi Ruko 3 Lantai');

        // Checklist Templates & Backup SQL
        $this->get(route('setting.checklists.index'))->assertStatus(200);
        $this->get(route('daily-reports.create'))->assertStatus(200);
        $this->get(route('daily-reports.index'))->assertStatus(200);
        $this->get(route('setting.backup.index'))->assertStatus(200);
        $this->get(route('setting.backup.download-sql'))->assertStatus(200);

        // Smoke-check all remaining ERP screens render cleanly
        $this->get(route('public-orders.index'))->assertStatus(200);
        $this->get(route('master.categories.index'))->assertStatus(200);
        $this->get(route('master.products.index'))->assertStatus(200);
        $this->get(route('master.products.barcode'))->assertStatus(200);
        $this->get(route('master.suppliers.index'))->assertStatus(200);
        $this->get(route('master.customers.index'))->assertStatus(200);
        $this->get(route('inventory.po.index'))->assertStatus(200);
        $this->get(route('inventory.po.create'))->assertStatus(200);
        $this->get(route('inventory.invoices.index'))->assertStatus(200);
        $this->get(route('inventory.returns.index'))->assertStatus(200);
        $this->get(route('inventory.returns.create'))->assertStatus(200);
        $this->get(route('finance.cash-ledger.index'))->assertStatus(200);
        $this->get(route('finance.cash-ledger.create'))->assertStatus(200);
        $this->get(route('hr.attendance.index'))->assertStatus(200);
        $this->get(route('hr.employees.index'))->assertStatus(200);
        $this->get(route('hr.payroll.index'))->assertStatus(200);
        $this->get(route('hr.payroll.slip', $payroll->id))->assertStatus(200);
        $this->get(route('fleet.vehicles.index'))->assertStatus(200);
        $this->get(route('fleet.jobs.index'))->assertStatus(200);
        $this->get(route('fleet.jobs.create'))->assertStatus(200);
        $this->get(route('project.projects.index'))->assertStatus(200);
        $this->get(route('setting.access.index'))->assertStatus(200);

        // Owner can create a new Kasir account from Akses & Sandi
        $newKasirEmail = 'kasir_new_' . Str::random(4) . '@sentosa.test';
        $this->post(route('setting.access.store'), [
            'name' => 'Kasir Baru',
            'email' => $newKasirEmail,
            'role' => 'kasir',
            'password' => 'kasir123',
        ])->assertRedirect(route('setting.access.index'));

        $this->post('/logout');
        $this->post('/login', [
            'email' => $newKasirEmail,
            'password' => 'kasir123',
        ])->assertRedirect('/dashboard');
    }

    public function test_kasir_dedicated_workspace_and_role_restrictions(): void
    {
        $kasir = $this->createStaffUser('kasir');
        $this->actingAs($kasir);

        // Dedicated Kasir Dashboard & Sidebar
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Workspace Khusus Kasir')
            ->assertSee('MODE KASIR')
            ->assertDontSee('Akses & Sandi')
            ->assertDontSee('Payroll & Bonus');

        // Allowed Kasir operational menus
        $this->get(route('reports.sales.index'))->assertStatus(200);
        $this->get(route('pos.session.index'))->assertStatus(200);
        $this->get(route('public-orders.index'))->assertStatus(200);
        $this->get(route('master.categories.index'))->assertStatus(200);
        $this->get(route('master.products.index'))->assertStatus(200);
        $this->get(route('master.customers.index'))->assertStatus(200);
        $this->get(route('inventory.po.index'))->assertStatus(200);
        $this->get(route('inventory.invoices.index'))->assertStatus(200);
        $this->get(route('inventory.returns.index'))->assertStatus(200);
        $this->get(route('finance.cash-ledger.index'))->assertStatus(200);
        $this->get(route('daily-reports.index'))->assertStatus(200);
        $this->get(route('hr.attendance.index'))->assertStatus(200);

        // Restricted Owner/Admin menus must return 403
        $this->get(route('hr.payroll.index'))->assertStatus(403);
        $this->get(route('hr.employees.index'))->assertStatus(403);
        $this->get(route('finance.wallets.index'))->assertStatus(403);
        $this->get(route('finance.cash-flow.index'))->assertStatus(403);
        $this->get(route('fleet.assets.index'))->assertStatus(403);
        $this->get(route('project.projects.index'))->assertStatus(403);
        $this->get(route('setting.targets.index'))->assertStatus(403);
        $this->get(route('setting.access.index'))->assertStatus(403);
        $this->get(route('setting.backup.index'))->assertStatus(403);
    }

    public function test_product_excel_template_export_and_import_with_initial_stock(): void
    {
        $owner = $this->createStaffUser('owner');
        $this->actingAs($owner);

        // Template & Export downloads succeed
        $this->get(route('master.products.template'))->assertStatus(200);
        $this->get(route('master.products.export'))->assertStatus(200);

        // CSV upload import creates products, auto-creates category, and records initial stock
        $csvContent = implode("\n", [
            'nama_produk,kategori,barcode,satuan,harga_beli,harga_jual,minimal_stok,stok_awal,deskripsi',
            '"Besi Beton 10mm","Besi & Baja","899000111222","Batang","Rp 62.000","Rp 75.000",10,45,"Besi SNI full"',
            '"Paku Kayu 5cm","Perkakas","899000111333","Kg",18000,24000,5,30,"Paku bangunan"',
        ]);

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('produk.csv', $csvContent);

        $this->post(route('master.products.import'), ['file' => $file])
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');

        $besi = Product::where('barcode', '899000111222')->first();
        $this->assertNotNull($besi);
        $this->assertEquals(62000.0, (float) $besi->purchase_price);
        $this->assertEquals(75000.0, (float) $besi->selling_price);
        $this->assertEquals(45, $besi->current_stock);
    }

    public function test_owner_template_19_column_and_master_csv_import(): void
    {
        $owner = $this->createStaffUser('owner');
        $this->actingAs($owner);

        // 1. Test Template 19-Kolom Owner (termasuk baris petunjuk di atas header & kalkulasi margin K50)
        $ownerTemplateCsv = implode("\n", [
            '"Wajib (01-16)","Wajib (Nama)","Wajib (Modal)","Opsional","Opsional","Opsional","Opsional","Opsional","Opsional","Opsional","Wajib","Isi 1","Wajib","Opsional","Opsional","Opsional","Opsional","Opsional","Opsional"',
            '"ID Kategori Angka","Nama Barang","Harga Beli","Nama Gudang","Nama Rak","Nama Supplier Utama","Nama Supplier 2","Stok Awal","Batas Minimum Stok","Target Maksimum Stok","Satuan 1 Terbesar","Rasio 1 (Harus 1)","Kode Margin 1 (Cth: K5)","Satuan 2 Sedang","Rasio 2 Ke Satuan 3","Kode Margin 2","Satuan 3 Terkecil","Rasio 3 Isi 1","Kode Margin 3"',
            '10,"Kawat Loket Test Owner 1/2x180",240000,"Gudang Utama","K4","PT Kawat Nusantara Test","",12,3,25,"ROLL",1,"K50","METER",42,"K50","","",""',
        ]);

        $templateFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('template_owner.csv', $ownerTemplateCsv);
        $this->post(route('master.products.import'), ['file' => $templateFile])
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');

        $kawat = Product::with(['category', 'supplier'])->where('name', 'Kawat Loket Test Owner 1/2x180')->first();
        $this->assertNotNull($kawat);
        $this->assertEquals('10', $kawat->category->code);
        $this->assertEquals('KAWAT, JARING DAN PENGIKAT', $kawat->category->name);
        $this->assertEquals('PT Kawat Nusantara Test', $kawat->supplier?->name);
        $this->assertEquals('Gudang Utama', $kawat->warehouse_name);
        $this->assertEquals('K4', $kawat->rack_location);
        $this->assertEquals(240000.0, (float) $kawat->purchase_price);
        $this->assertEquals('K50', $kawat->margin_code);
        $this->assertEquals(360000.0, (float) $kawat->selling_price);
        $this->assertEquals('METER', $kawat->secondary_unit);
        $this->assertEquals(42.0, (float) $kawat->secondary_ratio);
        $this->assertEquals(9000.0, (float) $kawat->secondary_price);
        $this->assertEquals(12, $kawat->current_stock);

        // 2. Test Master CSV Owner (Kategori + Supplier + Tabel Item Master)
        $masterCsv = implode("\n", [
            '"KODE","KATEGORI"',
            '"04","SELANG, PEMIPAAN & ACC"',
            '"",""',
            '"KODE","SUPLAYER / DISTRIBUTOR","HP"',
            '"SUP01","PT Pipa Sentosa Test","0812999888"',
            '"",""',
            '"NO","KTG","ID ITEM / BARCODE","ITEM","SATUAN","RUMUS","MODAL","KODE","HARGA JUAL","RAK","MAX","MIN","STOK"',
            '1,"04","899777666555","PIPA RUCIKA 4 INCH TEST","BTG","74000","Rp 74.000","K7,5","Rp 80.000","R-04",20,5,14',
        ]);

        $masterFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('master_owner.csv', $masterCsv);
        $this->post(route('master.products.import'), ['file' => $masterFile])
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');

        $pipa = Product::with('category')->where('barcode', '899777666555')->first();
        $this->assertNotNull($pipa);
        $this->assertEquals('PIPA RUCIKA 4 INCH TEST', $pipa->name);
        $this->assertEquals('04', $pipa->category->code);
        $this->assertEquals(74000.0, (float) $pipa->purchase_price);
        $this->assertEquals('K7,5', $pipa->margin_code);
        $this->assertEquals(80000.0, (float) $pipa->selling_price);
        $this->assertEquals('R-04', $pipa->rack_location);
        $this->assertEquals(20, $pipa->stock_maximum);
        $this->assertEquals(5, $pipa->stock_minimum);
        $this->assertEquals(14, $pipa->current_stock);

        // 3. Test Upload File .xlsx asli untuk data produk tanpa butuh ZipArchive
        $xlsxSpreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $xlsxSpreadsheet->getActiveSheet()->fromArray([
            ['nama_produk', 'kategori', 'barcode', 'satuan', 'harga_beli', 'harga_jual', 'minimal_stok', 'stok_awal', 'deskripsi'],
            ['Cat Dasar Test XLSX', 'CAT DAN KERAMIK & FINISHING', '899888777111', 'Kaleng', 45000, 60000, 5, 18, 'Upload dari .xlsx murni'],
        ]);
        $xlsxTemp = tempnam(sys_get_temp_dir(), 'sb_prod_') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($xlsxSpreadsheet))->save($xlsxTemp);

        $xlsxUpload = new \Illuminate\Http\UploadedFile(
            $xlsxTemp,
            'Produk_Import.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->post(route('master.products.import'), ['file' => $xlsxUpload])
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');
        @unlink($xlsxTemp);

        $catDasar = Product::where('barcode', '899888777111')->first();
        $this->assertNotNull($catDasar);
        $this->assertEquals(60000.0, (float) $catDasar->selling_price);
        $this->assertEquals(18, $catDasar->current_stock);
    }

    public function test_qr_attendance_monthly_recap_and_full_salary_alpha_deduction(): void
    {
        $owner = $this->createStaffUser('owner');
        $karyawan = $this->createStaffUser('karyawan');

        // 1. Owner/Admin membuka Cetak Poster QR Permanen dan QR Harian
        $this->actingAs($owner);
        $this->get(route('hr.attendance.qr-kiosk'))
            ->assertStatus(200)
            ->assertSee('POSTER QR PERMANEN');
        $this->get(route('hr.attendance.qr-kiosk', ['mode' => 'daily']))->assertStatus(200);

        $qrSession = \App\Models\AttendanceQrSession::where('type', 'permanent')
            ->where('is_active', true)
            ->latest('id')
            ->first();
        $this->assertNotNull($qrSession);

        // Refresh QR Poster menghasilkan token permanen baru dan menonaktifkan token poster lama
        $oldToken = $qrSession->token;
        $this->post(route('hr.attendance.qr-refresh'), ['type' => 'permanent'])->assertRedirect();
        $newQrSession = \App\Models\AttendanceQrSession::where('type', 'permanent')
            ->where('is_active', true)
            ->latest('id')
            ->first();
        $this->assertNotNull($newQrSession);
        $this->assertNotEquals($oldToken, $newQrSession->token);

        // Simulasikan poster dicetak 5 hari lalu: QR permanen tetap berlaku setiap hari tanpa cetak ulang
        $newQrSession->update(['date' => \Carbon\Carbon::now('Asia/Pontianak')->subDays(5)->format('Y-m-d')]);

        // 2. Karyawan login diarahkan ke halaman Absensi & Scan QR
        $this->actingAs($karyawan);
        $this->get(route('dashboard'))->assertRedirect(route('hr.attendance.index'));
        $this->get(route('hr.attendance.index'))
            ->assertStatus(200)
            ->assertSee('Menu Karyawan')
            ->assertSee('Scan QR Absen Masuk');

        // Token lama/palsu ditolak
        $this->post(route('hr.attendance.scan-qr'), ['qr_token' => $oldToken])
            ->assertSessionHas('error');

        // Scan token QR aktif pertama kali = Clock In via QR
        $this->post(route('hr.attendance.scan-qr'), ['qr_token' => $newQrSession->token])
            ->assertSessionHas('success');

        $today = \Carbon\Carbon::today('Asia/Pontianak')->format('Y-m-d');
        $att = \App\Models\Attendance::where('user_id', $karyawan->id)->whereDate('date', $today)->first();
        $this->assertNotNull($att);
        $this->assertEquals('hadir', $att->status);
        $this->assertEquals('qr', $att->check_in_method);
        $this->assertNull($att->clock_out);

        // Scan token QR aktif kedua kali = Clock Out via QR
        $this->post(route('hr.attendance.scan-qr'), ['qr_token' => $newQrSession->token])
            ->assertSessionHas('success');
        $att->refresh();
        $this->assertNotNull($att->clock_out);

        // 3. Owner melihat rekap harian & bulanan, mencatat 1 hari Alpha/Bolos, dan export Excel rekap bulanan
        $this->actingAs($owner);
        $now = \Carbon\Carbon::now('Asia/Pontianak');
        $this->get(route('hr.attendance.index', ['month' => $now->month, 'year' => $now->year]))
            ->assertStatus(200)
            ->assertSee($karyawan->name)
            ->assertSee('Rekap Absensi Bulanan');

        $alphaDate = $now->copy()->subDays(2)->format('Y-m-d');
        if ($alphaDate === $today) {
            $alphaDate = $now->copy()->subDays(1)->format('Y-m-d');
        }
        $alphaCarbon = \Carbon\Carbon::parse($alphaDate, 'Asia/Pontianak');

        $this->post(route('hr.attendance.mark-status'), [
            'user_id' => $karyawan->id,
            'date' => $alphaDate,
            'status' => 'alpha',
            'notes' => 'Bolos tanpa kabar',
        ])->assertSessionHas('success');

        $this->get(route('hr.attendance.export-monthly', ['month' => $now->month, 'year' => $now->year]))
            ->assertStatus(200);

        // 4. Owner memasang Gaji Full Bulanan + tarif potongan Alpha lalu generate payroll bulan tanggal Alpha
        $this->put(route('hr.payroll.salary-config', $karyawan->id), [
            'monthly_salary' => 3000000,
            'absence_deduction_per_day' => 150000,
            'daily_salary' => 115000,
        ])->assertSessionHas('success');

        $this->post(route('hr.payroll.generate'), [
            'month' => $alphaCarbon->month,
            'year' => $alphaCarbon->year,
            'working_days' => 26,
        ])->assertSessionHas('success');

        $payroll = \App\Models\Payroll::where('user_id', $karyawan->id)
            ->where('month', $alphaCarbon->month)
            ->where('year', $alphaCarbon->year)
            ->first();
        $this->assertNotNull($payroll);
        $this->assertEquals(3000000.0, (float) $payroll->monthly_salary_base);
        $this->assertEquals(1, $payroll->alpha_days);
        $this->assertEquals(150000.0, (float) $payroll->alpha_deduction);
        $this->assertEquals(2850000.0, (float) $payroll->net_salary);

        $this->get(route('hr.payroll.slip', $payroll->id))
            ->assertStatus(200)
            ->assertSee('Potongan Bolos / Alpha (1 hari)');
    }

    public function test_product_image_bulk_import_from_excel_with_embedded_drawings(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = $this->createStaffUser('admin');
        $this->actingAs($admin);

        $cat = Category::create(['name' => 'Cat Image Test ' . uniqid(), 'is_active' => true]);
        $prodWithBarcode = Product::create([
            'category_id' => $cat->id,
            'barcode' => 'IMG-899001122',
            'name' => 'Produk Gambar Test PNG',
            'unit' => 'Pcs',
            'purchase_price' => 10000,
            'selling_price' => 15000,
            'stock_minimum' => 1,
            'is_active' => true,
        ]);
        $prodNoBarcode = Product::create([
            'category_id' => $cat->id,
            'barcode' => null,
            'name' => 'Produk Gambar Test JPG',
            'unit' => 'Kaleng',
            'purchase_price' => 20000,
            'selling_price' => 30000,
            'stock_minimum' => 1,
            'is_active' => true,
        ]);

        // 1. Download template Excel gambar berjalan lancar
        $this->get(route('master.products.images.template'))->assertStatus(200);

        // 2. Buat file .xlsx nyata berisi 2 produk dan 2 gambar tertanam (PNG & JPG)
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['kode_barang', 'nama_produk', 'status_foto_saat_ini', 'foto_produk'],
            [$prodWithBarcode->barcode, $prodWithBarcode->name, 'Belum Ada Foto', ''],
            ['PRD-' . $prodNoBarcode->id, $prodNoBarcode->name, 'Belum Ada Foto', ''],
        ]);

        // Gambar PNG untuk baris 2
        $pngImg = imagecreatetruecolor(24, 24);
        $pngTmp = tempnam(sys_get_temp_dir(), 'sb_png_') . '.png';
        imagepng($pngImg, $pngTmp);
        imagedestroy($pngImg);

        $drawing1 = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $drawing1->setName('Produk PNG');
        $drawing1->setPath($pngTmp);
        $drawing1->setCoordinates('D2');
        $drawing1->setWorksheet($sheet);

        // Gambar JPG untuk baris 3
        $jpgImg = imagecreatetruecolor(24, 24);
        $jpgTmp = tempnam(sys_get_temp_dir(), 'sb_jpg_') . '.jpg';
        imagejpeg($jpgImg, $jpgTmp, 85);
        imagedestroy($jpgImg);

        $drawing2 = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $drawing2->setName('Produk JPG');
        $drawing2->setPath($jpgTmp);
        $drawing2->setCoordinates('D3');
        $drawing2->setWorksheet($sheet);

        $xlsxPath = tempnam(sys_get_temp_dir(), 'sb_img_xlsx_') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($xlsxPath);

        $uploadedXlsx = new \Illuminate\Http\UploadedFile(
            $xlsxPath,
            'Import_Gambar_Produk.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->post(route('master.products.images.import'), ['file' => $uploadedXlsx])
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');

        @unlink($pngTmp);
        @unlink($jpgTmp);
        @unlink($xlsxPath);

        $prodWithBarcode->refresh();
        $prodNoBarcode->refresh();

        $this->assertNotNull($prodWithBarcode->image);
        $this->assertStringEndsWith('.png', $prodWithBarcode->image);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($prodWithBarcode->image);

        $this->assertNotNull($prodNoBarcode->image);
        $this->assertStringEndsWith('.jpg', $prodNoBarcode->image);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($prodNoBarcode->image);

        // 3. Test Upload Banyak Foto Sekaligus (Nama File = Kode Barang)
        $batchPng = \Illuminate\Http\UploadedFile::fake()->image('IMG-899001122.png', 40, 40);
        $batchJpg = \Illuminate\Http\UploadedFile::fake()->image('PRD-' . $prodNoBarcode->id . '.jpg', 40, 40);

        $this->post(route('master.products.images.batch'), [
            'images' => [$batchPng, $batchJpg],
        ])->assertRedirect(route('master.products.index'))
          ->assertSessionHas('success');

        $prodWithBarcode->refresh();
        $prodNoBarcode->refresh();
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($prodWithBarcode->image);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($prodNoBarcode->image);
    }

    public function test_receipt_null_safety_and_resource_show_routes_do_not_500(): void
    {
        $owner = $this->createStaffUser('owner');
        $this->actingAs($owner);

        $session = \App\Models\CashSession::create([
            'user_id' => $owner->id,
            'start_time' => now(),
            'opening_balance' => 100000,
            'status' => 'open',
        ]);

        // Sale tanpa baris payment tidak boleh menyebabkan 500 saat cetak struk
        $sale = \App\Models\Sale::create([
            'invoice_number' => 'INV-NULLSAFE-' . uniqid(),
            'idempotency_key' => 'key-' . uniqid(),
            'cash_session_id' => $session->id,
            'user_id' => $owner->id,
            'total_amount' => 25000,
            'discount_amount' => 0,
            'status' => 'completed',
        ]);

        $this->get(route('pos.receipt', $sale->id))
            ->assertStatus(200)
            ->assertSee($sale->invoice_number);

        // Route show yang dihapus tidak boleh memicu Method does not exist (500)
        $cat = Category::create(['name' => 'Cat No Show ' . uniqid(), 'is_active' => true]);
        $this->assertNotEquals(500, $this->get('/master/categories/' . $cat->id)->getStatusCode());
    }

    public function test_all_in_one_excel_data_stock_image_and_manual_initial_stock(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = $this->createStaffUser('admin');
        $this->actingAs($admin);
        $cat = Category::create(['name' => 'Semen AllInOne ' . uniqid(), 'is_active' => true]);

        // 1. Form tambah & edit produk kini mendukung Stok Awal / Penyesuaian Stok langsung
        $this->post(route('master.products.store'), [
            'category_id' => $cat->id,
            'barcode' => 'ALLIN-001',
            'name' => 'Semen Manual Stok',
            'unit' => 'Sak',
            'purchase_price' => 52000,
            'selling_price' => 60000,
            'stock_minimum' => 10,
            'initial_stock' => 75,
            'is_active' => '1',
        ])->assertRedirect(route('master.products.index'));

        $manualProd = Product::where('barcode', 'ALLIN-001')->first();
        $this->assertNotNull($manualProd);
        $this->assertEquals(75, $manualProd->current_stock);

        $this->put(route('master.products.update', $manualProd->id), [
            'category_id' => $cat->id,
            'barcode' => 'ALLIN-001',
            'name' => 'Semen Manual Stok',
            'unit' => 'Sak',
            'purchase_price' => 53000,
            'selling_price' => 62000,
            'stock_minimum' => 10,
            'initial_stock' => 90,
            'is_active' => '1',
        ])->assertRedirect(route('master.products.index'));

        $manualProd->refresh();
        $this->assertEquals(90, $manualProd->current_stock);

        // 2. Satu upload file .xlsx via Import Excel langsung membuat produk + mengisi stok + menyimpan gambar!
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['kode_barang', 'nama_produk', 'kategori', 'satuan', 'harga_beli', 'harga_jual', 'stok', 'minimal_stok', 'foto_produk'],
            ['ALLIN-XLSX-999', 'Semen All In One Excel', $cat->name, 'Sak', 50000, 61000, 120, 15, ''],
        ]);

        $pngImg = imagecreatetruecolor(24, 24);
        $pngTmp = tempnam(sys_get_temp_dir(), 'sb_aio_') . '.png';
        imagepng($pngImg, $pngTmp);
        imagedestroy($pngImg);

        $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $drawing->setName('Foto Semen');
        $drawing->setPath($pngTmp);
        $drawing->setCoordinates('I2');
        $drawing->setWorksheet($sheet);

        $xlsxPath = tempnam(sys_get_temp_dir(), 'sb_aio_xlsx_') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($xlsxPath);

        $uploaded = new \Illuminate\Http\UploadedFile(
            $xlsxPath,
            'All_In_One_Produk_Stok_Gambar.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->post(route('master.products.import'), ['file' => $uploaded])
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');

        @unlink($pngTmp);
        @unlink($xlsxPath);

        $aioProd = Product::where('barcode', 'ALLIN-XLSX-999')->first();
        $this->assertNotNull($aioProd);
        $this->assertEquals(61000.0, (float) $aioProd->selling_price);
        $this->assertEquals(120, $aioProd->current_stock);
        $this->assertNotNull($aioProd->image);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($aioProd->image);
    }

    public function test_role_visibility_for_targets_and_friendly_403_page(): void
    {
        $owner = $this->createStaffUser('owner');
        $admin = $this->createStaffUser('admin');
        $gudang = $this->createStaffUser('gudang');
        $driver = $this->createStaffUser('driver');

        $this->actingAs($owner)->get(route('setting.targets.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('setting.targets.index'))->assertStatus(200);

        // Role non-owner/admin tidak melihat link target/payroll di sidebar maupun dashboard, dan mendapat halaman 403 ramah
        $this->actingAs($gudang)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee(route('setting.targets.index'))
            ->assertDontSee('Atur Target');
        $this->actingAs($driver)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee(route('setting.targets.index'))
            ->assertDontSee('Atur Target');

        $this->actingAs($gudang)->get(route('setting.targets.index'))
            ->assertStatus(403)
            ->assertSee('Akses Dibatasi (403)');

        // Menu Buka POS / Kasir hanya untuk Owner, Admin, Kasir — disembunyikan & diblokir untuk Karyawan, Gudang, Driver
        $karyawan = $this->createStaffUser('karyawan');
        $kasir = $this->createStaffUser('kasir');

        $this->actingAs($karyawan)->get(route('hr.attendance.index'))
            ->assertStatus(200)
            ->assertDontSee('Buka POS');
        $this->actingAs($karyawan)->get(route('pos.session.index'))->assertStatus(403);
        $this->actingAs($gudang)->get(route('dashboard'))->assertStatus(200)->assertDontSee('Buka POS');
        $this->actingAs($gudang)->get(route('pos.session.index'))->assertStatus(403);
        $this->actingAs($driver)->get(route('pos.session.index'))->assertStatus(403);

        $this->actingAs($owner)->get(route('pos.session.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('pos.session.index'))->assertStatus(200);
        $this->actingAs($kasir)->get(route('pos.session.index'))->assertStatus(200);
    }

    public function test_sentosa_favicon_is_present_and_linked_in_all_layouts(): void
    {
        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
        $this->assertFileExists(public_path('images/favicon.png'));
        $this->assertGreaterThan(0, filesize(public_path('images/favicon.png')));

        $this->get(route('catalog.index'))->assertStatus(200)->assertSee('images/favicon.png', false);
        $this->get(route('login'))->assertStatus(200)->assertSee('images/favicon.png', false);

        $owner = $this->createStaffUser('owner');
        $this->actingAs($owner)->get(route('dashboard'))->assertStatus(200)->assertSee('images/favicon.png', false);

        $karyawan = $this->createStaffUser('karyawan');
        $this->actingAs($karyawan)->get(route('setting.targets.index'))
            ->assertStatus(403)
            ->assertSee('images/favicon.png', false);
    }

    public function test_ui_and_form_fixes_work_end_to_end(): void
    {
        $owner = $this->createStaffUser('owner');
        $kasir = $this->createStaffUser('kasir');

        // 1. Form produk menyimpan rack_location, margin_code, secondary_unit, secondary_price
        $cat = Category::create(['name' => 'Cat Form Fix ' . uniqid(), 'is_active' => true]);
        $this->actingAs($owner)->post(route('master.products.store'), [
            'category_id' => $cat->id,
            'name' => 'Kawat Beton Gulung',
            'barcode' => 'FIX-001',
            'unit' => 'Roll',
            'purchase_price' => 100000,
            'selling_price' => 125000,
            'stock_minimum' => 5,
            'initial_stock' => 20,
            'rack_location' => 'R-09',
            'margin_code' => 'K25',
            'secondary_unit' => 'Kg',
            'secondary_price' => 18000,
            'is_active' => '1',
        ])->assertRedirect(route('master.products.index'));

        $product = Product::where('barcode', 'FIX-001')->firstOrFail();
        $this->assertEquals('R-09', $product->rack_location);
        $this->assertEquals('K25', $product->margin_code);
        $this->assertEquals('Kg', $product->secondary_unit);
        $this->assertEquals(18000.0, (float) $product->secondary_price);

        $this->get(route('master.products.index'))
            ->assertStatus(200)
            ->assertSee('R-09')
            ->assertSee('K25')
            ->assertSee('Ecer Kg: Rp 18.000');

        // 2. Kasir tidak melihat tombol khusus Owner/Admin yang menyebabkan 403
        $this->actingAs($kasir)->get(route('finance.cash-ledger.index'))
            ->assertStatus(200)
            ->assertDontSee('Laporan Arus Kas');
        $this->actingAs($kasir)->get(route('daily-reports.create'))
            ->assertStatus(200)
            ->assertDontSee('Kelola Master Ceklis');

        $this->actingAs($owner)->get(route('finance.cash-ledger.index'))
            ->assertStatus(200)
            ->assertSee('Laporan Arus Kas');
        $this->actingAs($owner)->get(route('daily-reports.create'))
            ->assertStatus(200)
            ->assertSee('Kelola Master Ceklis');

        // 3. Payroll salary-config memakai form attribute valid
        $this->actingAs($owner)->get(route('hr.payroll.index'))
            ->assertStatus(200)
            ->assertSee('form="salary-config-' . $kasir->id . '"', false);

        // 4. POS JSON validation mengembalikan 422 JSON saat item kosong
        $this->actingAs($kasir)->post(route('pos.session.open'), ['opening_balance' => 100000]);
        $this->postJson(route('pos.store'), ['items' => []])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);

        // 5. Katalog publik menyertakan stok pada server cart
        $pelanggan = $this->createStaffUser('pelanggan');
        \App\Models\CartItem::create([
            'user_id' => $pelanggan->id,
            'product_id' => $product->id,
            'qty' => 2,
        ]);
        $this->actingAs($pelanggan)->get(route('catalog.index'))
            ->assertStatus(200)
            ->assertSee('"stock":20', false);

        // 6. Halaman login Pembeli (/masuk) terpisah penuh & aman dari halaman Staff/Owner (/login)
        $this->post('/logout');
        $this->get(route('catalog.index'))
            ->assertStatus(200)
            ->assertSee('Masuk Pembeli')
            ->assertSee(route('customer.login'));

        $this->get(route('customer.login'))
            ->assertStatus(200)
            ->assertSee('Masuk Akun Pembeli')
            ->assertDontSee('owner@sentosa.test')
            ->assertDontSee('Isi Cepat');

        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('PORTAL INTERNAL TOKO')
            ->assertDontSee('owner@sentosa.test')
            ->assertDontSee('Isi Cepat')
            ->assertDontSee('Daftar Pembeli');

        // Staff/Owner tidak bisa login lewat halaman Pembeli (/masuk)
        $this->post(route('customer.login'), [
            'email' => $owner->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Pembeli tidak bisa login lewat halaman Staff (/login), harus lewat /masuk
        $this->post(route('login'), [
            'email' => $pelanggan->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('customer.login'), [
            'email' => $pelanggan->email,
            'password' => 'password',
        ])->assertRedirect(route('catalog.account'));

        $this->get(route('catalog.account'))
            ->assertStatus(200)
            ->assertSee('PORTAL PEMBELI')
            ->assertSee('Bintang Gold')
            ->assertSee('Saldo Deposit');

        $this->post('/logout')->assertRedirect(route('catalog.index'));
    }

    public function test_qr_web_pelanggan_inventory_opname_fleet_customer_deposit_pos_and_owner_project(): void
    {
        $owner = $this->createStaffUser('owner');
        $admin = $this->createStaffUser('admin');
        $superAdmin = $this->createStaffUser('super_admin');
        $kasir = $this->createStaffUser('kasir');
        $karyawan = $this->createStaffUser('karyawan');
        $gudang = $this->createStaffUser('gudang');
        $driver = $this->createStaffUser('driver');

        // 1. QR Web Pelanggan hanya untuk Owner, Kepala Toko, Super Admin, & Kasir
        foreach ([$owner, $admin, $superAdmin, $kasir] as $staff) {
            $this->actingAs($staff)->get(route('catalog.qr'))
                ->assertStatus(200)
                ->assertSee('QR Web Pelanggan')
                ->assertSee(route('catalog.index'));
        }
        $this->actingAs($karyawan)->get(route('hr.attendance.index'))
            ->assertStatus(200)
            ->assertDontSee('QR Web Pelanggan');
        foreach ([$karyawan, $gudang, $driver] as $restricted) {
            $this->actingAs($restricted)->get(route('catalog.qr'))->assertStatus(403);
        }

        // 2. Inventori Kartu Stok & Stock Opname
        $this->actingAs($owner);
        $cat = Category::create(['name' => 'Cat Opname ' . uniqid(), 'is_active' => true]);
        $prod = Product::create([
            'category_id' => $cat->id,
            'name' => 'Besi Beton Opname',
            'unit' => 'Batang',
            'purchase_price' => 50000,
            'selling_price' => 65000,
            'stock_minimum' => 5,
            'is_active' => true,
        ]);
        StockLedger::create([
            'product_id' => $prod->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'qty' => 10,
            'stock_before' => 0,
            'stock_after' => 10,
            'description' => 'Stok awal test',
        ]);

        $this->post(route('inventory.stock.opname'), [
            'product_id' => $prod->id,
            'actual_stock' => 15,
            'notes' => 'Tambah fisik rak B',
        ])->assertSessionHas('success');
        $this->assertEquals(15, Product::withStock()->find($prod->id)->current_stock);

        $this->post(route('inventory.stock.opname'), [
            'product_id' => $prod->id,
            'actual_stock' => 12,
            'notes' => 'Rusak 3 batang',
        ])->assertSessionHas('success');
        $this->assertEquals(12, Product::withStock()->find($prod->id)->current_stock);

        $this->get(route('inventory.stock.index', ['product_id' => $prod->id]))
            ->assertStatus(200)
            ->assertSee('Stock Opname: Rusak 3 batang');

        // 3. Pelanggan Detail & Bayar POS Pakai Deposit
        $cust = Customer::create([
            'name' => 'Kontraktor Deposit Test',
            'type' => 'kontraktor',
            'phone' => '08111222333',
            'deposit_balance' => 0,
            'is_active' => true,
        ]);
        $this->post(route('master.customers.deposit', $cust->id), [
            'amount' => 500000,
            'description' => 'Titip awal proyek',
        ])->assertSessionHas('success');

        $this->actingAs($kasir)->post(route('pos.session.open'), ['opening_balance' => 100000]);
        $this->postJson(route('pos.store'), [
            'idempotency_key' => 'dep-' . Str::uuid(),
            'items' => [['product_id' => $prod->id, 'qty' => 2]],
            'payment_method' => 'deposit',
            'paid_amount' => 130000,
            'customer_id' => $cust->id,
        ])->assertOk()->assertJson(['status' => 'success']);

        $cust->refresh();
        $this->assertEquals(370000.0, (float) $cust->deposit_balance);
        $this->assertEquals(10, Product::withStock()->find($prod->id)->current_stock);

        $this->actingAs($owner)->get(route('master.customers.show', $cust->id))
            ->assertStatus(200)
            ->assertSee('Kontraktor Deposit Test')
            ->assertSee('Titip awal proyek')
            ->assertSee('Pembayaran POS:');

        // 4. Angkutan / Armada dengan filter & prefill dari Pesanan Online
        $order = PublicOrder::create([
            'order_code' => 'PUB-TEST-' . strtoupper(Str::random(4)),
            'customer_name' => 'Pemesan Online Armada',
            'phone' => '08999888777',
            'shipping_method' => 'antar',
            'address' => 'Jl. Tanjungpura No. 5',
            'shipping_cost' => 25000,
            'payment_method' => 'cash',
            'total_amount' => 90000,
            'status' => 'packed',
        ]);
        $this->get(route('fleet.jobs.create', ['order_id' => $order->id]))
            ->assertStatus(200)
            ->assertSee($order->order_code);
        $this->get(route('fleet.jobs.index'))
            ->assertStatus(200)
            ->assertSee('Laba Bersih Angkutan');

        // 5. Project Internal Owner (tanpa kontraktor) & Retur Sisa Material
        $this->post(route('project.projects.store'), [
            'customer_id' => '',
            'name' => 'Bangun Gudang Owner',
            'budget' => 25000000,
            'start_date' => date('Y-m-d'),
            'status' => 'active',
        ])->assertRedirect(route('project.projects.index'));

        $project = Project::where('name', 'Bangun Gudang Owner')->firstOrFail();
        $this->assertNull($project->customer_id);

        $this->get(route('project.projects.index'))
            ->assertStatus(200)
            ->assertSee('Proyek Internal Owner');

        $this->post(route('project.projects.materials.store', $project->id), [
            'product_id' => $prod->id,
            'qty' => 4,
            'unit_price' => 65000,
            'used_date' => date('Y-m-d'),
            'notes' => 'Ambil tahap 1',
        ])->assertSessionHas('success');
        $this->assertEquals(6, Product::withStock()->find($prod->id)->current_stock);

        $this->post(route('project.projects.materials.return', $project->id), [
            'product_id' => $prod->id,
            'qty' => 1,
            'used_date' => date('Y-m-d'),
            'notes' => 'Sisa 1 batang utuh',
        ])->assertSessionHas('success');

        $this->assertEquals(7, Product::withStock()->find($prod->id)->current_stock);
        $this->assertEquals(195000.0, $project->fresh()->total_material_cost);

        // 6. Strategi & Target Bisnis (Omzet, Profit, Batas Biaya, Kategori Fokus, Fast/Slow Moving) + Follow-Up WA
        $now = \Carbon\Carbon::now('Asia/Pontianak');
        $this->actingAs($owner)->post(route('setting.targets.store'), [
            'month' => $now->month,
            'year' => $now->year,
            'target_amount' => 50000000,
            'target_profit' => 12000000,
            'max_expense' => 4000000,
            'working_days' => 25,
            'focus_category_id' => $cat->id,
            'notes' => 'Target Ekspansi Q4',
            'strategy_plan' => 'Dorong penjualan besi beton dan follow-up kontraktor',
        ])->assertSessionHas('success');

        $target = SalesTarget::where('month', $now->month)->where('year', $now->year)->firstOrFail();
        $this->assertEquals(12000000.0, (float) $target->target_profit);
        $this->assertEquals(4000000.0, (float) $target->max_expense);
        $this->assertEquals(25, $target->working_days);
        $this->assertEquals($cat->id, $target->focus_category_id);

        $this->get(route('setting.targets.index'))
            ->assertStatus(200)
            ->assertSee('Strategi &amp; Target Bisnis', false)
            ->assertSee('Dorong penjualan besi beton dan follow-up kontraktor')
            ->assertSee('Produk Terlaris (30 Hari)')
            ->assertSee('Barang Mengendap (30 Hari)');

        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Pace ideal:')
            ->assertSee('Fokus: ' . $cat->name);

        $this->get(route('master.customers.show', $cust->id))
            ->assertStatus(200)
            ->assertSee('https://wa.me/628111222333', false);
    }

    public function test_store_settings_multi_unit_pos_void_role_workspaces_and_waybill(): void
    {
        $owner = $this->createStaffUser('owner');
        $kasir = $this->createStaffUser('kasir');
        $gudang = $this->createStaffUser('gudang');
        $driver = $this->createStaffUser('driver');

        $this->actingAs($owner);

        // 1. Store settings & dynamic bank accounts
        $setting = \App\Models\StoreSetting::current();
        $this->assertStringContainsString('Amboyo Inti', $setting->store_address);

        $this->get(route('setting.store.index'))
            ->assertStatus(200)
            ->assertSee($setting->store_address);

        $this->post(route('finance.wallets.store'), [
            'name' => 'BCA Toko Sentosa',
            'type' => 'bank',
            'account_number' => '8881234567',
            'account_holder' => 'Nelson Sentosa',
            'initial_balance' => 0,
            'show_on_catalog' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post(route('finance.wallets.store'), [
            'name' => 'BRI Cadangan Hidden',
            'type' => 'bank',
            'account_number' => '999000111',
            'account_holder' => 'Hidden Holder',
            'initial_balance' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $cat = Category::create(['name' => 'Material Eceran', 'slug' => 'material-eceran-' . Str::random(5)]);
        $product = Product::create([
            'category_id' => $cat->id,
            'barcode' => 'BRG-' . Str::random(6),
            'name' => 'Semen Gresik 40Kg',
            'unit' => 'Sak',
            'secondary_unit' => 'Kg',
            'secondary_ratio' => 40,
            'secondary_price' => 2500,
            'purchase_price' => 50000,
            'selling_price' => 65000,
            'stock_minimum' => 2,
            'is_active' => true,
        ]);

        StockLedger::create([
            'product_id' => $product->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'qty' => 10,
            'stock_before' => 0,
            'stock_after' => 10,
            'description' => 'Stok Awal Eceran',
        ]);

        $order = PublicOrder::create([
            'order_code' => 'ORD-' . strtoupper(Str::random(6)),
            'customer_name' => 'Budi Online',
            'phone' => '08123456789',
            'shipping_method' => 'antar',
            'address' => 'Ngabang',
            'payment_method' => 'transfer',
            'total_amount' => 65000,
            'status' => 'pending',
        ]);

        $this->get(route('catalog.success', $order->order_code))
            ->assertStatus(200)
            ->assertSee('8881234567')
            ->assertSee('Nelson Sentosa')
            ->assertDontSee('999000111');

        // Toggle show_customer_accounts off & update address note
        $this->put(route('setting.store.update'), [
            'store_name' => 'Sentosa Bangunan',
            'store_address' => \App\Models\StoreSetting::DEFAULT_ADDRESS,
            'store_phone' => '081255550000',
            'bank_transfer_note' => 'Kirim bukti transfer ke WA kasir.',
        ])->assertRedirect();

        $this->get(route('catalog.index'))
            ->assertStatus(200)
            ->assertDontSee('Masuk Pembeli');

        // 2. Pending count polling endpoint
        $this->getJson(route('public-orders.pending-count'))
            ->assertStatus(200)
            ->assertJsonStructure(['pending_count']);

        // 3. Multi-unit POS transaction + receipt address + void/return restore
        $this->actingAs($kasir);
        CashSession::create([
            'user_id' => $kasir->id,
            'start_time' => now(),
            'opening_balance' => 100000,
            'status' => 'open',
        ]);
        $cashWallet = Wallet::where('type', 'cash')->first() ?: Wallet::create([
            'name' => 'Kas Laci',
            'type' => 'cash',
            'initial_balance' => 0,
            'is_active' => true,
        ]);

        $posRes = $this->postJson(route('pos.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [
                ['product_id' => $product->id, 'qty' => 40, 'unit_type' => 'secondary'],
            ],
            'payment_method' => 'cash',
            'wallet_id' => $cashWallet->id,
            'paid_amount' => 100000,
        ]);
        $posRes->assertStatus(200)->assertJson(['status' => 'success']);
        $saleId = (int) basename((string) $posRes->json('redirect'));

        $sale = \App\Models\Sale::with('items')->findOrFail($saleId);
        $this->assertEquals(100000, (float) $sale->total_amount);
        $this->assertEquals('Kg', $sale->items->first()->unit_label);
        $this->assertEquals(9, Product::withStock()->find($product->id)->current_stock);

        $this->get(route('pos.receipt', $sale->id))
            ->assertStatus(200)
            ->assertSee('Amboyo Inti')
            ->assertSee('Kg');

        $this->post(route('pos.void', $sale->id), [
            'reason' => 'Salah input qty eceran',
        ])->assertRedirect();

        $this->assertEquals('cancelled', $sale->fresh()->status);
        $this->assertEquals(10, Product::withStock()->find($product->id)->current_stock);

        // 4. Dedicated Gudang & Driver workspaces + Printable Waybill
        $this->actingAs($gudang)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Workspace Operasional Gudang')
            ->assertSee('Dashboard Gudang');

        $vehicle = \App\Models\Vehicle::create([
            'name' => 'Pickup L300',
            'plate_number' => 'KB 8899 XX',
            'type' => 'internal',
            'is_active' => true,
        ]);
        $job = \App\Models\TransportJob::create([
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'destination' => 'Desa Hilir Kantor Ngabang',
            'notes' => '10 Sak Semen',
            'status' => 'on_trip',
            'departure_date' => now(),
        ]);

        $this->actingAs($driver)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Workspace Driver &amp; Pengiriman', false)
            ->assertSee('Dashboard Driver');

        $this->actingAs($driver)
            ->get(route('fleet.jobs.waybill', $job->id))
            ->assertStatus(200)
            ->assertSee('Surat Jalan Armada')
            ->assertSee('KB 8899 XX')
            ->assertSee('Amboyo Inti');
    }

    public function test_owner_excel_importers_customers_bon_fleet_rates_projects_and_employees(): void
    {
        $owner = $this->createStaffUser('owner');
        $this->actingAs($owner);

        // 1. Import Pelanggan (format BON PELANGGAN) + Lunasi Bon ke Buku Kas
        $custCsv = "Nama Pelanggan,ALAMAT,NOMOR HP,Total Belanja,deposit,SISA BON\n"
            . "CV Karya Mandiri,Ngabang,081299990001,15000000,500000,250000\n"
            . "Pak Anton Bangunan,Amboyo,081299990002,3000000,0,100000\n";
        $custFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('bon_pelanggan.csv', $custCsv);

        $this->post(route('master.customers.import'), ['file' => $custFile])
            ->assertRedirect()
            ->assertSessionHas('success');

        $karya = Customer::where('name', 'CV Karya Mandiri')->firstOrFail();
        $this->assertEquals('kontraktor', $karya->type);
        $this->assertEquals(500000, (float) $karya->deposit_balance);
        $this->assertEquals(250000, (float) $karya->debt_balance);

        $wallet = Wallet::where('is_active', true)->first() ?: Wallet::create([
            'name' => 'Kas Utama',
            'type' => 'cash',
            'initial_balance' => 0,
            'is_active' => true,
        ]);

        $this->post(route('master.customers.debt', $karya->id), [
            'action_type' => 'out',
            'amount' => 150000,
            'wallet_id' => $wallet->id,
            'description' => 'Cicilan bon tahap 1',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertEquals(100000, (float) $karya->fresh()->debt_balance);
        $this->assertDatabaseHas('cash_ledgers', [
            'category' => 'pelunasan_bon_pelanggan',
            'amount' => 150000,
        ]);

        $this->get(route('master.customers.show', $karya->id))
            ->assertStatus(200)
            ->assertSee('Riwayat Mutasi Bon')
            ->assertSee('Cicilan bon tahap 1');

        // 2. Import Tarif Angkutan (format sheet HARGA ANGKUTAN) + simpan rate manual
        $fleetCsv = "NO,ASAL,TUJUAN,4 KUBIK,6 KUBIK,KETERANGAN\n"
            . "1,SELABA,PASAR AREA,150000,225000,Kota Ngabang\n"
            . "2,,SINGKOPEK,250000,375000,\n";
        $fleetFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('angkutan.csv', $fleetCsv);

        $this->post(route('fleet.jobs.import'), ['file' => $fleetFile])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transport_rates', [
            'origin' => 'SELABA',
            'destination' => 'SINGKOPEK',
            'rate_4_m3' => 250000,
            'rate_6_m3' => 375000,
        ]);

        $this->post(route('fleet.rates.store'), [
            'origin' => 'TOKO SENTOSA',
            'destination' => 'AMBOYO INTI',
            'rate_4_m3' => 100000,
            'rate_6_m3' => 150000,
        ])->assertRedirect()->assertSessionHas('success');

        $this->get(route('fleet.jobs.create'))
            ->assertStatus(200)
            ->assertSee('Pilih Tarif Rute Tersimpan')
            ->assertSee('SINGKOPEK')
            ->assertSee('AMBOYO INTI');

        // 3. Import Proyek (format sheet MASTER PROJECT SENTOSA)
        $projCsv = "NO,NAMA,SUMBER,DEPO,DEBET,SALDO\n"
            . "1,SEKENDAL JAYA,CV Sekendal,50000000,20000000,30000000\n"
            . "2,RUKO KM 6 OWNER,OWNER,30000000,10000000,20000000\n";
        $projFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('master_project.csv', $projCsv);

        $this->post(route('project.projects.import'), ['file' => $projFile])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('projects', ['name' => 'SEKENDAL JAYA', 'budget' => 50000000]);
        $this->assertDatabaseHas('projects', ['name' => 'RUKO KM 6 OWNER', 'customer_id' => null]);

        // 4. Import Karyawan
        $empCsv = "NAMA,ROLE,GAJI HARIAN,NO HP,STATUS\n"
            . "Dimus Karyawan,karyawan,115000,08123456000,aktif\n";
        $empFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('karyawan.csv', $empCsv);

        $this->post(route('hr.employees.import'), ['file' => $empFile])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'Dimus Karyawan',
            'role' => 'karyawan',
            'daily_salary' => 115000,
        ]);
    }

    public function test_all_erp_refinements_hpp_pos_bon_po_opname_backup_and_access(): void
    {
        $owner = $this->createStaffUser('owner');
        $kasir = $this->createStaffUser('kasir');

        $this->actingAs($owner);

        $cat = Category::create(['name' => 'Eceran Test', 'slug' => 'eceran-test-' . Str::random(5)]);
        $sup = Supplier::create(['name' => 'Supplier Detail Test', 'is_active' => true]);
        $prod = Product::create([
            'category_id' => $cat->id,
            'supplier_id' => $sup->id,
            'barcode' => 'ECR-' . Str::random(6),
            'name' => 'Semen Eceran Akurat',
            'unit' => 'Sak',
            'secondary_unit' => 'Kg',
            'secondary_ratio' => 40,
            'secondary_price' => 2500,
            'purchase_price' => 50000,
            'selling_price' => 65000,
            'stock_minimum' => 2,
            'is_active' => true,
        ]);

        StockLedger::create([
            'product_id' => $prod->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'qty' => 10,
            'stock_before' => 0,
            'stock_after' => 10,
            'description' => 'Stok Awal',
        ]);

        $cust = Customer::create([
            'name' => 'Pelanggan Bon POS',
            'type' => 'kontraktor',
            'phone' => '081277778888',
            'deposit_balance' => 0,
            'debt_balance' => 0,
            'is_active' => true,
        ]);

        $wallet = Wallet::where('type', 'cash')->first() ?: Wallet::create([
            'name' => 'Kas Laci Test',
            'type' => 'cash',
            'initial_balance' => 0,
            'is_active' => true,
        ]);

        // 1. POS jual 40 Kg (eceran) dengan customer_debt & manual_discount 10.000
        $this->actingAs($kasir);
        CashSession::create([
            'user_id' => $kasir->id,
            'start_time' => now(),
            'opening_balance' => 50000,
            'status' => 'open',
        ]);

        $resBon = $this->postJson(route('pos.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [['product_id' => $prod->id, 'qty' => 40, 'unit_type' => 'secondary']],
            'payment_method' => 'customer_debt',
            'paid_amount' => 90000,
            'manual_discount' => 10000,
            'discount_note' => 'Diskon kontraktor',
            'customer_id' => $cust->id,
        ]);
        $resBon->assertStatus(200)->assertJson(['status' => 'success']);
        $saleId = (int) basename((string) $resBon->json('redirect'));

        $this->assertEquals(90000, (float) $cust->fresh()->debt_balance);

        // Pastikan HPP eceran pada Laporan Penjualan benar (50.000, bukan 50.000 * 40 = 2.000.000)
        $this->actingAs($owner);
        $reportView = $this->get(route('reports.sales.index', ['category_id' => $cat->id]));
        $reportView->assertStatus(200);
        $summary = $reportView->viewData('summary');
        $this->assertEquals(50000, (float) $summary['total_hpp']);

        $this->get(route('reports.sales.export'))->assertStatus(200);

        // Void struk customer_debt mengembalikan debt_balance & stok
        $this->post(route('pos.void', $saleId), ['reason' => 'Batal bon'])->assertRedirect();
        $this->assertEquals(0, (float) $cust->fresh()->debt_balance);
        $this->assertEquals(10, Product::withStock()->find($prod->id)->current_stock);

        // 2. Pesanan Online: packed -> cancelled mengembalikan stok & kas
        $order = PublicOrder::create([
            'order_code' => 'PUB-REV-' . strtoupper(Str::random(4)),
            'customer_name' => 'Pembeli Batal',
            'phone' => '081200011122',
            'shipping_method' => 'ambil',
            'payment_method' => 'cash',
            'total_amount' => 130000,
            'status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $prod->id,
            'qty' => 2,
            'price_snapshot' => 65000,
            'subtotal' => 130000,
        ]);

        $this->post(route('public-orders.status', $order->id), ['status' => 'packed'])->assertRedirect();
        $this->assertEquals(8, Product::withStock()->find($prod->id)->current_stock);

        $this->post(route('public-orders.status', $order->id), ['status' => 'cancelled'])->assertRedirect();
        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(10, Product::withStock()->find($prod->id)->current_stock);
        $this->get(route('public-orders.print', $order->id))->assertStatus(200)->assertSee($order->order_code);

        // 3. Supplier Detail, PO Partial & Cancel, Manual Invoice, Batch Opname, Export
        $this->get(route('master.suppliers.show', $sup->id))->assertStatus(200)->assertSee($sup->name);

        $this->post(route('inventory.po.store'), [
            'po_number' => 'PO-PART-' . Str::random(5),
            'supplier_id' => $sup->id,
            'order_date' => date('Y-m-d'),
            'items' => [['product_id' => $prod->id, 'qty' => 5, 'price' => 50000]],
        ])->assertRedirect(route('inventory.po.index'));

        $po = \App\Models\PurchaseOrder::latest('id')->first();
        $poItem = $po->items->first();
        $this->post(route('inventory.po.receive', $po->id), [
            'received_qtys' => [$poItem->id => 2],
        ])->assertRedirect();
        $this->assertEquals('partial', $po->fresh()->status);
        $this->assertEquals(12, Product::withStock()->find($prod->id)->current_stock);

        $this->get(route('inventory.po.print', $po->id))->assertStatus(200)->assertSee($po->po_number);

        $this->post(route('inventory.invoices.store'), [
            'supplier_id' => $sup->id,
            'invoice_number' => 'INV-MAN-01',
            'total_amount' => 250000,
        ])->assertRedirect();

        $this->post(route('inventory.stock.batch-opname'), [
            'actual_stocks' => [$prod->id => 15],
            'notes' => 'Opname Test',
        ])->assertRedirect();
        $this->assertEquals(15, Product::withStock()->find($prod->id)->current_stock);
        $this->get(route('inventory.stock.export'))->assertStatus(200);

        // 4. DailyReport posSummary, Project Payment & Invoice, Payroll Nonaktif Filter & Debt Status
        $this->getJson(route('daily-reports.pos-summary'))->assertStatus(200)->assertJsonStructure(['uang_kecil', 'uang_besar', 'transfer']);

        $project = Project::create([
            'customer_id' => $cust->id,
            'name' => 'Proyek Termin Test',
            'budget' => 10000000,
            'start_date' => date('Y-m-d'),
            'status' => 'active',
        ]);
        $this->post(route('project.projects.payments.store', $project->id), [
            'amount' => 2500000,
            'payment_date' => date('Y-m-d'),
            'wallet_id' => $wallet->id,
            'notes' => 'DP 1',
        ])->assertRedirect();
        $this->assertEquals(2500000, (float) $project->fresh()->paid_amount);
        $this->get(route('project.projects.invoice', $project->id))->assertStatus(200)->assertSee('Proyek Termin Test');

        // Toggle Nonaktif user & pastikan tidak ikut payroll + terblokir login
        $staffNonaktif = $this->createStaffUser('karyawan');
        $this->post(route('setting.access.toggle', $staffNonaktif->id))->assertRedirect();
        $this->assertEquals('nonaktif', $staffNonaktif->fresh()->employee_status);

        \Illuminate\Support\Facades\Auth::logout();
        $this->post('/login', ['email' => $staffNonaktif->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        // Re-login owner & test manual backup + payroll export
        $this->actingAs($owner);
        $this->get(route('hr.payroll.export'))->assertStatus(200);
        $this->get(route('finance.cash-ledger.export'))->assertStatus(200);

        $backupRes = $this->post(route('setting.backup.run'));
        $backupRes->assertRedirect()->assertSessionHas('success');
        // Verifikasi custom notification stack & custom confirm modal aktif di halaman staf dan publik
        $this->followingRedirects()->get(route('setting.backup.index'))
            ->assertStatus(200)
            ->assertSee('id="sb-toast-stack"', false)
            ->assertSee('id="sbConfirmModal"', false);
        $this->get(route('catalog.index'))
            ->assertStatus(200)
            ->assertSee('id="sb-toast-stack"', false);
        // Cleanup any snapshot created during test run so test stays clean
        $latestBackup = collect(glob(storage_path('app/backups/*.sql')))->sortByDesc(fn ($p) => filemtime($p))->first();
        if ($latestBackup) {
            @unlink($latestBackup);
        }
    }

    public function test_pos_fullscreen_mode_and_return_to_system_flow(): void
    {
        $kasir = $this->createStaffUser('kasir');

        $this->actingAs($kasir)
            ->get(route('pos.session.index'))
            ->assertStatus(200)
            ->assertSee('Mulai dalam Mode Fullscreen Kasir')
            ->assertSee('Kembali ke Sistem');

        // 1. Buka kasir dengan Mode Fullscreen aktif
        $this->actingAs($kasir)->post(route('pos.session.open'), [
            'opening_balance' => 250000,
            'fullscreen_mode' => '1',
        ])->assertRedirect(route('pos.index'));

        $this->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee('pos-fullscreen-mode')
            ->assertSee('Mode Kasir Fullscreen')
            ->assertSee('Kembali ke Sistem');

        // 2. Beralih sementara ke mode sidebar dari layar POS
        $this->get(route('pos.index', ['fullscreen' => 0]))
            ->assertStatus(200)
            ->assertDontSee('Mode Kasir Fullscreen')
            ->assertSee('Mode Fullscreen');

        // 3. Masuk lagi ke Mode Fullscreen lalu klik Kembali ke Sistem (shift tetap terbuka)
        $this->get(route('pos.index', ['fullscreen' => 1]))
            ->assertStatus(200)
            ->assertSee('Mode Kasir Fullscreen');

        $this->get(route('pos.exit-fullscreen'))
            ->assertRedirect(route('dashboard'));

        $this->assertFalse((bool) session('pos_fullscreen', false));
        $this->assertTrue(\App\Models\CashSession::where('user_id', $kasir->id)->where('status', 'open')->exists());
    }

    public function test_thermal_escpos_receipt_and_cash_drawer_kick(): void
    {
        $owner = $this->createStaffUser('owner');
        $cat = Category::create(['name' => 'Cat Thermal', 'is_active' => true]);
        $prod = Product::create([
            'category_id' => $cat->id,
            'name' => 'Semen Thermal 50Kg',
            'unit' => 'Sak',
            'purchase_price' => 50000,
            'selling_price' => 65000,
            'stock_minimum' => 2,
            'is_active' => true,
        ]);
        StockLedger::create([
            'product_id' => $prod->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'qty' => 10,
            'stock_before' => 0,
            'stock_after' => 10,
            'description' => 'Stok awal test thermal',
        ]);
        Wallet::create(['name' => 'Kas Laci Thermal', 'type' => 'cash', 'initial_balance' => 0, 'is_active' => true]);

        // 1. Update pengaturan printer thermal dari Profil Toko
        $this->actingAs($owner)
            ->put(route('setting.store.thermal'), [
                'thermal_enabled' => '1',
                'thermal_print_mode' => 'browser_serial',
                'thermal_paper_width' => '80',
                'thermal_printer_target' => 'POS80',
                'thermal_baud_rate' => '115200',
                'thermal_auto_print' => '1',
                'thermal_open_drawer' => '1',
                'thermal_footer_note' => 'Terima kasih pelanggan setia',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // 2. Test cetak thermal via endpoint setting
        $testRes = $this->postJson(route('setting.store.thermal-test'), ['open_drawer' => true]);
        $testRes->assertStatus(200)
            ->assertJson(['status' => 'success', 'mode' => 'browser_serial', 'paper_width' => 80, 'columns' => 42]);
        $decodedTest = base64_decode($testRes->json('raw_base64'), true);
        $this->assertNotFalse($decodedTest);
        $this->assertStringContainsString("\x1B@", $decodedTest);
        $this->assertStringContainsString("\x1Bp\x00\x19\xFA", $decodedTest);

        // 3. Buat transaksi POS tunai & verifikasi halaman POS + Struk + ESC/POS + Buka Laci
        $this->post(route('pos.session.open'), ['opening_balance' => 100000]);
        $this->get(route('pos.index'))->assertStatus(200)->assertSee('Buka Laci');

        $checkoutRes = $this->postJson(route('pos.store'), [
            'idempotency_key' => 'thm-' . Str::uuid(),
            'items' => [['product_id' => $prod->id, 'qty' => 2, 'unit_type' => 'primary']],
            'payment_method' => 'cash',
            'paid_amount' => 150000,
        ]);
        $checkoutRes->assertStatus(200);
        $sale = \App\Models\Sale::latest('id')->first();

        $this->get(route('pos.receipt', $sale->id))
            ->assertStatus(200)
            ->assertSee('Cetak Thermal 1-Klik')
            ->assertSee('Buka Laci Uang')
            ->assertSee('Preview Teks');

        $printRes = $this->postJson(route('pos.receipt.thermal-print', $sale->id));
        $printRes->assertStatus(200)
            ->assertJson(['status' => 'success', 'open_drawer' => true, 'columns' => 42]);
        $decodedReceipt = base64_decode($printRes->json('raw_base64'), true);
        $this->assertStringContainsString('Semen Thermal 50Kg', $decodedReceipt);
        $this->assertStringContainsString("\x1Bp\x00\x19\xFA", $decodedReceipt);

        $drawerRes = $this->postJson(route('pos.open-drawer'));
        $drawerRes->assertStatus(200)->assertJson(['status' => 'success']);
        $decodedDrawer = base64_decode($drawerRes->json('raw_base64'), true);
        $this->assertStringContainsString("\x1Bp\x00\x19\xFA", $decodedDrawer);
    }

    public function test_clean_xlsx_exports_and_flexible_smart_macro_import(): void
    {
        $owner = $this->createStaffUser('owner');
        $this->actingAs($owner);

        // 1. Verifikasi seluruh export menghasilkan file .xlsx rapi (bukan .csv terkompres di kolom A)
        $exportRoutes = [
            route('inventory.stock.export'),
            route('finance.cash-ledger.export'),
            route('reports.sales.export'),
            route('hr.payroll.export'),
            route('master.products.export'),
            route('daily-reports.export', ['format' => 'xlsx']),
        ];

        foreach ($exportRoutes as $url) {
            $res = $this->get($url);
            $res->assertStatus(200);
            $disp = (string) $res->headers->get('content-disposition');
            $this->assertStringContainsString('.xlsx', strtolower($disp), "Export {$url} harus berformat .xlsx");
        }

        // 2. Uji Auto-Deteksi Header Fleksibel (nama kolom bebas tanpa harus sesuai template baku)
        $flexCsv = implode("\n", [
            'SKU,NAMA ITEM,KELOMPOK,SATUAN,MODAL,HARGA TOKO,QTY',
            'FLEX-001,Pipa PVC 3/4 Rucika,Pemipaan,Batang,28000,36000,25',
        ]);
        $flexFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('makro_toko.csv', $flexCsv);
        $this->post(route('master.products.import'), ['file' => $flexFile])
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');

        $flexProd = Product::where('barcode', 'FLEX-001')->first();
        $this->assertNotNull($flexProd);
        $this->assertSame('Pipa PVC 3/4 Rucika', $flexProd->name);
        $this->assertEquals(36000, (float) $flexProd->selling_price);
        $this->assertEquals(25, (int) Product::withStock()->find($flexProd->id)->current_stock);

        // 3. Uji Smart Custom Column Mapper (inspeksi + mapping kolom bebas meski ada baris judul di atas header)
        $customCsv = implode("\n", [
            'DATA MASTER BARANG MACRO TOKO SENTOSA,,,,,,',
            'Update Terakhir: 30/11/2026,,,,,,',
            'Kolom Kode,Judul Barang Bebas,Golongan,UOM,Biaya Pokok,Bandrol Jual,Saldo Gudang',
            'MAC-99,Paku Beton Putih 5cm,Paku & Baut,Kotak,14000,19000,40',
        ]);
        $customFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('custom_macro.csv', $customCsv);

        $inspectRes = $this->postJson(route('master.products.import.inspect'), ['file' => $customFile]);
        $inspectRes->assertStatus(200)->assertJson(['status' => 'success']);
        $token = $inspectRes->json('token');
        $sheetName = $inspectRes->json('sheets.0.name');
        $this->assertNotEmpty($token);
        $this->assertNotEmpty($sheetName);

        $this->post(route('master.products.import.custom'), [
            'token' => $token,
            'sheet_name' => $sheetName,
            'header_row_index' => 2,
            'map' => [
                'barcode' => 0,
                'name' => 1,
                'category' => 2,
                'unit' => 3,
                'purchase_price' => 4,
                'selling_price' => 5,
                'stock' => 6,
            ],
        ])->assertRedirect(route('master.products.index'))->assertSessionHas('success');

        $macroProd = Product::where('barcode', 'MAC-99')->first();
        $this->assertNotNull($macroProd);
        $this->assertSame('Paku Beton Putih 5cm', $macroProd->name);
        $this->assertEquals(19000, (float) $macroProd->selling_price);
        $this->assertEquals(40, (int) Product::withStock()->find($macroProd->id)->current_stock);
    }

    public function test_auto_barcode_generation_on_store_import_and_barcode_page(): void
    {
        $owner = $this->createStaffUser('owner');
        $cat = Category::create(['name' => 'Amplas Test', 'is_active' => true]);

        // 1. Tambah produk manual tanpa mengisi barcode -> otomatis terisi SB000xxx
        $this->actingAs($owner)->post(route('master.products.store'), [
            'category_id' => $cat->id,
            'name' => 'Amplas Bulat Auto Store',
            'unit' => 'Lbr',
            'purchase_price' => 3000,
            'selling_price' => 5000,
            'stock_minimum' => 5,
            'is_active' => '1',
        ])->assertRedirect(route('master.products.index'));

        $stored = Product::where('name', 'Amplas Bulat Auto Store')->firstOrFail();
        $this->assertNotEmpty($stored->barcode);
        $this->assertStringStartsWith('SB', $stored->barcode);

        // 2. Import produk dari Excel tanpa kolom barcode -> otomatis terisi barcode
        $csv = "nama_produk,kategori,satuan,harga_beli,harga_jual,stok_awal\nAmplas Roll Auto Import,Amplas Test,Roll,20000,30000,10\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('auto_bc.csv', $csv);
        $this->post(route('master.products.import'), ['file' => $file])->assertRedirect(route('master.products.index'));
        $imported = Product::where('name', 'Amplas Roll Auto Import')->firstOrFail();
        $this->assertNotEmpty($imported->barcode);

        // 3. Produk lama tanpa barcode dapat dibuatkan 1-klik maupun massal di Cetak Label Barcode
        $legacySingle = Product::create([
            'category_id' => $cat->id,
            'name' => 'AMPLAS BULAT P240',
            'barcode' => null,
            'unit' => 'Lbr',
            'purchase_price' => 2500,
            'selling_price' => 4500,
            'stock_minimum' => 5,
            'is_active' => true,
        ]);
        $legacyBulk = Product::create([
            'category_id' => $cat->id,
            'name' => 'AMPLAS BULAT P400',
            'barcode' => null,
            'unit' => 'Lbr',
            'purchase_price' => 2500,
            'selling_price' => 4500,
            'stock_minimum' => 5,
            'is_active' => true,
        ]);

        $this->get(route('master.products.barcode'))
            ->assertStatus(200)
            ->assertSee('Buat Barcode Otomatis Sekarang')
            ->assertSee('Generate Semua Barcode Kosong');

        // Generate 1 produk via JSON
        $resSingle = $this->postJson(route('master.products.barcode.generate'), ['product_id' => $legacySingle->id]);
        $resSingle->assertStatus(200)->assertJson(['status' => 'success']);
        $legacySingle->refresh();
        $this->assertNotEmpty($legacySingle->barcode);

        // Generate massal sisa produk kosong
        $this->post(route('master.products.barcode.generate'))
            ->assertRedirect()
            ->assertSessionHas('success');
        $legacyBulk->refresh();
        $this->assertNotEmpty($legacyBulk->barcode);
    }

    public function test_online_buyers_separated_kepala_toko_label_and_super_admin_restrictions(): void
    {
        $owner = $this->createStaffUser('owner');
        $kepalaToko = $this->createStaffUser('admin');
        $superAdmin = $this->createStaffUser('super_admin');
        $pembeli = User::create([
            'name' => 'Pembeli Terpisah Test',
            'email' => 'pembeli_sep_' . Str::random(5) . '@sentosa.test',
            'password' => Hash::make('password'),
            'role' => 'pelanggan',
            'phone' => '081900011122',
        ]);

        // 1. User pembeli TIDAK muncul di Data Karyawan, tapi muncul di menu khusus User Pembeli Online
        $this->actingAs($owner)
            ->get(route('hr.employees.index'))
            ->assertStatus(200)
            ->assertDontSee($pembeli->email)
            ->assertSee('User Pembeli Online');

        $this->get(route('hr.employees.create'))
            ->assertStatus(200)
            ->assertSee('Kepala Toko');

        $this->get(route('master.online-users.index'))
            ->assertStatus(200)
            ->assertSee($pembeli->name)
            ->assertSee($pembeli->email);

        $this->post(route('master.online-users.toggle', $pembeli->id))->assertRedirect();
        $this->assertSame('nonaktif', $pembeli->fresh()->employee_status);

        // 2. Owner melihat label KEPALA TOKO & opsi Super Admin di Akses & Sandi
        $this->get(route('setting.access.index'))
            ->assertStatus(200)
            ->assertSee('KEPALA TOKO')
            ->assertSee('SUPER ADMIN');

        // 3. Kepala Toko tetap dapat membuka Payroll & Dompet Kas, tapi diblokir dari Akses & Sandi
        $this->actingAs($kepalaToko);
        $this->get(route('hr.payroll.index'))->assertStatus(200);
        $this->get(route('finance.wallets.index'))->assertStatus(200);
        $this->get(route('setting.access.index'))->assertStatus(403);

        // 4. Super Admin: boleh pantau operasional, namun DILARANG akses gaji, dompet, buku kas, laba/HPP, strategi, profil/rekening, backup, & akses
        $this->actingAs($superAdmin);
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Dashboard Pemantauan Operasional')
            ->assertDontSee('Saldo Dompet &amp; Rekening', false)
            ->assertDontSee('Margin Bersih');

        $this->get(route('master.products.index'))->assertStatus(200);
        $this->get(route('master.online-users.index'))->assertStatus(200);
        $this->get(route('inventory.po.index'))->assertStatus(200);
        $this->get(route('inventory.invoices.index'))->assertStatus(200)->assertDontSee('Catat Nota Manual');
        $this->get(route('reports.sales.index'))->assertStatus(200)->assertDontSee('Estimasi Laba Kotor');
        $this->get(route('hr.attendance.index'))->assertStatus(200)->assertDontSee('Gaji Full');
        $this->get(route('hr.employees.index'))->assertStatus(200);
        $this->get(route('hr.employees.create'))->assertStatus(200)->assertDontSee('Gaji Full Bulanan');
        $this->get(route('setting.checklists.index'))->assertStatus(200);

        // Larangan keras Super Admin -> 403
        $this->get(route('hr.payroll.index'))->assertStatus(403);
        $this->get(route('hr.attendance.export-monthly'))->assertStatus(403);
        $this->get(route('finance.wallets.index'))->assertStatus(403);
        $this->get(route('finance.cash-ledger.index'))->assertStatus(403);
        $this->get(route('finance.cash-flow.index'))->assertStatus(403);
        $this->get(route('setting.targets.index'))->assertStatus(403);
        $this->get(route('setting.store.index'))->assertStatus(403);
        $this->get(route('setting.backup.index'))->assertStatus(403);
        $this->get(route('setting.access.index'))
            ->assertStatus(200)
            ->assertSee('Batas Super Admin')
            ->assertDontSee($owner->email)
            ->assertDontSee($kepalaToko->email);
        $this->post(route('inventory.invoices.store'), [])->assertStatus(403);

        // 5. Hapus akun pembeli uji lewat menu User Pembeli Online
        $this->actingAs($owner)
            ->delete(route('master.online-users.destroy', $pembeli->id))
            ->assertRedirect();
        $this->assertNull(User::find($pembeli->id));
    }

    public function test_qris_checkout_payment_notification_and_pos_flow(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $owner = $this->createStaffUser('owner');
        $kasir = $this->createStaffUser('kasir');

        $qrisWallet = Wallet::create([
            'name' => 'QRIS Gopay Toko',
            'type' => 'ewallet',
            'account_number' => '081200009999',
            'account_holder' => 'Sentosa Bangunan',
            'initial_balance' => 0,
            'is_active' => true,
            'show_on_catalog' => false,
        ]);

        // 1. Owner unggah gambar QRIS statis toko & pilih dompet QRIS
        $this->actingAs($owner);
        $qrisFile = \Illuminate\Http\UploadedFile::fake()->image('qris_toko.png', 240, 240);
        $this->put(route('setting.store.update'), [
            'store_name' => 'Sentosa Bangunan',
            'store_address' => \App\Models\StoreSetting::DEFAULT_ADDRESS,
            'store_phone' => '081234567890',
            'qris_label' => 'QRIS Sentosa Landak',
            'qris_wallet_id' => $qrisWallet->id,
            'qris_image' => $qrisFile,
            'show_customer_accounts' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $setting = \App\Models\StoreSetting::current()->fresh();
        $this->assertNotNull($setting->qris_image);
        $this->assertSame('QRIS Sentosa Landak', $setting->qris_label);
        $this->assertSame($qrisWallet->id, (int) $setting->qris_wallet_id);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($setting->qris_image);

        // 2. Pembeli checkout online memilih metode QRIS
        $cat = Category::create(['name' => 'QRIS Material ' . uniqid(), 'is_active' => true]);
        $prod = Product::create([
            'category_id' => $cat->id,
            'name' => 'Cat Tembok QRIS 5Kg',
            'unit' => 'Pail',
            'purchase_price' => 90000,
            'selling_price' => 125000,
            'stock_minimum' => 2,
            'is_active' => true,
        ]);
        StockLedger::create([
            'product_id' => $prod->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'qty' => 10,
            'stock_before' => 0,
            'stock_after' => 10,
            'description' => 'Stok awal test QRIS',
        ]);

        $this->post('/logout');
        $this->get(route('catalog.checkout'))
            ->assertStatus(200)
            ->assertSee('QRIS')
            ->assertSee('Upload Bukti Pembayaran QRIS');

        $cartPayload = json_encode([['id' => $prod->id, 'qty' => 2]]);

        // Checkout QRIS tanpa upload bukti wajib ditolak
        $this->post(route('catalog.store-order'), [
            'customer_name' => 'Pembeli QRIS Tanpa Bukti',
            'phone' => '081299988877',
            'shipping_method' => 'ambil',
            'payment_method' => 'qris',
            'cart_data' => $cartPayload,
        ])->assertSessionHasErrors('payment_proof');

        // Checkout QRIS dengan upload bukti langsung tersimpan + memicu notifikasi kasir
        $checkoutProof = \Illuminate\Http\UploadedFile::fake()->image('bukti_qris_checkout.jpg', 200, 300);
        $checkoutRes = $this->post(route('catalog.store-order'), [
            'customer_name' => 'Pembeli QRIS Online',
            'phone' => '081299988877',
            'shipping_method' => 'ambil',
            'payment_method' => 'qris',
            'payment_proof' => $checkoutProof,
            'cart_data' => $cartPayload,
        ]);

        $order = PublicOrder::where('customer_name', 'Pembeli QRIS Online')->firstOrFail();
        $checkoutRes->assertRedirect(route('catalog.success', $order->order_code));
        $this->assertSame('qris', $order->payment_method);
        $this->assertSame('waiting_verification', $order->payment_status);
        $this->assertNotNull($order->paid_notified_at);
        $this->assertNotNull($order->payment_proof_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($order->payment_proof_path);

        $this->get(route('catalog.success', $order->order_code))
            ->assertStatus(200)
            ->assertSee('QRIS Sentosa Landak')
            ->assertSee('Lihat Bukti Bayar Terkirim');

        // 3. Pembeli dapat kirim ulang bukti baru bila diperlukan
        $proofFile = \Illuminate\Http\UploadedFile::fake()->image('bukti_qris.jpg', 200, 300);
        $this->post(route('catalog.confirm-payment', $order->order_code), [
            'payment_proof' => $proofFile,
        ])->assertRedirect()->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('waiting_verification', $order->payment_status);
        $this->assertNotNull($order->paid_notified_at);
        $this->assertNotNull($order->payment_proof_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($order->payment_proof_path);

        // Endpoint polling kasir mengembalikan alert pembayaran masuk
        $this->actingAs($kasir);
        $this->getJson(route('public-orders.pending-count'))
            ->assertOk()
            ->assertJsonPath('payment_waiting_count', 1)
            ->assertJsonPath('latest_payment_order.order_code', $order->order_code)
            ->assertJsonPath('latest_payment_order.payment_method', 'QRIS');

        // 4. Kasir memverifikasi pembayaran QRIS masuk -> masuk ke CashLedger dompet QRIS
        $this->get(route('public-orders.index'))
            ->assertStatus(200)
            ->assertSee('Bayar Masuk')
            ->assertSee('Bukti Bayar');

        $this->post(route('public-orders.verify-payment', $order->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->payment_verified_at);
        $this->assertEquals(250000.0, (float) $qrisWallet->fresh()->current_balance);

        // Mengemas pesanan tidak menggandakan kas masuk
        $this->post(route('public-orders.status', $order->id), ['status' => 'packed'])
            ->assertRedirect();
        $this->assertEquals(250000.0, (float) $qrisWallet->fresh()->current_balance);

        // 5. Transaksi QRIS langsung di Kasir POS + Struk + ESC/POS + Void
        $this->post(route('pos.session.open'), ['opening_balance' => 100000]);
        $this->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee('QRIS (Scan Barcode)')
            ->assertSee('QRIS Sentosa Landak');

        $posRes = $this->postJson(route('pos.store'), [
            'idempotency_key' => 'qris-' . Str::uuid(),
            'items' => [['product_id' => $prod->id, 'qty' => 1]],
            'payment_method' => 'qris',
            'paid_amount' => 125000,
        ]);
        $posRes->assertOk()->assertJson(['status' => 'success']);
        $saleId = (int) basename((string) $posRes->json('redirect'));

        $this->assertEquals(375000.0, (float) $qrisWallet->fresh()->current_balance);

        $this->get(route('pos.receipt', $saleId))
            ->assertStatus(200)
            ->assertSee('QRIS');

        $this->getJson(route('pos.receipt.escpos', $saleId))
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('open_drawer', false);

        $this->actingAs($owner)
            ->getJson(route('daily-reports.pos-summary', ['date' => date('Y-m-d')]))
            ->assertOk()
            ->assertJsonPath('qris', 125000);

        $this->actingAs($kasir)
            ->post(route('pos.void', $saleId), ['reason' => 'Batal QRIS test'])
            ->assertRedirect();
        $this->assertEquals(250000.0, (float) $qrisWallet->fresh()->current_balance);

        // 6. Pilihan cepat multi-bank di Profil Toko & hapus rekening tidak terpakai
        $this->actingAs($owner)->get(route('setting.store.index'))
            ->assertStatus(200)
            ->assertSee('Pilih Cepat Bank:')
            ->assertSee('Bank BRI')
            ->assertSee('Bank Mandiri')
            ->assertSee('Bank BNI')
            ->assertSee('Bank Kalbar');

        // Rekening QRIS sudah punya riwayat kas -> aman, tidak boleh terhapus
        $this->delete(route('finance.wallets.destroy', $qrisWallet->id))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotNull(Wallet::find($qrisWallet->id));

        // Rekening kosong yang baru dibuat boleh dihapus
        $unusedBank = Wallet::create([
            'name' => 'Bank BRI Test Hapus',
            'type' => 'bank',
            'initial_balance' => 0,
            'is_active' => true,
        ]);
        $this->delete(route('finance.wallets.destroy', $unusedBank->id))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull(Wallet::find($unusedBank->id));
    }

    public function test_daily_report_form_and_visibility_filtered_per_role(): void
    {
        $owner = $this->createStaffUser('owner');
        $superAdmin = $this->createStaffUser('super_admin');
        $kasir = $this->createStaffUser('kasir');
        $gudang = $this->createStaffUser('gudang');
        $driver = $this->createStaffUser('driver');
        $karyawan = $this->createStaffUser('karyawan');

        // 1. Karyawan biasa: hanya Piket, Foto, Ceklis Sore; tanpa Kasir, Barang Datang, Aset, Absensi
        $this->actingAs($karyawan)
            ->get(route('daily-reports.create'))
            ->assertStatus(200)
            ->assertSee('1. Piket, Kebersihan')
            ->assertSee('7. Daftar Ceklis Pagi')
            ->assertDontSee('2. Laporan Uang Kasir')
            ->assertDontSee('3. Barang Datang')
            ->assertDontSee('4. Pemeriksaan Aset')
            ->assertDontSee('5. Ringkasan Absensi');

        $this->getJson(route('daily-reports.pos-summary'))->assertStatus(403);
        $this->get(route('daily-reports.export'))->assertStatus(403);

        $this->post(route('daily-reports.store'), [
            'date' => date('Y-m-d'),
            'piket' => 'Display depan bersih dan rapi',
            'ceklis_sore' => 'Pintu kaca terkunci, lampu padam',
            'uang_besar' => 9999999, // coba tamper field kasir -> harus diabaikan
        ])->assertRedirect(route('daily-reports.index'));

        $karyawanReport = \App\Models\DailyReport::where('user_id', $karyawan->id)->latest('id')->firstOrFail();
        $this->assertEquals(0, (float) ($karyawanReport->report_data['laporan_kasir']['total_kasir'] ?? -1));
        $this->assertNull($karyawanReport->report_data['barang_datang']);

        // 2. Kasir: wajib Uang Kasir & Ceklis Sore, tanpa Barang Datang/Absensi
        $this->actingAs($kasir)
            ->get(route('daily-reports.create'))
            ->assertStatus(200)
            ->assertSee('2. Laporan Uang Kasir')
            ->assertSee('7. Daftar Ceklis Pagi')
            ->assertDontSee('3. Barang Datang')
            ->assertDontSee('5. Ringkasan Absensi');

        $this->getJson(route('daily-reports.pos-summary'))->assertStatus(200);
        $this->get(route('daily-reports.export'))->assertStatus(403);

        $this->post(route('daily-reports.store'), [
            'date' => date('Y-m-d'),
            'uang_kecil' => 200000,
            'uang_besar' => 1500000,
            'transfer' => 300000,
            'ceklis_sore' => 'Kasir tutup & laci aman',
        ])->assertRedirect(route('daily-reports.index'));

        $kasirReport = \App\Models\DailyReport::where('user_id', $kasir->id)->latest('id')->firstOrFail();
        $this->assertEquals(2000000.0, (float) $kasirReport->report_data['laporan_kasir']['total_kasir']);

        // 3. Gudang: tanpa Laporan Uang Kasir & Absensi
        $this->actingAs($gudang)
            ->get(route('daily-reports.create'))
            ->assertStatus(200)
            ->assertSee('3. Barang Datang')
            ->assertSee('4. Pemeriksaan Aset')
            ->assertDontSee('2. Laporan Uang Kasir')
            ->assertDontSee('5. Ringkasan Absensi');

        $this->getJson(route('daily-reports.pos-summary'))->assertStatus(403);

        $this->post(route('daily-reports.store'), [
            'date' => date('Y-m-d'),
            'piket' => 'Rak semen dirapikan',
            'barang_datang' => '50 Sak Semen Tiga Roda masuk',
            'cek_aset' => 'Troli dan timbangan aman',
            'ceklis_sore' => 'Gembok gudang terkunci',
        ])->assertRedirect(route('daily-reports.index'));

        // 4. Driver: hanya Kendaraan, Retase/Jam Jalan & Foto
        $this->actingAs($driver)
            ->get(route('daily-reports.create'))
            ->assertStatus(200)
            ->assertSee('4. Pemeriksaan Aset')
            ->assertSee('5. Ringkasan Retase')
            ->assertDontSee('1. Piket, Kebersihan')
            ->assertDontSee('2. Laporan Uang Kasir')
            ->assertDontSee('3. Barang Datang')
            ->assertDontSee('7. Daftar Ceklis Pagi');

        $this->post(route('daily-reports.store'), [
            'date' => date('Y-m-d'),
            'cek_aset' => 'Pickup L300 aman, BBM terisi',
            'absensi' => '4 trip pengiriman selesai jam 16:45',
        ])->assertRedirect(route('daily-reports.index'));

        // 5. Super Admin: melihat laporan masuk di index TANPA kolom/nominal Total Kasir, & form tanpa Laporan Uang Kasir
        $this->actingAs($superAdmin)
            ->get(route('daily-reports.create'))
            ->assertStatus(200)
            ->assertSee('5. Ringkasan Absensi')
            ->assertDontSee('2. Laporan Uang Kasir');

        $this->getJson(route('daily-reports.pos-summary'))->assertStatus(403);
        $this->get(route('daily-reports.export'))->assertStatus(403);

        $this->get(route('daily-reports.index'))
            ->assertStatus(200)
            ->assertSee($driver->name)
            ->assertDontSee('Total Kasir')
            ->assertDontSee('Rp 2.000.000');

        // 6. Karyawan hanya melihat laporannya sendiri (tidak lihat nominal kasir)
        $this->actingAs($karyawan)
            ->get(route('daily-reports.index'))
            ->assertStatus(200)
            ->assertSee($karyawan->name)
            ->assertDontSee('Total Kasir')
            ->assertDontSee('Rp 2.000.000');

        // 7. Owner melihat semua laporan lengkap + Total Kasir + bisa Export Excel
        $this->actingAs($owner)
            ->get(route('daily-reports.index'))
            ->assertStatus(200)
            ->assertSee('Total Kasir')
            ->assertSee('Rp 2.000.000')
            ->assertSee($driver->name);
        $this->get(route('daily-reports.export'))->assertStatus(200);
    }

    public function test_role_route_and_ui_boundaries_hardened(): void
    {
        $owner = $this->createStaffUser('owner');
        $superAdmin = $this->createStaffUser('super_admin');
        $gudang = $this->createStaffUser('gudang');
        $driver = $this->createStaffUser('driver');
        $karyawan = $this->createStaffUser('karyawan');

        $cust = Customer::create([
            'name' => 'Pelanggan Audit Role',
            'type' => 'reguler',
            'phone' => '081344455566',
            'is_active' => true,
        ]);

        // 1. Karyawan: sidebar bersih tanpa link kembar Beranda Karyawan & rute operasional diblokir 403
        $this->actingAs($karyawan)
            ->get(route('hr.attendance.index'))
            ->assertStatus(200)
            ->assertDontSee('Beranda Karyawan')
            ->assertDontSee('QR Web Pelanggan');

        $this->get(route('public-orders.index'))->assertStatus(403);
        $this->get(route('master.products.index'))->assertStatus(403);
        $this->get(route('master.customers.index'))->assertStatus(403);
        $this->get(route('inventory.po.index'))->assertStatus(403);
        $this->get(route('reports.sales.index'))->assertStatus(403);
        $this->get(route('fleet.jobs.index'))->assertStatus(403);
        $this->get(route('project.projects.index'))->assertStatus(403);

        // 2. Driver: sidebar tanpa Aset & Peralatan, Daftar Armada read-only, aset/proyek/produk/orders/sales -> 403
        $this->actingAs($driver)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Aset &amp; Peralatan', false);

        $this->get(route('fleet.vehicles.index'))
            ->assertStatus(200)
            ->assertDontSee('Tambah Kendaraan');

        $this->get(route('fleet.jobs.index'))
            ->assertStatus(200)
            ->assertDontSee('Buat Perjalanan')
            ->assertDontSee('Laba Bersih Angkutan');

        $this->get(route('fleet.assets.index'))->assertStatus(403);
        $this->get(route('fleet.vehicles.create'))->assertStatus(403);
        $this->get(route('fleet.jobs.create'))->assertStatus(403);
        $this->get(route('project.projects.index'))->assertStatus(403);
        $this->get(route('public-orders.index'))->assertStatus(403);
        $this->get(route('master.products.index'))->assertStatus(403);
        $this->get(route('reports.sales.index'))->assertStatus(403);

        // 3. Gudang: tidak boleh buka Proyek, Register Aset, atau Laporan Penjualan
        $this->actingAs($gudang);
        $this->get(route('project.projects.index'))->assertStatus(403);
        $this->get(route('fleet.assets.index'))->assertStatus(403);
        $this->get(route('reports.sales.index'))->assertStatus(403);

        // 4. Super Admin: Dashboard tanpa Tren Omzet, Sales Report tanpa Total Omzet/Export, Customer tanpa Catat Bon/Deposit
        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Tren Omzet 7 Hari Terakhir');

        $this->get(route('reports.sales.index'))
            ->assertStatus(200)
            ->assertDontSee('Total Omzet Penjualan')
            ->assertDontSee('Export Excel (.xlsx)');
        $this->get(route('reports.sales.export'))->assertStatus(403);

        $this->get(route('master.customers.show', $cust->id))
            ->assertStatus(200)
            ->assertDontSee('Top Up Deposit')
            ->assertDontSee('Catat / Lunasi Bon');

        $this->post(route('master.customers.debt', $cust->id), [])->assertStatus(403);
        $this->post(route('master.customers.deposit', $cust->id), [])->assertStatus(403);

        // 5. Owner tetap bisa melihat kartu Penjualan Transfer & QRIS di Dashboard
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Penjualan Transfer &amp; QRIS (POS)', false);
    }

    public function test_login_rate_limit_self_password_change_and_gudang_products_link(): void
    {
        \Illuminate\Support\Facades\RateLimiter::clear('staff-login:limit_staff@sentosa.test|127.0.0.1');
        \Illuminate\Support\Facades\RateLimiter::clear('customer-login:limit_buyer@sentosa.test|127.0.0.1');

        $staff = User::create([
            'name' => 'Staff Uji Sandi',
            'email' => 'limit_staff@sentosa.test',
            'password' => Hash::make('password'),
            'role' => 'kasir',
        ]);
        $buyer = User::create([
            'name' => 'Buyer Uji Limit',
            'email' => 'limit_buyer@sentosa.test',
            'password' => Hash::make('password'),
            'role' => 'pelanggan',
        ]);

        // 1. Pembatas percobaan login salah (5x gagal -> blok sementara)
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => $staff->email,
                'password' => 'salah-terus',
            ])->assertSessionHasErrors('email');
        }
        $this->post(route('login'), [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login gagal', session('errors')->first('email'));

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('customer.login'), [
                'email' => $buyer->email,
                'password' => 'salah-terus',
            ])->assertSessionHasErrors('email');
        }
        $this->post(route('customer.login'), [
            'email' => $buyer->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        // 2. Staff dapat ganti password sendiri tanpa lewat Owner
        $this->actingAs($staff)
            ->get(route('profile.password'))
            ->assertStatus(200)
            ->assertSee('Ganti Password Saya');

        $this->put(route('profile.password.update'), [
            'current_password' => 'bukan-password',
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertTrue(Hash::check('SandiBaru123', $staff->fresh()->password));

        // 3. Gudang melihat tautan Produk & Barcode di sidebarnya
        $gudang = $this->createStaffUser('gudang');
        $this->actingAs($gudang)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Produk &amp; Barcode', false)
            ->assertSee('Ganti Password');

        // 4. Nomor rekening bank langsung muncul saat pilih Transfer Bank di Checkout & POS
        $bankWallet = Wallet::create([
            'name' => 'Bank BRI Sentosa Test',
            'type' => 'bank',
            'account_number' => '554433221100',
            'account_holder' => 'Owner Sentosa',
            'initial_balance' => 0,
            'is_active' => true,
            'show_on_catalog' => true,
        ]);

        $this->post('/logout');
        $this->get(route('catalog.checkout'))
            ->assertStatus(200)
            ->assertSee('Rekening Transfer Resmi')
            ->assertSee('554433221100')
            ->assertSee('Owner Sentosa');

        $this->actingAs($staff);
        CashSession::create([
            'user_id' => $staff->id,
            'start_time' => now(),
            'opening_balance' => 100000,
            'status' => 'open',
        ]);
        $this->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee('Nomor Rekening Transfer Toko')
            ->assertSee($bankWallet->account_number);
    }

    public function test_qa_audit_integrity_financial_concurrency_and_validation_fixes(): void
    {
        $owner = $this->createStaffUser('owner');
        $kasir = $this->createStaffUser('kasir');
        $staff = $this->createStaffUser('karyawan');

        $cashWallet = Wallet::create([
            'name' => 'Kas QA Test',
            'type' => 'cash',
            'initial_balance' => 1000000,
            'is_active' => true,
        ]);
        $bankWallet = Wallet::create([
            'name' => 'Bank QA Test',
            'type' => 'bank',
            'account_number' => '9988776655',
            'initial_balance' => 0,
            'is_active' => true,
        ]);

        $cat = Category::create(['name' => 'QA Material ' . Str::random(4)]);
        $prod = Product::create([
            'category_id' => $cat->id,
            'barcode' => 'QA-' . Str::random(6),
            'name' => 'Semen QA 50Kg',
            'unit' => 'Sak',
            'purchase_price' => 50000,
            'selling_price' => 100000,
            'stock_minimum' => 2,
            'is_active' => true,
        ]);
        StockLedger::create([
            'product_id' => $prod->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'qty' => 5,
            'stock_before' => 0,
            'stock_after' => 5,
            'description' => 'Initial QA Stock',
        ]);

        // 1. Customer addDeposit masuk ke CashLedger & destroy pelanggan bersaldo ditolak
        $cust = Customer::create([
            'name' => 'Kontraktor QA',
            'type' => 'kontraktor',
            'deposit_balance' => 0,
            'is_active' => true,
        ]);
        $this->actingAs($owner)->post(route('master.customers.deposit', $cust->id), [
            'amount' => 300000,
            'wallet_id' => $cashWallet->id,
            'description' => 'Deposit QA Awal',
        ])->assertSessionHas('success');

        $this->assertEquals(300000.0, (float) $cust->fresh()->deposit_balance);
        $this->assertEquals(1300000.0, (float) $cashWallet->fresh()->current_balance);
        $this->assertDatabaseHas('cash_ledgers', [
            'reference_type' => Customer::class,
            'reference_id' => $cust->id,
            'category' => 'deposit_pelanggan',
            'type' => 'in',
            'amount' => 300000,
        ]);

        $this->delete(route('master.customers.destroy', $cust->id))->assertSessionHas('error');
        $this->assertNotNull(Customer::find($cust->id));

        $cleanCust = Customer::create(['name' => 'Hapus Bersih', 'type' => 'reguler', 'is_active' => true]);
        $this->delete(route('master.customers.destroy', $cleanCust->id))->assertRedirect(route('master.customers.index'));
        $this->assertNull(Customer::find($cleanCust->id));

        // 2. Pesanan Online: tidak boleh loncat status & tidak mencatat kas masuk sebelum bayar lunas
        $order = PublicOrder::create([
            'order_code' => 'PUB-QA-' . strtoupper(Str::random(4)),
            'customer_name' => 'Pembeli QA Online',
            'phone' => '081200001111',
            'shipping_method' => 'ambil',
            'address' => 'Ambil di Toko',
            'shipping_cost' => 0,
            'payment_method' => 'transfer',
            'payment_status' => 'unpaid',
            'total_amount' => 100000,
            'status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $prod->id,
            'qty' => 1,
            'price_snapshot' => 100000,
            'subtotal' => 100000,
        ]);

        // Loncat pending -> shipped ditolak
        $this->actingAs($kasir)->post(route('public-orders.status', $order->id), ['status' => 'shipped'])
            ->assertSessionHas('error');
        $this->assertSame('pending', $order->fresh()->status);

        // Kemas saat unpaid -> stok turun, namun kas BELUM bertambah
        $this->post(route('public-orders.status', $order->id), ['status' => 'packed'])
            ->assertSessionHas('success');
        $this->assertSame('packed', $order->fresh()->status);
        $this->assertEquals(4, Product::withStock()->find($prod->id)->current_stock);
        $this->assertDatabaseMissing('cash_ledgers', [
            'reference_type' => PublicOrder::class,
            'reference_id' => $order->id,
            'type' => 'in',
        ]);

        // Verifikasi pembayaran baru mencatat kas masuk ke bank/kas
        $this->post(route('public-orders.verify-payment', $order->id))->assertSessionHas('success');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseHas('cash_ledgers', [
            'reference_type' => PublicOrder::class,
            'reference_id' => $order->id,
            'type' => 'in',
            'amount' => 100000,
        ]);

        // 3. POS validations & Payroll kasbon isolation + void paid employee_debt compensation
        $this->post(route('pos.session.open'), ['opening_balance' => 100000]);

        // Potong gaji tanpa employee_id ditolak
        $this->postJson(route('pos.store'), [
            'idempotency_key' => 'emp-missing-' . Str::uuid(),
            'items' => [['product_id' => $prod->id, 'qty' => 1]],
            'payment_method' => 'employee_debt',
            'paid_amount' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors('employee_id');

        // Cash kurang bayar ditolak
        $this->postJson(route('pos.store'), [
            'idempotency_key' => 'underpay-' . Str::uuid(),
            'items' => [['product_id' => $prod->id, 'qty' => 1]],
            'payment_method' => 'cash',
            'paid_amount' => 50000,
        ])->assertStatus(422);

        // Duplikat product_id melebihi total stok (4 sisa: 2 + 3 = 5) ditolak
        $this->postJson(route('pos.store'), [
            'idempotency_key' => 'dup-stock-' . Str::uuid(),
            'items' => [
                ['product_id' => $prod->id, 'qty' => 2],
                ['product_id' => $prod->id, 'qty' => 3],
            ],
            'payment_method' => 'cash',
            'paid_amount' => 500000,
        ])->assertStatus(422);

        // Belanja kasbon 1 oleh karyawan -> generate payroll -> belanja kasbon 2 sesudah generate
        $debtRes1 = $this->postJson(route('pos.store'), [
            'idempotency_key' => 'edebt1-' . Str::uuid(),
            'items' => [['product_id' => $prod->id, 'qty' => 1]],
            'payment_method' => 'employee_debt',
            'employee_id' => $staff->id,
            'paid_amount' => 0,
        ])->assertOk();
        $saleId1 = (int) basename((string) $debtRes1->json('redirect'));

        // Catat kehadiran agar net_salary > debt_deduction
        \App\Models\Attendance::create([
            'user_id' => $staff->id,
            'date' => date('Y-m-d'),
            'status' => 'hadir',
            'clock_in' => '08:00:00',
            'clock_out' => '18:00:00',
            'hok' => 3,
        ]);

        $this->actingAs($owner)->post(route('hr.payroll.generate'), [
            'month' => (int) date('n'),
            'year' => (int) date('Y'),
            'working_days' => 26,
        ])->assertSessionHas('success');

        $payroll = Payroll::where('user_id', $staff->id)
            ->where('month', (int) date('n'))
            ->where('year', (int) date('Y'))
            ->firstOrFail();
        $this->assertEquals(100000.0, (float) $payroll->debt_deduction);

        // Kasbon baru SETELAH generate payroll
        $this->actingAs($kasir)->postJson(route('pos.store'), [
            'idempotency_key' => 'edebt2-' . Str::uuid(),
            'items' => [['product_id' => $prod->id, 'qty' => 1]],
            'payment_method' => 'employee_debt',
            'employee_id' => $staff->id,
            'paid_amount' => 0,
        ])->assertOk();

        // Bayar gaji -> hanya kasbon pertama yg lunas; kasbon kedua tetap unpaid!
        $this->actingAs($owner)->post(route('hr.payroll.pay', $payroll->id), [
            'wallet_id' => $cashWallet->id,
        ])->assertSessionHas('success');

        $this->assertSame('paid', \App\Models\EmployeeDebt::where('sale_id', $saleId1)->value('status'));
        $this->assertSame('unpaid', \App\Models\EmployeeDebt::where('user_id', $staff->id)->where('sale_id', '!=', $saleId1)->value('status'));

        // Slip gaji berstatus paid tidak bisa diubah bonusnya atau dibayar 2x
        $this->put(route('hr.payroll.bonus', $payroll->id), ['allowance' => 999999])->assertSessionHas('error');
        $this->post(route('hr.payroll.pay', $payroll->id), ['wallet_id' => $cashWallet->id])->assertSessionHas('error');

        // Void struk potong gaji yang kasbonnya sudah paid -> tercatat kompensasi kas & void 2x ditolak
        $this->actingAs($kasir)->post(route('pos.void', $saleId1), ['reason' => 'Batal pasca gajian'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('cash_ledgers', [
            'reference_type' => \App\Models\Sale::class,
            'reference_id' => $saleId1,
            'type' => 'out',
            'category' => 'retur_penjualan',
        ]);
        $this->post(route('pos.void', $saleId1))->assertSessionHas('error');

        // 4. Transfer dompet & Kas keluar tidak boleh membuat saldo minus
        $this->actingAs($owner)->post(route('finance.wallets.transfer'), [
            'from_wallet_id' => $bankWallet->id,
            'to_wallet_id' => $cashWallet->id,
            'amount' => 500000,
            'date' => date('Y-m-d'),
        ])->assertSessionHas('error');

        $this->post(route('finance.cash-ledger.store'), [
            'type' => 'out',
            'wallet_id' => $bankWallet->id,
            'amount' => 100000,
            'description' => 'Coba minus',
            'date' => date('Y-m-d'),
        ])->assertSessionHas('error');

        // 5. Retur pembelian cut_debt melebihi nota supplier mengembalikan selisihnya ke kas
        $sup = Supplier::create(['name' => 'Supplier QA', 'is_active' => true]);
        $supInv = SupplierInvoice::create([
            'supplier_id' => $sup->id,
            'invoice_number' => 'INV-SUP-QA-' . Str::random(4),
            'total_amount' => 50000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $this->post(route('inventory.returns.store'), [
            'return_number' => 'RET-QA-' . Str::random(4),
            'supplier_id' => $sup->id,
            'return_date' => date('Y-m-d'),
            'resolution' => 'cut_debt',
            'wallet_id' => $bankWallet->id,
            'items' => [['product_id' => $prod->id, 'qty' => 2, 'price' => 100000]],
        ])->assertRedirect(route('inventory.returns.index'));

        $this->assertSame('paid', $supInv->fresh()->status);
        $this->assertEquals(150000.0, (float) $bankWallet->fresh()->current_balance);

        // Bayar ulang nota yang sudah lunas ditolak
        $this->post(route('inventory.invoices.pay', $supInv->id), [
            'amount' => 10000,
            'payment_date' => date('Y-m-d'),
            'wallet_id' => $cashWallet->id,
        ])->assertSessionHas('error');

        // 6. Proyek berstatus completed menolak termin dan realisasi material
        $closedProject = Project::create([
            'name' => 'Proyek Selesai QA',
            'budget' => 5000000,
            'start_date' => date('Y-m-d'),
            'status' => 'completed',
        ]);
        $this->post(route('project.projects.payments.store', $closedProject->id), [
            'amount' => 100000,
            'payment_date' => date('Y-m-d'),
        ])->assertSessionHas('error');
        $this->post(route('project.projects.materials.store', $closedProject->id), [
            'product_id' => $prod->id,
            'qty' => 1,
            'unit_price' => 100000,
            'used_date' => date('Y-m-d'),
        ])->assertSessionHas('error');

        // 7. Owner tidak dapat menurunkan role dirinya sendiri
        $this->actingAs($owner)->put(route('setting.access.update', $owner->id), [
            'role' => 'kasir',
        ])->assertSessionHas('error');
        $this->assertSame('owner', $owner->fresh()->role);
    }

    public function test_all_menus_and_routes_render_cleanly_with_timber_pine_theme(): void
    {
        $owner = $this->createStaffUser('owner');
        $kasir = $this->createStaffUser('kasir');
        $gudang = $this->createStaffUser('gudang');
        $driver = $this->createStaffUser('driver');
        $karyawan = $this->createStaffUser('karyawan');
        $superAdmin = $this->createStaffUser('super_admin');
        $pelanggan = $this->createStaffUser('pelanggan');

        // 1. Public & Auth routes
        foreach (['login', 'customer.login', 'customer.register', 'catalog.index', 'catalog.checkout', 'catalog.track'] as $routeName) {
            $res = $this->get(route($routeName));
            $res->assertStatus(200);
            $this->assertStringNotContainsString('— Sentosa Bangunan', $res->getContent());
        }

        $this->actingAs($pelanggan)->get(route('catalog.account'))->assertStatus(200);

        // 2. All Owner ERP menu routes (every link in sidebar)
        $ownerRoutes = [
            'dashboard',
            'setting.targets.index',
            'daily-reports.index',
            'daily-reports.create',
            'reports.sales.index',
            'pos.session.index',
            'public-orders.index',
            'catalog.qr',
            'master.online-users.index',
            'master.categories.index',
            'master.categories.create',
            'master.products.index',
            'master.products.create',
            'master.products.barcode',
            'master.suppliers.index',
            'master.suppliers.create',
            'master.customers.index',
            'master.customers.create',
            'inventory.po.index',
            'inventory.po.create',
            'inventory.invoices.index',
            'inventory.returns.index',
            'inventory.returns.create',
            'inventory.stock.index',
            'finance.wallets.index',
            'finance.cash-ledger.index',
            'finance.cash-ledger.create',
            'finance.cash-flow.index',
            'hr.attendance.index',
            'hr.attendance.qr-kiosk',
            'hr.employees.index',
            'hr.employees.create',
            'hr.payroll.index',
            'fleet.vehicles.index',
            'fleet.vehicles.create',
            'fleet.jobs.index',
            'fleet.jobs.create',
            'fleet.assets.index',
            'fleet.assets.create',
            'project.projects.index',
            'project.projects.create',
            'setting.store.index',
            'setting.checklists.index',
            'setting.access.index',
            'setting.backup.index',
            'profile.password',
        ];

        $this->actingAs($owner);
        foreach ($ownerRoutes as $routeName) {
            $res = $this->get(route($routeName));
            $res->assertStatus(200);
            $this->assertStringNotContainsString('— Sentosa Bangunan', $res->getContent());
        }

        // Open POS session & verify POS desktop/fullscreen views
        CashSession::create([
            'user_id' => $owner->id,
            'start_time' => now(),
            'opening_balance' => 100000,
            'status' => 'open',
        ]);
        $this->get(route('pos.index', ['fullscreen' => 0]))
            ->assertStatus(200)
            ->assertSee('Metode Bayar (Klik Cepat)')
            ->assertSee('posCustomerSearch')
            ->assertSee('handleGlobalScannerKey')
            ->assertSee('fetchServerProducts')
            ->assertSee('focusPaidInput()');
        $this->getJson(route('pos.products.search', ['q' => '', 'limit' => 5]))
            ->assertOk()
            ->assertJsonStructure(['products', 'has_more']);
        $this->get(route('pos.index', ['fullscreen' => 1]))->assertStatus(200);
        $this->get(route('master.products.barcode'))
            ->assertStatus(200)
            ->assertSee('Format Label Stiker')
            ->assertSee('QR Code Kotak');
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Pencarian Cepat Menu')
            ->assertSee('sidebar-group-btn');
        $this->get(route('public-orders.index'))->assertStatus(200)->assertSee('sb-responsive-table');
        $this->get(route('inventory.invoices.index'))->assertStatus(200)->assertSee('sb-responsive-table');
        $this->get(route('fleet.jobs.index'))->assertStatus(200)->assertSee('sb-responsive-table');
        $this->get(route('catalog.index'))
            ->assertStatus(200)
            ->assertSee('Detail Produk')
            ->assertSee('addFromDetail()');

        // 3. Role-specific dashboards & primary menu workspaces
        $this->actingAs($kasir)->get(route('dashboard'))->assertStatus(200);
        $this->get(route('pos.session.index'))->assertStatus(200);
        $this->get(route('finance.cash-ledger.index'))->assertStatus(200);

        $this->actingAs($gudang)->get(route('dashboard'))->assertStatus(200);
        $this->get(route('inventory.stock.index'))->assertStatus(200);
        $this->get(route('master.products.index'))->assertStatus(200);

        $this->actingAs($driver)->get(route('dashboard'))->assertStatus(200);
        $this->get(route('fleet.jobs.index'))->assertStatus(200);
        $this->get(route('fleet.vehicles.index'))->assertStatus(200);

        $this->actingAs($karyawan)->get(route('hr.attendance.index'))->assertStatus(200);
        $this->get(route('daily-reports.index'))->assertStatus(200);

        $this->actingAs($superAdmin)->get(route('dashboard'))->assertStatus(200);

        // 4. Built Vite CSS carries Opsi 4 Concrete Monochrome & Burnt Copper palette tokens
        $cssFiles = glob(public_path('build/assets/app-*.css')) ?: [];
        $this->assertNotEmpty($cssFiles, 'Compiled Vite CSS asset harus tersedia.');
        $cssContent = collect($cssFiles)->map(fn ($path) => file_get_contents($path) ?: '')->implode("\n");
        $this->assertStringContainsString('#c2410c', $cssContent);
        $this->assertStringContainsString('#eaecef', $cssContent);
        $this->assertStringContainsString('#18181b', $cssContent);
    }

    public function test_owner_requested_features_denomination_segments_dashboard_tabs_and_catalog_cta(): void
    {
        $owner = $this->createStaffUser('owner');
        $superAdmin = $this->createStaffUser('super_admin');

        $setting = \App\Models\StoreSetting::current();
        $setting->update(['store_phone' => '081234567890']);

        // 1. Customer segments Tukang & Korporate
        $this->actingAs($owner);
        $this->post(route('master.customers.store'), [
            'name' => 'Pak Jaya Tukang',
            'type' => 'tukang',
            'phone' => '081122334455',
            'is_active' => '1',
        ])->assertRedirect(route('master.customers.index'));

        $this->post(route('master.customers.store'), [
            'name' => 'PT Karya Beton',
            'type' => 'korporate',
            'phone' => '081998877665',
            'is_active' => '1',
        ])->assertRedirect(route('master.customers.index'));

        $this->get(route('master.customers.index', ['type' => 'tukang']))
            ->assertStatus(200)
            ->assertSee('Pak Jaya Tukang')
            ->assertSee('Navigasi Cepat Pelanggan')
            ->assertSee('sb-responsive-table');

        $this->get(route('project.projects.index'))
            ->assertStatus(200)
            ->assertSee('Data Pelanggan')
            ->assertSee('Proyek &amp; Material', false);

        // 2. Dashboard tabs, Donut Arus Kas, Rekap Harian & quick inventory tabs
        $this->get(route('dashboard', ['tab' => 'keuangan']))
            ->assertStatus(200)
            ->assertSee('Margin Kotor')
            ->assertSee('Rekapitulasi Arus Kas')
            ->assertSee('Rekap Harian (7 Hari Terakhir)')
            ->assertSee('Operasional &amp; SDM', false)
            ->assertSee('Persediaan &amp; Reorder', false);

        $this->get(route('master.products.index'))
            ->assertStatus(200)
            ->assertSee('Navigasi Cepat Gudang');

        // SuperAdmin stays excluded from financial tab metrics
        $this->actingAs($superAdmin)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Margin Kotor')
            ->assertDontSee('Rekapitulasi Arus Kas');

        // 3. Cashier denomination calculator on Buka & Tutup Kasir
        $this->actingAs($owner);
        $this->get(route('pos.session.index'))
            ->assertStatus(200)
            ->assertSee('Hitung Pecahan Uang Laci')
            ->assertSee('sb-denom-change');

        CashSession::create([
            'user_id' => $owner->id,
            'start_time' => now(),
            'opening_balance' => 250000,
            'status' => 'open',
        ]);
        $this->get(route('pos.index', ['fullscreen' => 0]))
            ->assertStatus(200)
            ->assertSee('Kalkulator Pecahan Fisik')
            ->assertSee('Pas / Sesuai');

        // 4. Public catalog steps & WhatsApp sales CTA
        $this->get(route('catalog.index'))
            ->assertStatus(200)
            ->assertSee('Cara Pemesanan Online di')
            ->assertSee('Butuh Penawaran Proyek, Tukang, atau Partai Besar?')
            ->assertSee('https://wa.me/6281234567890?text=');
    }

    public function test_six_parity_modules_work_end_to_end_with_financial_and_role_safety(): void
    {
        $owner = $this->createStaffUser('owner');
        $kasir = $this->createStaffUser('kasir');
        $superAdmin = $this->createStaffUser('super_admin');

        $wallet = Wallet::create([
            'name' => 'Laci Parity Test',
            'type' => 'cash',
            'initial_balance' => 1000000,
            'is_active' => true,
        ]);

        // 1. Master Satuan CRUD + usage guard
        $this->actingAs($owner)->get(route('master.units.index'))->assertStatus(200)->assertSee('Sak');
        $this->post(route('master.units.store'), [
            'name' => 'Ikat Parity',
            'symbol' => 'ikt',
            'is_active' => '1',
        ])->assertRedirect();
        $unit = \App\Models\Unit::where('name', 'Ikat Parity')->firstOrFail();
        $this->put(route('master.units.update', $unit->id), [
            'name' => 'Ikat Parity Updated',
            'symbol' => 'iktu',
            'is_active' => '1',
        ])->assertRedirect();
        $this->delete(route('master.units.destroy', $unit->id))->assertRedirect();
        $this->assertDatabaseMissing('units', ['id' => $unit->id]);

        // 2. Permintaan Pelanggan
        $this->post(route('master.customer-requests.store'), [
            'customer_name' => 'Pak Hendro',
            'phone' => '08123450000',
            'item_name' => 'Besi H-Beam 200',
            'qty' => 4,
            'unit' => 'Batang',
            'estimated_budget' => 5000000,
        ])->assertRedirect();
        $req = \App\Models\CustomerRequest::where('item_name', 'Besi H-Beam 200')->firstOrFail();
        $this->post(route('master.customer-requests.status', $req->id), ['status' => 'ordered'])->assertRedirect();
        $this->assertSame('ordered', $req->fresh()->status);

        // 3. JIT / Titip Beli deducts wallet cleanly inside DB transaction
        $this->post(route('inventory.jit.store'), [
            'item_name' => 'Kunci Inggris Khusus',
            'supplier_name' => 'Toko Sebelah',
            'qty' => 2,
            'unit' => 'Pcs',
            'unit_price' => 125000,
            'wallet_id' => $wallet->id,
            'purchase_date' => now()->toDateString(),
            'status' => 'purchased',
        ])->assertRedirect();
        $this->assertEquals(750000.0, (float) $wallet->fresh()->current_balance);

        // 4. Layanan Agen Bank logs admin fee to CashLedger + blocks SuperAdmin
        $this->actingAs($superAdmin)->get(route('finance.agent-transactions.index'))->assertStatus(403);
        $this->actingAs($kasir)->get(route('finance.agent-transactions.index'))->assertStatus(200);
        $this->post(route('finance.agent-transactions.store'), [
            'provider' => 'BRILink',
            'service_type' => 'tarik_tunai',
            'customer_name' => 'Ibu Ani',
            'wallet_id' => $wallet->id,
            'principal_amount' => 500000,
            'admin_fee' => 10000,
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertEquals(760000.0, (float) $wallet->fresh()->current_balance);

        // 5. List Barang Manual POS preset + POS checkout with manual item (no stock deduction) + HTML/ESC-POS receipt
        $this->post(route('pos.manual-products.store'), [
            'name' => 'Jasa Potong Kayu',
            'unit' => 'Jasa',
            'default_price' => 25000,
            'is_active' => '1',
        ])->assertRedirect();
        $this->get(route('pos.manual-products.index'))->assertStatus(200)->assertSee('Jasa Potong Kayu');

        CashSession::create([
            'user_id' => $kasir->id,
            'start_time' => now(),
            'opening_balance' => 100000,
            'status' => 'open',
        ]);
        $posRes = $this->postJson(route('pos.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'is_manual' => true,
                'manual_name' => 'Pasir Lepas Angkong',
                'manual_price' => 35000,
                'unit_label' => 'Angkong',
                'qty' => 2,
            ]],
            'payment_method' => 'cash',
            'wallet_id' => $wallet->id,
            'paid_amount' => 100000,
        ]);
        $posRes->assertStatus(200)->assertJson(['status' => 'success']);
        $sale = \App\Models\Sale::latest('id')->firstOrFail();
        $this->get(route('pos.receipt', $sale->id))->assertStatus(200)->assertSee('Pasir Lepas Angkong');
        $this->get(route('pos.receipt.escpos', $sale->id))->assertStatus(200)->assertSee('Pasir Lepas Angkong');

        // 6. Checklist Rutin Aset updates Asset condition
        $this->actingAs($owner);
        $asset = \App\Models\Asset::create([
            'code' => 'AST-CHK-1',
            'name' => 'Forklift Gudang',
            'category' => 'Alat Berat',
            'purchase_date' => now()->subYear(),
            'purchase_price' => 150000000,
            'useful_life_years' => 10,
            'residual_value' => 10000000,
            'condition' => 'baik',
        ]);
        $this->post(route('fleet.assets.checklists.store'), [
            'asset_id' => $asset->id,
            'check_date' => now()->toDateString(),
            'condition_result' => 'perlu_perbaikan',
            'notes' => 'Perlu servis rem',
        ])->assertRedirect();
        $this->assertSame('perlu_perbaikan', $asset->fresh()->condition);

        // 7. Kasbon & Pinjaman Tukang Proyek deducts & repays wallet accurately
        $project = Project::create([
            'name' => 'Proyek Ruko Test Kasbon',
            'budget' => 10000000,
            'start_date' => now(),
            'status' => 'active',
            'is_active' => true,
        ]);
        $this->post(route('project.projects.loans.store', $project->id), [
            'worker_name' => 'Mandor Budi',
            'loan_date' => now()->toDateString(),
            'amount' => 200000,
            'wallet_id' => $wallet->id,
        ])->assertRedirect();
        $loan = \App\Models\ProjectLoan::where('worker_name', 'Mandor Budi')->firstOrFail();
        $this->assertEquals(630000.0, (float) $wallet->fresh()->current_balance);

        $this->post(route('project.projects.loans.pay', $loan->id), [
            'amount' => 200000,
            'payment_date' => now()->toDateString(),
            'wallet_id' => $wallet->id,
        ])->assertRedirect();
        $this->assertSame('paid', $loan->fresh()->status);
        $this->assertEquals(830000.0, (float) $wallet->fresh()->current_balance);

        // 8. POS default grid shows Top 10 Terlaris max, while searching finds items outside Top 10
        $catTop = Category::create(['name' => 'Cat Top 10 Test', 'is_active' => true]);
        $extraProducts = [];
        for ($i = 1; $i <= 12; $i++) {
            $p = Product::create([
                'category_id' => $catTop->id,
                'name' => sprintf('Z-Item TopTest %02d', $i),
                'barcode' => 'TOP-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'unit' => 'Pcs',
                'purchase_price' => 1000,
                'selling_price' => 2000,
                'stock_minimum' => 1,
                'is_active' => true,
            ]);
            StockLedger::create([
                'product_id' => $p->id,
                'user_id' => $kasir->id,
                'type' => 'in',
                'qty' => 100,
                'stock_before' => 0,
                'stock_after' => 100,
                'reference_type' => 'manual_form',
                'reference_id' => $p->id,
                'description' => 'Initial',
            ]);
            $extraProducts[$i] = $p;
        }
        $topSale = \App\Models\Sale::create([
            'invoice_number' => 'INV-TOP10-TEST',
            'idempotency_key' => (string) Str::uuid(),
            'cash_session_id' => CashSession::where('user_id', $kasir->id)->value('id'),
            'user_id' => $kasir->id,
            'total_amount' => 50000,
            'discount_amount' => 0,
            'status' => 'completed',
        ]);
        \App\Models\SaleItem::create([
            'sale_id' => $topSale->id,
            'product_id' => $extraProducts[12]->id,
            'qty' => 25,
            'unit_label' => 'Pcs',
            'price_snapshot' => 2000,
            'subtotal' => 50000,
        ]);

        $this->actingAs($kasir)->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee('Top 10 Penjualan Terbanyak')
            ->assertSee('Z-Item TopTest 12');

        $defaultSearchRes = $this->getJson(route('pos.products.search', ['q' => '']))->assertOk();
        $this->assertLessThanOrEqual(10, count($defaultSearchRes->json('products')));
        $this->assertFalse($defaultSearchRes->json('has_more'));
        $this->assertSame($extraProducts[12]->id, $defaultSearchRes->json('products.0.id'));

        $this->getJson(route('pos.products.search', ['q' => 'Z-Item TopTest 11']))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Z-Item TopTest 11']);

        // 9. Owner 10-pillar sidebar structure & hub quick tabs
        $this->actingAs($owner)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('1. Dashboard')
            ->assertSee('2. Laporan Harian')
            ->assertSee('3. Verifikasi Harian')
            ->assertSee('4. Management')
            ->assertSee('5. Gaji &amp; Slip', false)
            ->assertSee('6. Barang &amp; Supplier', false)
            ->assertSee('7. POS / Kasir')
            ->assertSee('8. Pelanggan &amp; Project', false)
            ->assertSee('9. Armada &amp; Aset', false)
            ->assertSee('10. Pusat Kendali');

        $this->get(route('hr.employees.index'))
            ->assertStatus(200)
            ->assertSee('Navigasi Cepat Management');
        $this->get(route('fleet.vehicles.index'))
            ->assertStatus(200)
            ->assertSee('Navigasi Cepat Armada');
        $this->get(route('reports.sales.index'))
            ->assertStatus(200)
            ->assertSee('Navigasi Cepat Pusat Kendali');

        // 10. Official handwritten Nota receipt + walk-in Tuan/Toko name + bundled Kalam font
        $notaCheckout = $this->actingAs($kasir)->postJson(route('pos.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'is_manual' => true,
                'manual_name' => 'Semen Gresik 50kg (Nota Test)',
                'manual_price' => 68000,
                'unit_label' => 'Sak',
                'qty' => 3,
            ]],
            'customer_name' => 'Bapak H. Ahmad',
            'payment_method' => 'cash',
            'wallet_id' => $wallet->id,
            'paid_amount' => 250000,
        ])->assertStatus(200);
        $notaSale = \App\Models\Sale::where('customer_name', 'Bapak H. Ahmad')->firstOrFail();
        $this->get(route('pos.receipt', $notaSale->id))
            ->assertStatus(200)
            ->assertSee('sb-nota-sheet')
            ->assertSee('sb-handwriting')
            ->assertSee('Bapak H. Ahmad')
            ->assertSee('Semen Gresik 50kg (Nota Test)')
            ->assertSee('BARANG - BARANG YANG SUDAH');

        $cssFilesAfterNota = glob(public_path('build/assets/app-*.css')) ?: [];
        $cssText = collect($cssFilesAfterNota)->map(fn ($path) => file_get_contents($path) ?: '')->implode("\n");
        $this->assertStringContainsString('Kalam', $cssText);

        // 11. Two high-contrast themes (Mode Terang & Mode Gelap) across app, POS kiosk, catalog & login
        $this->assertTrue(str_contains($cssText, 'data-theme=dark') || str_contains($cssText, 'data-theme="dark"'));
        $this->assertTrue(str_contains($cssText, '#09090b') && str_contains($cssText, '#eaecef'));

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('data-sb-theme-btn="light"', false)
            ->assertSee('data-sb-theme-btn="dark"', false)
            ->assertSee('sbApplyTheme', false);

        $this->actingAs($kasir)->get(route('pos.index', ['fullscreen' => 1]))
            ->assertStatus(200)
            ->assertSee('data-sb-theme-btn="light"', false)
            ->assertSee('data-sb-theme-btn="dark"', false);

        auth()->logout();
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('data-sb-theme-btn="light"', false)
            ->assertSee('data-sb-theme-btn="dark"', false);

        $this->get(route('catalog.index'))
            ->assertStatus(200)
            ->assertSee('data-sb-theme-btn="light"', false)
            ->assertSee('data-sb-theme-btn="dark"', false)
            ->assertSee('TOKO RESMI')
            ->assertSee('Jelajahi Katalog')
            ->assertSee('Kategori Material Bangunan')
            ->assertSee('Stok Tersedia');

        // 12. Owner prototype parity: K1/K2/Modal(-1)/Persepuluhan 10%, Retase, Carry-Over, Barcode Margin Code,
        //     POS Project Sub-Activity Sync + Delivery Status, Auto Reorder -> PO, Agent Customer Proof, & Period Lock
        \App\Models\ChecklistTemplate::create([
            'section' => 'piket',
            'title' => 'Lap Etalase Keramik',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $yesterdayReport = \App\Models\DailyReport::create([
            'user_id' => $kasir->id,
            'date' => now()->subDay()->toDateString(),
            'verification_code' => 'PREV1234',
            'report_data' => [
                'submitted_role' => 'kasir',
                'checked_items' => [],
            ],
        ]);

        $this->actingAs($owner)->get(route('daily-reports.create'))
            ->assertStatus(200)
            ->assertSee('Retase Pasir / Batu');

        $this->actingAs($kasir)->get(route('daily-reports.create'))
            ->assertStatus(200)
            ->assertSee('Tugas Terbawa')
            ->assertSee('Lap Etalase Keramik')
            ->assertSee('K1 (Rp)');

        $this->post(route('daily-reports.store'), [
            'date' => date('Y-m-d'),
            'uang_kecil' => 300000,
            'uang_besar' => 2500000,
            'transfer' => 750000,
            'k1_amount' => 120000,
            'k2_amount' => 80000,
            'modal_minus_one' => 450000,
            'operasional_amount' => 95000,
            'tarik_tunai_agen' => 500000,
            'carry_over_petty_cash' => '1',
            'retase_pasir_batu' => 4,
            'piket' => 'Etalase bersih',
            'ceklis_sore' => 'Lampu & kunci beres',
        ])->assertRedirect(route('daily-reports.index'));

        $todayReport = \App\Models\DailyReport::whereDate('date', date('Y-m-d'))->latest('id')->firstOrFail();
        $this->assertEquals(120000.0, (float) ($todayReport->report_data['laporan_kasir']['k1_amount'] ?? 0));
        $this->assertEquals(4.0, (float) ($todayReport->report_data['retase_pasir_batu'] ?? 0));

        // 6-digit daily edit authorization enforcement
        $this->put(route('daily-reports.update', $todayReport->id), [
            'k1_amount' => 150000,
            'edit_auth_code' => '000000',
        ])->assertSessionHas('error');

        $validAuthCode = \App\Models\DailyReport::dailyEditAuthCode(date('Y-m-d'));
        $this->put(route('daily-reports.update', $todayReport->id), [
            'k1_amount' => 150000,
            'edit_auth_code' => $validAuthCode,
        ])->assertSessionHas('success');
        $todayReport->refresh();
        $this->assertEquals(150000.0, (float) ($todayReport->report_data['laporan_kasir']['k1_amount'] ?? 0));

        // Dashboard displays K1/K2/Persepuluhan & Auto-Reorder recommendations
        $parityCat = \App\Models\Category::firstOrCreate(['name' => 'Cat & Finishing'], ['description' => 'Kategori paritas', 'is_active' => true]);
        $lowProd = Product::create([
            'category_id' => $parityCat->id,
            'name' => 'Cat Dasar Low Stock Reorder',
            'unit' => 'Kaleng',
            'purchase_price' => 40000,
            'selling_price' => 55000,
            'margin_code' => 'IJ/ND',
            'stock_minimum' => 20,
            'is_active' => true,
        ]);
        \App\Models\StockLedger::create([
            'product_id' => $lowProd->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'qty' => 25,
            'stock_before' => 0,
            'stock_after' => 25,
            'description' => 'Stok awal uji reorder',
        ]);

        // Project + POS automatic sync with sub-activity & delivery status (also drives 30d reorder velocity)
        $parityProject = \App\Models\Project::create([
            'name' => 'PROYEK PARITAS OWNER',
            'budget' => 50000000,
            'start_date' => date('Y-m-d'),
            'status' => 'active',
            'is_active' => true,
        ]);

        $projectSaleRes = $this->actingAs($kasir)->postJson(route('pos.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'product_id' => $lowProd->id,
                'qty' => 22,
                'unit_type' => 'primary',
            ]],
            'project_id' => $parityProject->id,
            'project_sub_activity' => 'PONDASI',
            'delivery_status' => 'titip_semua',
            'payment_method' => 'cash',
            'wallet_id' => $wallet->id,
            'paid_amount' => 1250000,
        ])->assertStatus(200);

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Persepuluhan (10%)')
            ->assertSee('Rekomendasi Pembelian Otomatis')
            ->assertSee('Cat Dasar Low Stock Reorder');

        $this->get(route('master.products.barcode'))
            ->assertStatus(200)
            ->assertSee('data-margin-code="IJ/ND"', false)
            ->assertSee('Tampilkan Kode Modal/Supplier');

        $projectSale = \App\Models\Sale::where('project_id', $parityProject->id)->latest('id')->firstOrFail();
        $this->assertSame('titip_semua', $projectSale->delivery_status);
        $this->assertDatabaseHas('project_materials', [
            'project_id' => $parityProject->id,
            'product_id' => $lowProd->id,
            'sub_activity' => 'PONDASI',
            'qty' => 22,
        ]);

        $this->get(route('pos.receipt', $projectSale->id))
            ->assertStatus(200)
            ->assertSee('Serah: Titip Semua')
            ->assertSee('PROYEK PARITAS OWNER');

        $this->actingAs($owner)->get(route('project.projects.show', $parityProject->id))
            ->assertStatus(200)
            ->assertSee('Ringkasan Realisasi Per Sub-Kegiatan')
            ->assertSee('PONDASI');

        // Agent transaction proof without internal fee
        $this->actingAs($kasir)->get(route('finance.agent-transactions.index'))
            ->assertStatus(200)
            ->assertSee('Bukti Transaksi Nasabah')
            ->assertSee('Margin internal tidak ditampilkan');

        // Period Lock blocks POS checkout & daily report while locked, then unlocks cleanly
        $this->actingAs($owner)->post(route('setting.period-locks.store'), [
            'lock_type' => 'daily',
            'lock_date' => date('Y-m-d'),
            'reason' => 'Audit Harian Selesai',
        ])->assertSessionHas('success');

        $this->actingAs($kasir)->postJson(route('pos.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'is_manual' => true,
                'manual_name' => 'Pasir 1 Ret',
                'manual_price' => 350000,
                'unit_label' => 'Ret',
                'qty' => 1,
            ]],
            'payment_method' => 'cash',
            'wallet_id' => $wallet->id,
            'paid_amount' => 350000,
        ])->assertStatus(422)
          ->assertJsonFragment(['status' => 'error']);

        $createdLock = \App\Models\PeriodLock::whereDate('lock_date', date('Y-m-d'))->latest('id')->firstOrFail();
        $this->actingAs($owner)->post(route('setting.period-locks.toggle', $createdLock->id))
            ->assertSessionHas('success');
        $this->assertFalse($createdLock->fresh()->is_locked);
    }

    public function test_owner_xlsm_workbook_export_preserves_vba_and_populates_live_data(): void
    {
        $owner = $this->createStaffUser('owner');
        $kasir = $this->createStaffUser('kasir');
        $year = (int) now('Asia/Pontianak')->year;

        \App\Models\DailyReport::create([
            'user_id' => $kasir->id,
            'date' => "{$year}-03-14",
            'verification_code' => 'XLSMTEST',
            'status' => 'verified',
            'report_data' => [
                'submitted_role' => 'kasir',
                'piket' => 'Sapu rak cat',
                'ceklis_sore' => 'Kunci pintu gudang',
                'laporan_kasir' => [
                    'uang_kecil' => 250000,
                    'uang_besar' => 4500000,
                    'transfer' => 1250000,
                    'total_kasir' => 6000000,
                    'modal_minus_one' => 800000,
                    'operasional_amount' => 125000,
                    'tarik_tunai_agen' => 300000,
                ],
            ],
            'verified_by' => $owner->id,
            'verified_at' => now(),
        ]);

        CashLedger::create([
            'user_id' => $owner->id,
            'type' => 'out',
            'category' => 'operasional',
            'amount' => 125000,
            'description' => 'Biaya Listrik XLSM Test',
            'date' => "{$year}-03-14",
        ]);

        \App\Models\Attendance::create([
            'user_id' => $kasir->id,
            'status' => 'hadir',
            'date' => "{$year}-03-14",
            'clock_in' => '07:15:00',
            'clock_out' => '17:30:00',
            'check_in_method' => 'manual',
            'hok' => 1.0,
            'overtime_hours' => 0,
            'overtime_pay' => 0,
        ]);

        // Kasir tetap ditolak
        $this->actingAs($kasir)->get(route('daily-reports.export'))->assertStatus(403);

        // Owner mengunduh Excel template .xlsm dari Laporan Harian dan Backup Center
        foreach ([route('daily-reports.export', ['year' => $year]), route('setting.backup.export-reports', ['year' => $year])] as $url) {
            $res = $this->actingAs($owner)->get($url);
            $res->assertStatus(200);
            $disp = (string) $res->headers->get('content-disposition');
            $this->assertStringContainsString("laporan_harian_{$year}_vba.xlsm", strtolower($disp));

            $file = $res->getFile();
            $pkg = \App\Services\Spreadsheet\PureZipPackage::fromFile($file->getPathname(), true);

            $this->assertTrue($pkg->has('xl/vbaProject.bin'), 'Macro VBA xl/vbaProject.bin harus tetap terbawa');
            $this->assertGreaterThan(100000, strlen($pkg->get('xl/vbaProject.bin') ?? ''));
            $this->assertFalse($pkg->has('xl/calcChain.xml'));

            $wbXml = $pkg->get('xl/workbook.xml') ?? '';
            $this->assertStringContainsString('fullCalcOnLoad="1"', $wbXml);
            foreach (['DASHBOARD', 'MANAGEMENT', '1', '3', '12', '13'] as $sheetName) {
                $this->assertStringContainsString('name="' . $sheetName . '"', $wbXml);
            }

            $sharedXml = $pkg->get('xl/sharedStrings.xml') ?? '';
            $this->assertStringContainsString('Biaya Listrik XLSM Test', $sharedXml);
            $this->assertStringContainsString('PIKET: Sapu rak cat', $sharedXml);

            // Sheet '3' (Maret -> sheet6.xml): row 118 = hari ke-14 (104 + 14) berisi data laporan kasir & tanggal serial
            $marchXml = $pkg->get('xl/worksheets/sheet6.xml') ?? '';
            $this->assertStringContainsString('E118', $marchXml);
            $this->assertStringContainsString('<v>250000</v>', $marchXml);
            $this->assertStringContainsString('<v>4500000</v>', $marchXml);
            $this->assertStringContainsString('<v>1250000</v>', $marchXml);
            @unlink($file->getPathname());
        }
    }

    public function test_super_admin_and_owner_granular_menu_access_with_strict_boundaries(): void
    {
        $owner = $this->createStaffUser('owner');
        $kepalaToko = $this->createStaffUser('admin');
        $superAdmin = $this->createStaffUser('super_admin');
        $kasir = $this->createStaffUser('kasir');
        $karyawan = $this->createStaffUser('karyawan');

        // 1. Super Admin bisa membuka Akses & Sandi dan hanya melihat menu operasional + staf operasional
        $this->actingAs($superAdmin)
            ->get(route('setting.access.index'))
            ->assertStatus(200)
            ->assertSee($kasir->name)
            ->assertSee($karyawan->name)
            ->assertDontSee($owner->email)
            ->assertDontSee($kepalaToko->email)
            ->assertDontSee('Menu Sensitif Keuangan');

        // 2. Super Admin DILARANG membuat akun Owner/Kepala Toko/Super Admin atau menyentuh akun Owner
        $this->post(route('setting.access.store'), [
            'name' => 'Ilegal Owner',
            'email' => 'ilegal_owner_' . Str::random(5) . '@sentosa.test',
            'role' => 'owner',
            'password' => 'secret123',
        ])->assertStatus(403);

        $this->put(route('setting.access.update', $owner->id), [
            'role' => 'kasir',
        ])->assertStatus(403);

        $this->put(route('setting.access.menus', $owner->id), [
            'menus' => ['attendance'],
        ])->assertStatus(403);

        $this->post(route('setting.access.toggle', $kepalaToko->id))
            ->assertStatus(403);

        // 3. Super Admin DILARANG memberikan menu sensitif (payroll, dompet, akses) ke staf manapun
        $this->put(route('setting.access.menus', $kasir->id), [
            'menus' => ['pos', 'payroll'],
        ])->assertStatus(403);

        $this->put(route('setting.access.menus', $kasir->id), [
            'menus' => ['pos', 'finance_wallets'],
        ])->assertStatus(403);

        // 4. Super Admin mencabut akses POS & Inventory dari Kasir, hanya mengizinkan Laporan Harian & Absensi
        $this->put(route('setting.access.menus', $kasir->id), [
            'menus' => ['daily_reports', 'attendance'],
        ])->assertRedirect(route('setting.access.index'))
          ->assertSessionHas('success');

        $this->assertSame(['daily_reports', 'attendance'], $kasir->fresh()->allowed_menus);

        // Kasir tetap bisa buka Laporan Harian & Absensi, tapi sidebar dan rute POS/Stok terblokir 403
        $this->actingAs($kasir->fresh())
            ->get(route('daily-reports.index'))
            ->assertStatus(200)
            ->assertDontSee('Kasir (POS)')
            ->assertDontSee('Buka POS');
        $this->get(route('hr.attendance.index'))->assertStatus(200);
        $this->get(route('pos.session.index'))->assertStatus(403);
        $this->get(route('inventory.po.index'))->assertStatus(403);

        // 5. Super Admin memberi akses ekstra menu Produk ke Karyawan
        $this->actingAs($superAdmin)
            ->put(route('setting.access.menus', $karyawan->id), [
                'menus' => ['daily_reports', 'attendance', 'products'],
            ])->assertRedirect(route('setting.access.index'));

        $this->actingAs($karyawan->fresh())
            ->get(route('master.products.index'))
            ->assertStatus(200)
            ->assertSee('Master Barang (Produk)');
        $this->get(route('hr.payroll.index'))->assertStatus(403);
        $this->get(route('setting.access.index'))->assertStatus(403);

        // 6. Reset ke Default Role mengembalikan izin standar Kasir
        $this->actingAs($superAdmin)
            ->put(route('setting.access.menus', $kasir->id), [
                'reset_default' => '1',
            ])->assertRedirect(route('setting.access.index'));

        $this->assertNull($kasir->fresh()->allowed_menus);
        $this->actingAs($kasir->fresh())->get(route('pos.session.index'))->assertStatus(200);

        // 7. Owner tetap memiliki kendali penuh atas menu sensitif termasuk menugaskan Dompet/Kas secara eksplisit
        $this->actingAs($owner)
            ->get(route('setting.access.index'))
            ->assertStatus(200)
            ->assertSee('Menu Sensitif Keuangan');
    }

    public function test_catalog_pagination_jump_shopee_mobile_grid_and_aligned_row_actions(): void
    {
        $owner = $this->createStaffUser('owner');
        $cat = Category::create(['name' => 'Kat Jump Test', 'is_active' => true]);

        // Buat 15 produk aktif (> 12 item per halaman) supaya pagination & input loncat halaman muncul
        for ($i = 1; $i <= 15; $i++) {
            Product::create([
                'category_id' => $cat->id,
                'name' => sprintf('Material Uji Hal %02d', $i),
                'unit' => 'PCS',
                'purchase_price' => 10000,
                'selling_price' => 15000 + $i,
                'stock_minimum' => 2,
                'is_active' => true,
            ]);
        }

        // Halaman 1 katalog: 2 kolom mobile Shopee-style + form Ke Hal. preserving filter category
        $this->get(route('catalog.index', ['category' => $cat->id, 'sort' => 'name_asc']))
            ->assertStatus(200)
            ->assertSee('row-cols-2 row-cols-md-3 row-cols-lg-4')
            ->assertSee('sb-catalog-title')
            ->assertSee('sb-page-jump-form')
            ->assertSee('Ke Hal.')
            ->assertSee('name="category" value="' . $cat->id . '"', false)
            ->assertSee('name="sort" value="name_asc"', false);

        // Loncat langsung ke halaman 2 sambil menjaga filter category
        $this->get(route('catalog.index', ['category' => $cat->id, 'sort' => 'name_asc', 'page' => 2]))
            ->assertStatus(200)
            ->assertSee('Material Uji Hal 13')
            ->assertSee('value="2"', false);

        // Halaman Akses & Sandi menggunakan sb-row-actions rapi horizontal di desktop
        $this->actingAs($owner)
            ->get(route('setting.access.index'))
            ->assertStatus(200)
            ->assertSee('sb-row-actions');
    }

    public function test_unsaved_form_guard_modal_and_draft_scripts_render_on_critical_forms(): void
    {
        $owner = $this->createStaffUser('owner');

        // Laporan Harian (Create) menyertakan modal konfirmasi form belum selesai & script draft
        $this->actingAs($owner)
            ->get(route('daily-reports.create'))
            ->assertStatus(200)
            ->assertSee('id="sbUnsavedModal"', false)
            ->assertSee('FORM BELUM SELESAI')
            ->assertSee('Apakah ingin meninggalkan menu sebelum penyelesaian?')
            ->assertSee('Tinggalkan form')
            ->assertSee('Simpan form')
            ->assertSee('sbNavigateWithDraftCheck', false)
            ->assertSee('sbRegisterFormGuard', false)
            ->assertSee('sb_draft_daily_report_' . $owner->id, false);

        // Buka sesi kasir agar dapat masuk ke halaman POS
        $this->actingAs($owner)
            ->post(route('pos.session.open'), ['opening_balance' => 100000])
            ->assertRedirect(route('pos.index'));

        // Kasir POS normal & fullscreen menyertakan modal dan persistence draft POS
        $this->actingAs($owner)
            ->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee('id="sbUnsavedModal"', false)
            ->assertSee('Apakah ingin meninggalkan menu sebelum penyelesaian?')
            ->assertSee('sbRegisterFormGuard', false)
            ->assertSee('sb_draft_pos_' . $owner->id, false);

        $this->actingAs($owner)
            ->get(route('pos.index', ['fullscreen' => 1]))
            ->assertStatus(200)
            ->assertSee('exitPosToSystem', false)
            ->assertSee('sbPromptUnsavedDraft', false)
            ->assertSee('sb_draft_pos_' . $owner->id, false);
    }

    public function test_public_catalog_header_search_subnav_cart_and_in_stock_filter(): void
    {
        $owner = $this->createStaffUser('owner');
        $cat = Category::create(['name' => 'Beton & Semen Uji', 'is_active' => true]);

        $readyProduct = Product::create([
            'category_id' => $cat->id,
            'name' => 'Semen Ready Stok Uji',
            'unit' => 'SAK',
            'purchase_price' => 50000,
            'selling_price' => 58500,
            'stock_minimum' => 5,
            'is_active' => true,
        ]);
        StockLedger::create([
            'product_id' => $readyProduct->id,
            'user_id' => $owner->id,
            'type' => 'in',
            'qty' => 25,
            'stock_before' => 0,
            'stock_after' => 25,
            'description' => 'Stok awal test',
        ]);

        Product::create([
            'category_id' => $cat->id,
            'name' => 'Besi Kosong Stok Uji',
            'unit' => 'BTG',
            'purchase_price' => 70000,
            'selling_price' => 82000,
            'stock_minimum' => 2,
            'is_active' => true,
        ]);

        // 1. Katalog utama memiliki header search bar, tombol Order/keranjang selalu tampil, sub-navbar kategori, & copy B2B
        $this->get(route('catalog.index'))
            ->assertStatus(200)
            ->assertSee('id="navCategorySelect"', false)
            ->assertSee('id="navSearchInput"', false)
            ->assertSee('data-public-cart-badge', false)
            ->assertSee('sb-open-cart', false)
            ->assertSee('sb-cart-updated', false)
            ->assertSee('Semua Kategori')
            ->assertSee('Beton &amp; Semen Uji', false)
            ->assertSee('#penawaran-proyek', false)
            ->assertSee('Pickup, Engkel &amp; Dump Truck', false)
            ->assertSee('id="filterInStock"', false)
            ->assertSee('Semen Ready Stok Uji')
            ->assertSee('Besi Kosong Stok Uji');

        // 2. Filter in_stock=1 hanya menampilkan produk yang stoknya > 0
        $this->get(route('catalog.index', ['in_stock' => 1]))
            ->assertStatus(200)
            ->assertSee('Semen Ready Stok Uji')
            ->assertDontSee('Besi Kosong Stok Uji');

        // 3. Halaman publik lain (Lacak Pesanan) tetap mewarisi header search & sub-navbar dengan aman
        $this->get(route('catalog.track'))
            ->assertStatus(200)
            ->assertSee('id="navSearchInput"', false)
            ->assertSee('Semua Kategori');
    }

    public function test_new_sidebar_shortcuts_and_tempo_tabs_render_by_role(): void
    {
        $owner = $this->createStaffUser('owner');
        $superAdmin = $this->createStaffUser('super_admin');
        $gudang = $this->createStaffUser('gudang');
        $kasir = $this->createStaffUser('kasir');

        // Owner melihat semua 3 pintasan baru + strip filter status Nota/Tempo
        $this->actingAs($owner)
            ->get(route('inventory.invoices.index', ['status' => 'unpaid']))
            ->assertStatus(200)
            ->assertSee('Cetak Barcode &amp; QR', false)
            ->assertSee('Hutang Dagang (Tempo)')
            ->assertSee('Riwayat Transaksi &amp; Struk', false)
            ->assertSee('Kas Shift (Masuk/Keluar)')
            ->assertSee('Belum Bayar (Tempo)');

        // Super Admin melihat Cetak Barcode, Hutang Dagang, Riwayat Transaksi, tapi TIDAK melihat Kas Shift (finance)
        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Cetak Barcode &amp; QR', false)
            ->assertSee('Hutang Dagang (Tempo)')
            ->assertSee('Riwayat Transaksi &amp; Struk', false)
            ->assertDontSee('Kas Shift (Masuk/Keluar)');

        // Gudang & Kasir melihat Cetak Barcode & Hutang Dagang (Tempo) di sidebar khusus masing-masing
        $this->actingAs($gudang)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Cetak Barcode &amp; QR', false)
            ->assertSee('Hutang Dagang (Tempo)');

        $this->actingAs($kasir)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Cetak Barcode &amp; QR', false)
            ->assertSee('Hutang Dagang (Tempo)');
    }

    public function test_owner_prototype_features_on_pos_dashboard_projects_and_payroll(): void
    {
        $owner = $this->createStaffUser('owner');

        // 1. Dashboard: Quote banner, Formula Laba 2 tingkat & Deteksi Anomali
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Ketelitian mencatat stok, kas, dan nota setiap hari adalah pondasi bisnis yang sehat.')
            ->assertSee('Kalkulasi Finansial &amp; Rincian Laba Internal', false)
            ->assertSee('1. TOTAL OMZET PENJUALAN')
            ->assertSee('2. TOTAL MARGIN JUAL (KOTOR)')
            ->assertSee('3. MARGIN BERSIH SORE')
            ->assertSee('Persepuluhan (10%)')
            ->assertSee('Deteksi Anomali &amp; Kesehatan Operasional', false);

        // 2. POS Kasir: Tab Laporan & Kas Kasir, Simpan Bill (Hold Bill) & Tujuan Nota
        $this->actingAs($owner)
            ->post(route('pos.session.open'), ['opening_balance' => 150000])
            ->assertRedirect(route('pos.index'));

        $this->actingAs($owner)
            ->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee('Transaksi Kasir')
            ->assertSee('Laporan &amp; Kas Kasir', false)
            ->assertSee('Bill Tersimpan')
            ->assertSee('Simpan Bill')
            ->assertSee('Tujuan Nota')
            ->assertSee('holdCurrentBill', false)
            ->assertSee('ARUS UANG SESI AKTIF')
            ->assertSee('Mutasi Kasir Sesi Ini')
            ->assertSee('Struk Penjualan Sesi Ini');

        // 3. Proyek Kontraktor: 4 KPI Ringkasan Proyek
        $this->actingAs($owner)
            ->get(route('project.projects.index'))
            ->assertStatus(200)
            ->assertSee('Proyek Aktif')
            ->assertSee('Total Pagu Anggaran')
            ->assertSee('Realisasi Material')
            ->assertSee('Sisa Pagu Berjalan');

        // 4. Payroll & Bonus: Ringkasan 4 kartu gaji & tombol Export Excel
        $this->actingAs($owner)
            ->get(route('hr.payroll.index'))
            ->assertStatus(200)
            ->assertSee('Total Gaji Pokok')
            ->assertSee('Total Bonus &amp; Lembur', false)
            ->assertSee('Total Potongan (Alpha &amp; Bon)', false)
            ->assertSee('Total Gaji Bersih')
            ->assertSee('Export Excel (.xlsx)');
    }

    public function test_catalog_whatsapp_buttons_and_system_settings_toggle(): void
    {
        $owner = $this->createStaffUser('owner');
        $cat = Category::create(['name' => 'Pipa & Fitting WA', 'is_active' => true]);
        Product::create([
            'category_id' => $cat->id,
            'name' => 'Pipa PVC 3 Inch Rucika',
            'unit' => 'BTG',
            'purchase_price' => 45000,
            'selling_price' => 62000,
            'stock_minimum' => 2,
            'is_active' => true,
        ]);

        // 1. Halaman Profil Toko memuat pengaturan WhatsApp Katalog Publik
        $this->actingAs($owner)
            ->get(route('setting.store.index'))
            ->assertStatus(200)
            ->assertSee('WhatsApp Katalog Publik')
            ->assertSee('name="catalog_wa_enabled"', false)
            ->assertSee('name="catalog_wa_number"', false)
            ->assertSee('name="catalog_wa_greeting"', false);

        // 2. Owner menyimpan nomor WA khusus katalog & pesan pembuka
        $this->actingAs($owner)
            ->put(route('setting.store.update'), [
                'store_name' => 'Sentosa Bangunan',
                'store_address' => \App\Models\StoreSetting::DEFAULT_ADDRESS,
                'store_phone' => '081200001111',
                'catalog_wa_form_present' => '1',
                'catalog_wa_enabled' => '1',
                'catalog_wa_number' => '0852-9999-8888',
                'catalog_wa_greeting' => 'Halo Admin WA Sentosa, mau order:',
                'show_customer_accounts' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $setting = \App\Models\StoreSetting::current()->fresh();
        $this->assertTrue($setting->catalog_wa_enabled);
        $this->assertSame('6285299998888', $setting->resolvedWhatsappRawNumber());

        // 3. Katalog publik menampilkan tombol WA toko, kartu produk, modal detail & keranjang WA
        $this->get(route('catalog.index'))
            ->assertStatus(200)
            ->assertSee('https://wa.me/6285299998888', false)
            ->assertSee('Tanya Admin / Pesan WA')
            ->assertSee('Tanya Admin / WA')
            ->assertSee('Pesan Langsung via WhatsApp')
            ->assertSee('whatsappCartUrl', false)
            ->assertSee('whatsappProductUrl', false)
            ->assertSee('Halo%20Admin%20WA%20Sentosa', false);

        // 4. Saat Owner mematikan tombol WA katalog, tautan WA tidak tampil di katalog
        $this->actingAs($owner)
            ->put(route('setting.store.update'), [
                'store_name' => 'Sentosa Bangunan',
                'store_address' => \App\Models\StoreSetting::DEFAULT_ADDRESS,
                'store_phone' => '081200001111',
                'catalog_wa_form_present' => '1',
                'show_customer_accounts' => '1',
            ])
            ->assertRedirect();

        $this->get(route('catalog.index'))
            ->assertStatus(200)
            ->assertDontSee('href="https://wa.me/', false)
            ->assertDontSee('Tanya Admin / Pesan WA')
            ->assertDontSee('Pesan Langsung via WhatsApp');
    }
}
