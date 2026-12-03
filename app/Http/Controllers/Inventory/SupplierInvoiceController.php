<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\CashLedger;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierInvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = SupplierInvoice::with('supplier')->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $invoices = $query->paginate(15)->withQueryString();
        $wallets = Wallet::where('is_active', true)->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $totalDebt = SupplierInvoice::where('status', '!=', 'paid')->sum(DB::raw('total_amount - paid_amount'));

        return view('inventory.invoices.index', compact('invoices', 'wallets', 'suppliers', 'totalDebt'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'invoice_number' => 'required|string|max:80',
            'total_amount' => 'required|numeric|min:1',
            'due_date' => 'nullable|date',
        ]);

        SupplierInvoice::create([
            'supplier_id' => $request->supplier_id,
            'invoice_number' => $request->invoice_number,
            'total_amount' => $request->total_amount,
            'paid_amount' => 0,
            'due_date' => $request->due_date,
            'status' => 'unpaid',
        ]);

        return back()->with('success', 'Nota hutang supplier manual berhasil dicatat.');
    }

    public function pay(Request $request, SupplierInvoice $invoice)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'wallet_id' => 'nullable|exists:wallets,id',
        ]);

        try {
            DB::transaction(function () use ($request, $invoice) {
                $lockedInvoice = SupplierInvoice::with('supplier')->lockForUpdate()->findOrFail($invoice->id);
                $remaining = max(0, (float) $lockedInvoice->total_amount - (float) $lockedInvoice->paid_amount);

                if ($lockedInvoice->status === 'paid' || $remaining <= 0) {
                    throw new \RuntimeException('Nota hutang supplier ini sudah berstatus Lunas.');
                }

                $payAmount = (float) $request->amount;
                if ($payAmount > $remaining + 0.01) {
                    throw new \RuntimeException('Nominal pembayaran melebihi sisa hutang nota (tersisa Rp ' . number_format($remaining, 0, ',', '.') . ').');
                }

                $walletId = $request->wallet_id ?: Wallet::where('is_active', true)->value('id');
                if ($walletId) {
                    Wallet::lockAndEnsureSufficientBalance((int) $walletId, $payAmount);
                }

                SupplierPayment::create([
                    'supplier_invoice_id' => $lockedInvoice->id,
                    'user_id' => auth()->id(),
                    'amount' => $payAmount,
                    'payment_date' => $request->payment_date,
                    'notes' => $request->notes,
                ]);

                $newPaidAmount = (float) $lockedInvoice->paid_amount + $payAmount;
                $status = $newPaidAmount >= (float) $lockedInvoice->total_amount ? 'paid' : 'partial';

                $lockedInvoice->update([
                    'paid_amount' => $newPaidAmount,
                    'status' => $status,
                ]);

                CashLedger::create([
                    'user_id' => auth()->id(),
                    'wallet_id' => $walletId,
                    'type' => 'out',
                    'category' => 'pembelian_supplier',
                    'amount' => $payAmount,
                    'description' => 'Bayar Nota Supplier: ' . ($lockedInvoice->invoice_number ?? $lockedInvoice->supplier->name),
                    'reference_type' => SupplierInvoice::class,
                    'reference_id' => $lockedInvoice->id,
                    'date' => $request->payment_date,
                ]);
            });

            return back()->with('success', 'Pembayaran hutang supplier berhasil dicatat.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
