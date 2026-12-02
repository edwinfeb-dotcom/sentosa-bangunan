<?php

namespace App\Http\Controllers;

use App\Models\CashLedger;
use App\Models\Product;
use App\Models\PublicOrder;
use App\Models\StockLedger;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = PublicOrder::with('items.product')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate(10)->withQueryString();
        return view('admin.public_orders.index', compact('orders'));
    }

    public function pendingCount()
    {
        $count = PublicOrder::where('status', 'pending')->count();
        $waitingPaymentQuery = PublicOrder::where('payment_status', 'waiting_verification')
            ->where('status', '!=', 'cancelled')
            ->latest('paid_notified_at');
        $paymentWaitingCount = (clone $waitingPaymentQuery)->count();
        $latestWaiting = $waitingPaymentQuery->first();

        return response()->json([
            'count' => $count,
            'pending_count' => $count,
            'payment_waiting_count' => $paymentWaitingCount,
            'latest_payment_order' => $latestWaiting ? [
                'order_code' => $latestWaiting->order_code,
                'customer_name' => $latestWaiting->customer_name,
                'payment_method' => strtoupper($latestWaiting->payment_method),
                'total_amount' => (float) $latestWaiting->total_amount,
                'paid_notified_at' => optional($latestWaiting->paid_notified_at)->toIso8601String(),
            ] : null,
        ]);
    }

    public function verifyPayment(PublicOrder $order)
    {
        if ($order->status === 'cancelled') {
            return back()->with('error', 'Pesanan sudah dibatalkan, tidak bisa memverifikasi pembayaran.');
        }

        if ($order->payment_status === 'paid') {
            return back()->with('success', 'Pembayaran pesanan ini sudah berstatus Lunas.');
        }

        DB::transaction(function () use ($order) {
            $order->update([
                'payment_status' => 'paid',
                'payment_verified_at' => now(),
            ]);

            $this->recordOnlineOrderCash($order);
        });

        return back()->with('success', "Pembayaran {$order->payment_method_label} untuk {$order->order_code} berhasil dikonfirmasi masuk ke kas.");
    }

    public function process(PublicOrder $order)
    {
        return $this->transitionOrder($order, 'packed');
    }

    public function updateStatus(Request $request, PublicOrder $order)
    {
        $request->validate([
            'status' => 'required|in:packed,shipped,completed,cancelled',
        ]);

        return $this->transitionOrder($order, $request->status);
    }

    public function printSlip(PublicOrder $order)
    {
        $order->load('items.product');
        return view('admin.public_orders.print', compact('order'));
    }

    private function transitionOrder(PublicOrder $order, string $targetStatus)
    {
        if (in_array($order->status, ['completed', 'cancelled'])) {
            return back()->with('error', 'Pesanan ini sudah berstatus final.');
        }

        try {
            DB::transaction(function () use ($order, $targetStatus) {
                if ($targetStatus === 'cancelled') {
                    // Kembalikan stok jika pesanan sebelumnya sempat diproses (packed/shipped)
                    $outLedgers = StockLedger::where('reference_type', PublicOrder::class)
                        ->where('reference_id', $order->id)
                        ->where('type', 'out')
                        ->get();

                    $alreadyReversedStock = StockLedger::where('reference_type', PublicOrder::class)
                        ->where('reference_id', $order->id)
                        ->where('type', 'in')
                        ->exists();

                    if ($outLedgers->isNotEmpty() && !$alreadyReversedStock) {
                        foreach ($outLedgers as $ledger) {
                            $product = Product::withStock()->find($ledger->product_id);
                            if (!$product) {
                                continue;
                            }
                            $stockBefore = $product->current_stock;
                            StockLedger::create([
                                'product_id' => $product->id,
                                'user_id' => auth()->id(),
                                'type' => 'in',
                                'qty' => $ledger->qty,
                                'stock_before' => $stockBefore,
                                'stock_after' => $stockBefore + $ledger->qty,
                                'reference_type' => PublicOrder::class,
                                'reference_id' => $order->id,
                                'description' => 'Batal Pesanan Online: ' . $order->order_code,
                            ]);
                        }
                    }

                    $inCash = CashLedger::where('reference_type', PublicOrder::class)
                        ->where('reference_id', $order->id)
                        ->where('type', 'in')
                        ->first();

                    $alreadyReversedCash = CashLedger::where('reference_type', PublicOrder::class)
                        ->where('reference_id', $order->id)
                        ->where('type', 'out')
                        ->exists();

                    if ($inCash && !$alreadyReversedCash) {
                        CashLedger::create([
                            'user_id' => auth()->id(),
                            'wallet_id' => $inCash->wallet_id,
                            'type' => 'out',
                            'category' => 'retur_penjualan',
                            'amount' => $inCash->amount,
                            'description' => 'Refund Batal Pesanan Online: ' . $order->order_code,
                            'reference_type' => PublicOrder::class,
                            'reference_id' => $order->id,
                            'date' => date('Y-m-d'),
                        ]);
                    }
                } else {
                    $alreadyDeducted = StockLedger::where('reference_type', PublicOrder::class)
                        ->where('reference_id', $order->id)
                        ->exists();

                    if (!$alreadyDeducted) {
                        foreach ($order->items as $item) {
                            $product = Product::withStock()->find($item->product_id);
                            if (!$product) {
                                continue;
                            }
                            $stockBefore = $product->current_stock;
                            if ($stockBefore < $item->qty) {
                                throw new \RuntimeException("Stok {$product->name} tidak mencukupi (tersisa {$stockBefore}).");
                            }

                            StockLedger::create([
                                'product_id' => $product->id,
                                'user_id' => auth()->id(),
                                'type' => 'out',
                                'qty' => $item->qty,
                                'stock_before' => $stockBefore,
                                'stock_after' => $stockBefore - $item->qty,
                                'reference_type' => PublicOrder::class,
                                'reference_id' => $order->id,
                                'description' => 'Pesanan Online: ' . $order->order_code,
                            ]);
                        }
                    }

                    $this->recordOnlineOrderCash($order);
                }

                $updates = ['status' => $targetStatus];
                if ($targetStatus === 'completed' && $order->payment_status !== 'paid') {
                    $updates['payment_status'] = 'paid';
                    $updates['payment_verified_at'] = now();
                }

                $order->update($updates);
            });

            return back()->with('success', 'Status pesanan berhasil diperbarui.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses pesanan: ' . $e->getMessage());
        }
    }

    private function recordOnlineOrderCash(PublicOrder $order): void
    {
        $alreadyRecordedCash = CashLedger::where('reference_type', PublicOrder::class)
            ->where('reference_id', $order->id)
            ->exists();

        if ($alreadyRecordedCash) {
            return;
        }

        $walletId = StoreSetting::current()->resolveWalletId($order->payment_method);

        CashLedger::create([
            'user_id' => auth()->id(),
            'wallet_id' => $walletId,
            'type' => 'in',
            'category' => 'pesanan_online',
            'amount' => $order->total_amount,
            'description' => 'Pesanan Online (' . strtoupper($order->payment_method) . '): ' . $order->order_code . ' (' . $order->customer_name . ')',
            'reference_type' => PublicOrder::class,
            'reference_id' => $order->id,
            'date' => date('Y-m-d'),
        ]);
    }
}
