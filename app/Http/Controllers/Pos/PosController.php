<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Models\CashLedger;
use App\Models\CashSession;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerDebtLedger;
use App\Models\DepositLedger;
use App\Models\EmployeeDebt;
use App\Models\Payment;
use App\Models\PeriodLock;
use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectMaterial;
use App\Models\Sale;
use App\Models\StockLedger;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\Wallet;
use App\Services\EscPosReceiptBuilder;
use App\Support\DocumentNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PosController extends Controller
{
    public function index(Request $request)
    {
        $session = CashSession::where('user_id', auth()->id())->where('status', 'open')->first();
        if (!$session) {
            return redirect()->route('pos.session.index')->with('error', 'Silakan buka sesi kasir terlebih dahulu.');
        }

        if ($request->has('fullscreen')) {
            session(['pos_fullscreen' => $request->boolean('fullscreen')]);
        }
        $isFullscreen = (bool) session('pos_fullscreen', false);

        $soldSub = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')
            ->whereColumn('sale_items.product_id', 'products.id')
            ->selectRaw('COALESCE(SUM(sale_items.qty), 0)');

        $products = $this->basePosProductQuery()
            ->addSelect(['total_sold' => $soldSub])
            ->orderByDesc('total_sold')
            ->orderBy('name')
            ->limit(10)
            ->get();
        $totalProductsCount = Product::where('is_active', true)->count();
        $categories = Category::select(['id', 'name'])->where('is_active', true)->orderBy('name')->get();
        $wallets = Wallet::select(['id', 'name', 'type', 'account_number', 'account_holder'])->where('is_active', true)->get();

        $idempotencyKey = (string) Str::uuid();

        $cashSales = Payment::whereHas('sale', function ($q) use ($session) {
            $q->where('cash_session_id', $session->id)->where('status', 'completed');
        })->where('method', 'cash')->sum('amount');

        $cashWalletIds = Wallet::where('type', 'cash')->pluck('id');
        $shiftPettyCashNet = (float) CashLedger::whereIn('wallet_id', $cashWalletIds)
            ->whereNull('reference_type')
            ->where('created_at', '>=', $session->start_time)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE -amount END), 0) as net")
            ->value('net');

        $expectedCash = $session->opening_balance + $cashSales + $shiftPettyCashNet;
        $employees = User::where('role', 'karyawan')->where('employee_discount', '>', 0)->get();
        $customers = Customer::select(['id', 'name', 'phone', 'points', 'deposit_balance', 'debt_balance'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $recentSales = Sale::with(['customer', 'payments'])
            ->where('cash_session_id', $session->id)
            ->latest('id')
            ->take(20)
            ->get();

        $shiftLedgers = CashLedger::with('wallet:id,name')
            ->where('created_at', '>=', $session->start_time)
            ->latest('id')
            ->take(25)
            ->get();
        $shiftMutasiCount = CashLedger::where('created_at', '>=', $session->start_time)->count();

        $storeSetting = StoreSetting::current();
        $manualPresets = \App\Models\ManualProduct::where('is_active', true)->orderBy('name')->get();
        $projects = Project::where('is_active', true)->where('status', 'active')->orderBy('name')->get(['id', 'name', 'customer_id']);

        return view('pos.index', compact(
            'products', 'totalProductsCount', 'categories', 'wallets', 'session', 'isFullscreen', 'storeSetting',
            'idempotencyKey', 'cashSales', 'shiftPettyCashNet', 'expectedCash', 'employees', 'customers',
            'recentSales', 'shiftLedgers', 'shiftMutasiCount', 'manualPresets', 'projects'
        ));
    }

    public function searchProducts(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $categoryId = $request->input('category_id');
        $isDefaultTopTen = ($q === '' && ($categoryId === null || $categoryId === ''));
        $offset = $isDefaultTopTen ? 0 : max(0, (int) $request->input('offset', 0));
        $limit = min($isDefaultTopTen ? 10 : 60, max(1, (int) $request->input('limit', $isDefaultTopTen ? 10 : 40)));

        $soldSub = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')
            ->whereColumn('sale_items.product_id', 'products.id')
            ->selectRaw('COALESCE(SUM(sale_items.qty), 0)');

        $query = $this->basePosProductQuery()->addSelect(['total_sold' => $soldSub]);

        if ($categoryId !== null && $categoryId !== '') {
            $query->where('category_id', (int) $categoryId);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('barcode', 'like', "%{$q}%");
            });
            $query->orderByRaw('CASE WHEN LOWER(barcode) = ? THEN 0 ELSE 1 END', [mb_strtolower($q)]);
        }

        $query->orderByDesc('total_sold')->orderBy('name');

        if ($isDefaultTopTen) {
            $products = $query->limit($limit)->get();
            return response()->json([
                'products' => $products,
                'has_more' => false,
            ]);
        }

        $rows = $query->skip($offset)
            ->take($limit + 1)
            ->get();

        $hasMore = $rows->count() > $limit;
        $products = $rows->take($limit)->values();

        return response()->json([
            'products' => $products,
            'has_more' => $hasMore,
        ]);
    }

    private function basePosProductQuery()
    {
        return Product::select([
            'id', 'category_id', 'barcode', 'name', 'unit', 'image',
            'selling_price', 'secondary_unit', 'secondary_ratio', 'secondary_price', 'stock_minimum',
        ])
            ->with('category:id,name')
            ->withStock()
            ->where('is_active', true);
    }

    public function store(Request $request)
    {
        $request->validate([
            'idempotency_key' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.is_manual' => 'nullable|boolean',
            'items.*.manual_name' => 'nullable|string|max:255',
            'items.*.manual_price' => 'nullable|numeric|min:0',
            'items.*.unit_label' => 'nullable|string|max:50',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_type' => 'nullable|in:primary,secondary',
            'payment_method' => 'required|in:cash,transfer,qris,employee_debt,deposit,customer_debt',
            'paid_amount' => 'required|numeric|min:0',
            'manual_discount' => 'nullable|numeric|min:0',
            'discount_note' => 'nullable|string|max:120',
            'employee_id' => 'required_if:payment_method,employee_debt|nullable|exists:users,id',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string|max:120',
            'project_id' => 'nullable|exists:projects,id',
            'project_sub_activity' => 'nullable|string|max:120',
            'delivery_status' => 'nullable|in:bawa_semua,bawa_sebagian,titip_semua,antar_semua',
            'wallet_id' => 'nullable|exists:wallets,id',
        ], [
            'employee_id.required_if' => 'Pilih karyawan terlebih dahulu untuk metode Potong Gaji.',
        ]);

        if ($activeLock = PeriodLock::activeLockForDate(date('Y-m-d'))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Periode hari ini sedang dikunci Tutup Buku (' . ($activeLock->reason ?: 'Dikunci Owner') . ').',
            ], 422);
        }

        if (Sale::where('idempotency_key', $request->idempotency_key)->exists()) {
            return response()->json(['status' => 'error', 'message' => 'Transaksi ini sudah diproses.'], 422);
        }

        $session = CashSession::where('user_id', auth()->id())->where('status', 'open')->first();
        if (!$session) {
            return response()->json(['status' => 'error', 'message' => 'Sesi kasir tidak ditemukan/tertutup.'], 422);
        }

        try {
            $sale = DB::transaction(function () use ($request, $session) {
                $totalBeforeDiscount = 0;
                $invoiceNumber = DocumentNumber::nextDailyCode(Sale::class, 'invoice_number', 'INV');

                $walkInName = !$request->customer_id && $request->filled('customer_name')
                    ? trim((string) $request->customer_name)
                    : null;
                $projectSubActivity = $request->filled('project_sub_activity')
                    ? trim((string) $request->project_sub_activity)
                    : null;
                $deliveryStatus = $request->input('delivery_status', 'bawa_semua') ?: 'bawa_semua';

                $sale = Sale::create([
                    'invoice_number' => $invoiceNumber,
                    'idempotency_key' => $request->idempotency_key,
                    'cash_session_id' => $session->id,
                    'user_id' => auth()->id(),
                    'customer_id' => $request->customer_id,
                    'customer_name' => $walkInName !== '' ? $walkInName : null,
                    'project_id' => $request->project_id ?: null,
                    'project_sub_activity' => $request->project_id ? ($projectSubActivity !== '' ? $projectSubActivity : 'UMUM') : null,
                    'delivery_status' => $deliveryStatus,
                    'total_amount' => 0,
                    'discount_amount' => 0,
                    'status' => 'completed',
                ]);

                $lockedProducts = [];
                $runningStock = [];

                foreach ($request->items as $item) {
                    $isManual = !empty($item['is_manual']) || empty($item['product_id']);
                    if ($isManual) {
                        $manualName = trim((string) ($item['manual_name'] ?? ''));
                        if ($manualName === '') {
                            throw new \RuntimeException('Nama barang manual wajib diisi.');
                        }
                        $unitPrice = max(0, (float) ($item['manual_price'] ?? 0));
                        $unitLabel = trim((string) ($item['unit_label'] ?? 'Pcs')) ?: 'Pcs';
                        $qty = (int) $item['qty'];
                        $subtotal = $qty * $unitPrice;
                        $totalBeforeDiscount += $subtotal;

                        $sale->items()->create([
                            'product_id' => null,
                            'manual_name' => $manualName,
                            'qty' => $qty,
                            'unit_label' => $unitLabel,
                            'price_snapshot' => $unitPrice,
                            'subtotal' => $subtotal,
                        ]);
                        continue;
                    }

                    $productId = (int) $item['product_id'];
                    if (!isset($lockedProducts[$productId])) {
                        $locked = Product::lockForUpdate()->find($productId);
                        if (!$locked) {
                            throw new \RuntimeException('Produk tidak ditemukan.');
                        }
                        $lockedProducts[$productId] = $locked;
                        $runningStock[$productId] = $locked->current_stock;
                    }
                    $product = $lockedProducts[$productId];

                    $useSecondary = ($item['unit_type'] ?? 'primary') === 'secondary'
                        && filled($product->secondary_unit)
                        && (float) $product->secondary_price > 0;

                    $unitPrice = $useSecondary ? (float) $product->secondary_price : (float) $product->selling_price;
                    $unitLabel = $useSecondary ? $product->secondary_unit : $product->unit;

                    $stockDeductQty = (int) $item['qty'];
                    if ($useSecondary && (float) $product->secondary_ratio > 1) {
                        $stockDeductQty = max(1, (int) ceil($item['qty'] / (float) $product->secondary_ratio));
                    }

                    $stockBefore = $runningStock[$productId];
                    if ($stockBefore < $stockDeductQty) {
                        throw new \RuntimeException("Stok {$product->name} tidak mencukupi (tersisa {$stockBefore} {$product->unit}).");
                    }
                    $stockAfter = $stockBefore - $stockDeductQty;
                    $runningStock[$productId] = $stockAfter;

                    $subtotal = $item['qty'] * $unitPrice;
                    $totalBeforeDiscount += $subtotal;

                    $sale->items()->create([
                        'product_id' => $product->id,
                        'qty' => $item['qty'],
                        'unit_label' => $unitLabel,
                        'price_snapshot' => $unitPrice,
                        'subtotal' => $subtotal,
                    ]);

                    StockLedger::create([
                        'product_id' => $product->id,
                        'user_id' => auth()->id(),
                        'type' => 'out',
                        'qty' => $stockDeductQty,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'reference_type' => get_class($sale),
                        'reference_id' => $sale->id,
                        'description' => 'Penjualan Kasir: ' . $sale->invoice_number . ($useSecondary ? " ({$item['qty']} {$unitLabel})" : ''),
                    ]);

                    if ($sale->project_id) {
                        $subAct = $sale->project_sub_activity ?: 'UMUM';
                        ProjectMaterial::create([
                            'project_id' => $sale->project_id,
                            'product_id' => $product->id,
                            'user_id' => auth()->id(),
                            'sub_activity' => $subAct,
                            'qty' => $stockDeductQty,
                            'unit_price' => $unitPrice,
                            'subtotal' => $subtotal,
                            'used_date' => date('Y-m-d'),
                            'notes' => "POS {$sale->invoice_number} [{$subAct}]",
                        ]);
                    }
                }

                $discountAmount = 0;
                $validEmployee = null;
                if ($request->employee_id) {
                    $validEmployee = User::where('id', $request->employee_id)
                        ->where('role', '!=', 'pelanggan')
                        ->where(function ($q) {
                            $q->whereNull('employee_status')->orWhere('employee_status', '!=', 'nonaktif');
                        })
                        ->first();

                    if ($validEmployee) {
                        $discountAmount = $totalBeforeDiscount * ($validEmployee->employee_discount / 100);
                    }
                }

                if ($request->payment_method === 'employee_debt' && !$validEmployee) {
                    throw new \RuntimeException('Karyawan untuk metode Potong Gaji tidak valid atau sedang nonaktif.');
                }

                $manualDiscount = max(0, (float) ($request->manual_discount ?? 0));
                $afterEmpDiscount = max(0, $totalBeforeDiscount - $discountAmount);
                $manualDiscount = min($manualDiscount, $afterEmpDiscount);
                $totalAmount = max(0, $afterEmpDiscount - $manualDiscount);

                $nonCashMethods = ['employee_debt', 'deposit', 'customer_debt'];
                if (!in_array($request->payment_method, $nonCashMethods, true) && (float) $request->paid_amount < $totalAmount) {
                    throw new \RuntimeException('Nominal pembayaran kurang dari total belanja (Rp ' . number_format($totalAmount, 0, ',', '.') . ').');
                }

                $sale->update([
                    'total_amount' => $totalAmount,
                    'discount_amount' => $discountAmount,
                    'manual_discount' => $manualDiscount,
                    'discount_note' => $manualDiscount > 0 ? $request->discount_note : null,
                ]);

                if ($request->customer_id) {
                    $customer = Customer::lockForUpdate()->find($request->customer_id);
                    if ($customer) {
                        if ($request->payment_method === 'deposit') {
                            if ((float) $customer->deposit_balance < $totalAmount) {
                                throw new \RuntimeException('Saldo deposit ' . $customer->name . ' tidak mencukupi (tersisa Rp ' . number_format($customer->deposit_balance, 0, ',', '.') . ').');
                            }
                            $customer->decrement('deposit_balance', $totalAmount);
                            DepositLedger::create([
                                'customer_id' => $customer->id,
                                'user_id' => auth()->id(),
                                'type' => 'out',
                                'amount' => $totalAmount,
                                'description' => 'Pembayaran POS: ' . $sale->invoice_number,
                            ]);
                        } elseif ($request->payment_method === 'customer_debt') {
                            $customer->increment('debt_balance', $totalAmount);
                            CustomerDebtLedger::create([
                                'customer_id' => $customer->id,
                                'user_id' => auth()->id(),
                                'type' => 'in',
                                'amount' => $totalAmount,
                                'description' => 'Belanja Bon POS: ' . $sale->invoice_number,
                            ]);
                        }

                        $pointsEarned = floor($totalAmount / 50000);
                        if ($pointsEarned > 0) {
                            $customer->increment('points', $pointsEarned);
                        }
                    }
                } elseif (in_array($request->payment_method, ['deposit', 'customer_debt'], true)) {
                    throw new \RuntimeException('Silakan pilih pelanggan terlebih dahulu untuk metode Deposit atau Bon Pelanggan.');
                }

                // Resolve wallet
                $walletId = $request->wallet_id ? (int) $request->wallet_id : null;
                if (!in_array($request->payment_method, $nonCashMethods, true)) {
                    $walletId = StoreSetting::current()->resolveWalletId($request->payment_method, $walletId);
                }

                $paidAmountRecorded = in_array($request->payment_method, $nonCashMethods, true)
                    ? $totalAmount
                    : $request->paid_amount;

                $sale->payments()->create([
                    'wallet_id' => in_array($request->payment_method, $nonCashMethods, true) ? null : $walletId,
                    'method' => $request->payment_method,
                    'amount' => $paidAmountRecorded,
                ]);

                if ($request->payment_method === 'employee_debt' && $request->employee_id) {
                    EmployeeDebt::create([
                        'user_id' => $request->employee_id,
                        'sale_id' => $sale->id,
                        'amount' => $totalAmount,
                        'status' => 'unpaid',
                        'notes' => 'Belanja di POS: ' . $sale->invoice_number,
                    ]);
                }

                if (!in_array($request->payment_method, $nonCashMethods, true)) {
                    CashLedger::create([
                        'user_id' => auth()->id(),
                        'wallet_id' => $walletId,
                        'type' => 'in',
                        'category' => 'penjualan',
                        'amount' => $totalAmount,
                        'description' => 'Penjualan POS: ' . $sale->invoice_number,
                        'reference_type' => get_class($sale),
                        'reference_id' => $sale->id,
                        'date' => date('Y-m-d'),
                    ]);
                }

                return $sale;
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil!',
                'redirect' => route('pos.receipt', $sale->id),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }

    public function receipt(Sale $sale)
    {
        $sale->load(['items.product', 'payments.wallet', 'cashier', 'customer', 'project']);
        $storeSetting = StoreSetting::current();
        $thermalPreview = app(EscPosReceiptBuilder::class)->buildSaleReceipt($sale, $storeSetting);

        return view('pos.receipt', compact('sale', 'storeSetting', 'thermalPreview'));
    }

    public function escpos(Request $request, Sale $sale, EscPosReceiptBuilder $builder)
    {
        $setting = StoreSetting::current();
        $forceDrawer = $request->has('open_drawer') ? $request->boolean('open_drawer') : null;
        $payload = $builder->buildSaleReceipt($sale, $setting, $forceDrawer);

        return response()->json([
            'status' => 'success',
            'invoice' => $sale->invoice_number,
            'mode' => $setting->thermal_print_mode,
            'paper_width' => $setting->thermal_paper_width,
            'baud_rate' => $setting->thermal_baud_rate,
            'columns' => $payload['columns'],
            'open_drawer' => $payload['open_drawer'],
            'preview' => $payload['preview'],
            'raw_base64' => base64_encode($payload['raw']),
            'open_drawer_base64' => base64_encode(EscPosReceiptBuilder::buildOpenDrawerCommand()),
        ]);
    }

    public function thermalPrint(Request $request, Sale $sale, EscPosReceiptBuilder $builder)
    {
        $setting = StoreSetting::current();
        if (!$setting->thermal_enabled) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fitur printer thermal sedang dinonaktifkan di Pengaturan Toko.',
            ], 422);
        }

        $forceDrawer = $request->has('open_drawer') ? $request->boolean('open_drawer') : null;
        $payload = $builder->buildSaleReceipt($sale, $setting, $forceDrawer);

        if ($setting->thermal_print_mode === 'windows_share') {
            $result = $builder->sendToWindowsShare($payload['raw'], $setting->thermal_printer_target);

            return response()->json([
                'status' => $result['ok'] ? 'success' : 'error',
                'server_printed' => $result['ok'],
                'mode' => $setting->thermal_print_mode,
                'message' => $result['message'] . ($result['ok'] && $payload['open_drawer'] ? ' Laci uang ikut dibuka.' : ''),
                'preview' => $payload['preview'],
            ], $result['ok'] ? 200 : 422);
        }

        return response()->json([
            'status' => 'success',
            'server_printed' => false,
            'mode' => $setting->thermal_print_mode,
            'paper_width' => $setting->thermal_paper_width,
            'baud_rate' => $setting->thermal_baud_rate,
            'columns' => $payload['columns'],
            'open_drawer' => $payload['open_drawer'],
            'preview' => $payload['preview'],
            'raw_base64' => base64_encode($payload['raw']),
        ]);
    }

    public function openDrawer(EscPosReceiptBuilder $builder)
    {
        $setting = StoreSetting::current();
        if (!$setting->thermal_enabled) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fitur printer thermal sedang dinonaktifkan di Pengaturan Toko.',
            ], 422);
        }

        $rawDrawer = EscPosReceiptBuilder::buildOpenDrawerCommand();

        if ($setting->thermal_print_mode === 'windows_share') {
            $result = $builder->sendToWindowsShare($rawDrawer, $setting->thermal_printer_target);

            return response()->json([
                'status' => $result['ok'] ? 'success' : 'error',
                'server_printed' => $result['ok'],
                'mode' => $setting->thermal_print_mode,
                'message' => $result['ok'] ? 'Perintah buka laci uang berhasil dikirim ke printer.' : $result['message'],
            ], $result['ok'] ? 200 : 422);
        }

        return response()->json([
            'status' => 'success',
            'server_printed' => false,
            'mode' => $setting->thermal_print_mode,
            'baud_rate' => $setting->thermal_baud_rate,
            'raw_base64' => base64_encode($rawDrawer),
        ]);
    }

    public function voidSale(Request $request, Sale $sale)
    {
        $reason = trim((string) $request->input('reason', 'Retur / Pembatalan Struk Kasir'));

        $voided = DB::transaction(function () use ($sale, $reason) {
            $lockedSale = Sale::with(['items.product', 'payments', 'customer'])
                ->lockForUpdate()
                ->findOrFail($sale->id);

            if ($lockedSale->status === 'cancelled') {
                return false;
            }

            // 1. Kembalikan stok berdasarkan StockLedger keluar yang tercatat untuk sale ini
            $outLedgers = StockLedger::where('reference_type', get_class($lockedSale))
                ->where('reference_id', $lockedSale->id)
                ->where('type', 'out')
                ->get();

            $runningStock = [];
            if ($outLedgers->isNotEmpty()) {
                foreach ($outLedgers as $ledger) {
                    $product = Product::lockForUpdate()->find($ledger->product_id);
                    if (!$product) {
                        continue;
                    }
                    $stockBefore = $runningStock[$product->id] ?? $product->current_stock;
                    $stockAfter = $stockBefore + $ledger->qty;
                    $runningStock[$product->id] = $stockAfter;

                    StockLedger::create([
                        'product_id' => $product->id,
                        'user_id' => auth()->id(),
                        'type' => 'in',
                        'qty' => $ledger->qty,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'reference_type' => get_class($lockedSale),
                        'reference_id' => $lockedSale->id,
                        'description' => "Retur Struk {$lockedSale->invoice_number}: {$reason}",
                    ]);
                }
            } else {
                foreach ($lockedSale->items as $item) {
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if (!$product) {
                        continue;
                    }
                    $stockBefore = $runningStock[$product->id] ?? $product->current_stock;
                    $stockAfter = $stockBefore + $item->qty;
                    $runningStock[$product->id] = $stockAfter;

                    StockLedger::create([
                        'product_id' => $product->id,
                        'user_id' => auth()->id(),
                        'type' => 'in',
                        'qty' => $item->qty,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'reference_type' => get_class($lockedSale),
                        'reference_id' => $lockedSale->id,
                        'description' => "Retur Struk {$lockedSale->invoice_number}: {$reason}",
                    ]);
                }
            }

            // 2. Kembalikan pembayaran sesuai metode
            $payment = $lockedSale->payments->first();
            if ($payment) {
                if ($payment->method === 'deposit' && $lockedSale->customer) {
                    $lockedCustomer = Customer::lockForUpdate()->find($lockedSale->customer->id);
                    if ($lockedCustomer) {
                        $lockedCustomer->increment('deposit_balance', $lockedSale->total_amount);
                        DepositLedger::create([
                            'customer_id' => $lockedCustomer->id,
                            'user_id' => auth()->id(),
                            'type' => 'in',
                            'amount' => $lockedSale->total_amount,
                            'description' => "Refund Retur Struk {$lockedSale->invoice_number}",
                        ]);
                    }
                } elseif ($payment->method === 'customer_debt' && $lockedSale->customer) {
                    $lockedCustomer = Customer::lockForUpdate()->find($lockedSale->customer->id);
                    if ($lockedCustomer) {
                        $deduct = min((float) $lockedCustomer->debt_balance, (float) $lockedSale->total_amount);
                        if ($deduct > 0) {
                            $lockedCustomer->decrement('debt_balance', $deduct);
                        }
                        CustomerDebtLedger::create([
                            'customer_id' => $lockedCustomer->id,
                            'user_id' => auth()->id(),
                            'type' => 'out',
                            'amount' => $lockedSale->total_amount,
                            'description' => "Batal / Retur Bon Struk {$lockedSale->invoice_number}",
                        ]);
                    }
                } elseif (in_array($payment->method, ['cash', 'transfer', 'qris'], true)) {
                    CashLedger::create([
                        'user_id' => auth()->id(),
                        'wallet_id' => $payment->wallet_id ?: Wallet::where('is_active', true)->value('id'),
                        'type' => 'out',
                        'category' => 'retur_penjualan',
                        'amount' => $lockedSale->total_amount,
                        'description' => "Refund Retur Struk {$lockedSale->invoice_number}: {$reason}",
                        'reference_type' => get_class($lockedSale),
                        'reference_id' => $lockedSale->id,
                        'date' => date('Y-m-d'),
                    ]);
                } elseif ($payment->method === 'employee_debt') {
                    EmployeeDebt::where('sale_id', $lockedSale->id)->where('status', 'unpaid')->delete();
                    $alreadyDeductedInPayroll = (float) EmployeeDebt::where('sale_id', $lockedSale->id)
                        ->where('status', 'paid')
                        ->sum('amount');

                    if ($alreadyDeductedInPayroll > 0) {
                        CashLedger::create([
                            'user_id' => auth()->id(),
                            'wallet_id' => Wallet::where('is_active', true)->value('id'),
                            'type' => 'out',
                            'category' => 'retur_penjualan',
                            'amount' => $alreadyDeductedInPayroll,
                            'description' => "Kompensasi Retur Struk Potong Gaji {$lockedSale->invoice_number} (Sudah Terpotong Gaji): {$reason}",
                            'reference_type' => get_class($lockedSale),
                            'reference_id' => $lockedSale->id,
                            'date' => date('Y-m-d'),
                        ]);
                    }
                }
            }

            $lockedSale->update(['status' => 'cancelled']);
            return $lockedSale->invoice_number;
        });

        if ($voided === false) {
            return back()->with('error', 'Struk ini sudah pernah dibatalkan / diretur.');
        }

        return back()->with('success', "Struk {$voided} berhasil dibatalkan. Stok dan kas/deposit sudah dikembalikan.");
    }
}
