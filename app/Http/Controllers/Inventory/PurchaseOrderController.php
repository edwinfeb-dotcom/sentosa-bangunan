<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockLedger;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Support\DocumentNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    public function index()
    {
        $purchaseOrders = PurchaseOrder::with(['supplier', 'user', 'items.product'])
            ->latest()
            ->paginate(10);
        return view('inventory.po.index', compact('purchaseOrders'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $products = Product::where('is_active', true)->orderBy('name')->get();

        $poNumber = DocumentNumber::nextDailyCode(PurchaseOrder::class, 'po_number', 'PO');

        $prefillProduct = null;
        $prefillQty = max(1, (int) $request->integer('qty', 0));
        if ($request->filled('product_id')) {
            $prefillProduct = Product::where('is_active', true)->find($request->integer('product_id'));
        }

        return view('inventory.po.form', compact('suppliers', 'products', 'poNumber', 'prefillProduct', 'prefillQty'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'po_number' => 'nullable|string|max:50|unique:purchase_orders,po_number',
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $poNumber = trim((string) ($request->po_number ?? ''));
                if ($poNumber === '') {
                    $poNumber = DocumentNumber::nextDailyCode(PurchaseOrder::class, 'po_number', 'PO');
                }

                $po = PurchaseOrder::create([
                    'po_number' => $poNumber,
                    'supplier_id' => $request->supplier_id,
                    'user_id' => auth()->id(),
                    'order_date' => $request->order_date,
                    'status' => 'ordered',
                    'total_amount' => 0,
                    'notes' => $request->notes,
                ]);

                $totalAmount = 0;

                foreach ($request->items as $item) {
                    $subtotal = $item['qty'] * $item['price'];
                    $totalAmount += $subtotal;

                    $po->items()->create([
                        'product_id' => $item['product_id'],
                        'qty' => $item['qty'],
                        'price' => $item['price'],
                        'subtotal' => $subtotal,
                    ]);
                }

                $po->update(['total_amount' => $totalAmount]);
            });

            return redirect()->route('inventory.po.index')->with('success', 'Purchase Order berhasil dibuat.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membuat PO: ' . $e->getMessage())->withInput();
        }
    }

    public function receive(Request $request, PurchaseOrder $po)
    {
        try {
            DB::transaction(function () use ($request, $po) {
                $lockedPo = PurchaseOrder::with('items')->lockForUpdate()->findOrFail($po->id);
                if (!in_array($lockedPo->status, ['ordered', 'partial'], true)) {
                    throw new \RuntimeException('PO ini tidak dalam status yang bisa diterima.');
                }

                $customQtys = $request->input('received_qtys', []);
                $receivedValue = 0;
                $allCompleted = true;
                $runningStock = [];

                foreach ($lockedPo->items as $item) {
                    $remaining = max(0, (int) $item->qty - (int) ($item->received_qty ?? 0));
                    if ($remaining <= 0) {
                        continue;
                    }

                    $qtyToReceive = isset($customQtys[$item->id])
                        ? min($remaining, max(0, (int) $customQtys[$item->id]))
                        : $remaining;

                    if ($qtyToReceive > 0) {
                        $product = Product::lockForUpdate()->findOrFail($item->product_id);
                        $stockBefore = $runningStock[$product->id] ?? $product->current_stock;
                        $stockAfter = $stockBefore + $qtyToReceive;
                        $runningStock[$product->id] = $stockAfter;

                        StockLedger::create([
                            'product_id' => $product->id,
                            'user_id' => auth()->id(),
                            'type' => 'in',
                            'qty' => $qtyToReceive,
                            'stock_before' => $stockBefore,
                            'stock_after' => $stockAfter,
                            'reference_type' => PurchaseOrder::class,
                            'reference_id' => $lockedPo->id,
                            'description' => 'Penerimaan barang PO: ' . $lockedPo->po_number,
                        ]);

                        $item->increment('received_qty', $qtyToReceive);
                        $receivedValue += ($qtyToReceive * (float) $item->price);
                    }

                    if (((int) $item->received_qty + $qtyToReceive) < (int) $item->qty) {
                        $allCompleted = false;
                    }
                }

                if ($receivedValue > 0) {
                    $existingInvoice = SupplierInvoice::where('purchase_order_id', $lockedPo->id)
                        ->lockForUpdate()
                        ->first();
                    if ($existingInvoice) {
                        $newTotal = (float) $existingInvoice->total_amount + $receivedValue;
                        $existingInvoice->update([
                            'total_amount' => $newTotal,
                            'status' => (float) $existingInvoice->paid_amount >= $newTotal
                                ? 'paid'
                                : ((float) $existingInvoice->paid_amount > 0 ? 'partial' : 'unpaid'),
                        ]);
                    } else {
                        SupplierInvoice::create([
                            'supplier_id' => $lockedPo->supplier_id,
                            'purchase_order_id' => $lockedPo->id,
                            'invoice_number' => 'INV-' . $lockedPo->po_number,
                            'total_amount' => $receivedValue,
                            'paid_amount' => 0,
                            'status' => 'unpaid',
                        ]);
                    }
                }

                $lockedPo->update(['status' => $allCompleted ? 'received' : 'partial']);
            });

            return redirect()->route('inventory.po.index')->with('success', 'Penerimaan barang PO berhasil dicatat. Stok & Nota Supplier diperbarui!');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menerima barang: ' . $e->getMessage());
        }
    }

    public function printPo(PurchaseOrder $po)
    {
        $po->load(['supplier', 'user', 'items.product']);
        return view('inventory.po.print', compact('po'));
    }

    public function edit(PurchaseOrder $po)
    {
        if ($po->status !== 'ordered') {
            return redirect()->route('inventory.po.index')->with('error', 'Hanya PO berstatus Dipesan yang dapat diedit.');
        }

        $po->load('items.product');
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $products = Product::where('is_active', true)->orderBy('name')->get();
        $poNumber = $po->po_number;

        return view('inventory.po.form', compact('po', 'suppliers', 'products', 'poNumber'));
    }

    public function update(Request $request, PurchaseOrder $po)
    {
        if ($po->status !== 'ordered') {
            return back()->with('error', 'PO yang sudah diproses tidak dapat diubah.');
        }

        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $po) {
            $po->update([
                'supplier_id' => $request->supplier_id,
                'order_date' => $request->order_date,
                'notes' => $request->notes,
            ]);

            $po->items()->delete();
            $totalAmount = 0;
            foreach ($request->items as $item) {
                $subtotal = $item['qty'] * $item['price'];
                $totalAmount += $subtotal;
                $po->items()->create([
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => $subtotal,
                ]);
            }
            $po->update(['total_amount' => $totalAmount]);
        });

        return redirect()->route('inventory.po.index')->with('success', "PO {$po->po_number} berhasil diperbarui.");
    }

    public function cancel(PurchaseOrder $po)
    {
        $cancelled = DB::transaction(function () use ($po) {
            $lockedPo = PurchaseOrder::lockForUpdate()->findOrFail($po->id);
            if ($lockedPo->status !== 'ordered') {
                return false;
            }
            $lockedPo->update(['status' => 'cancelled']);
            return $lockedPo->po_number;
        });

        if ($cancelled === false) {
            return back()->with('error', 'Hanya PO yang belum diterima yang bisa dibatalkan.');
        }

        return back()->with('success', "PO {$cancelled} berhasil dibatalkan.");
    }
}
