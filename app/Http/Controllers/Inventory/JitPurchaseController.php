<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\CashLedger;
use App\Models\JitPurchase;
use App\Models\Supplier;
use App\Models\Wallet;
use App\Support\DocumentNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JitPurchaseController extends Controller
{
    public function index(Request $request)
    {
        $query = JitPurchase::with(['supplier', 'wallet', 'user'])->latest('purchase_date')->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('item_name', 'like', "%{$s}%")
                ->orWhere('code', 'like', "%{$s}%")
                ->orWhere('supplier_name', 'like', "%{$s}%"));
        }

        $jitPurchases = $query->paginate(12)->withQueryString();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $wallets = Wallet::where('is_active', true)->orderBy('type')->orderBy('name')->get();
        $totalActiveJit = (float) JitPurchase::whereIn('status', ['purchased', 'completed'])->sum('total_amount');

        return view('inventory.jit.index', compact('jitPurchases', 'suppliers', 'wallets', 'totalActiveJit'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'nullable|exists:suppliers,id',
            'supplier_name' => 'nullable|string|max:255',
            'item_name' => 'required|string|max:255',
            'qty' => 'required|integer|min:1',
            'unit' => 'required|string|max:50',
            'unit_price' => 'required|numeric|min:0',
            'wallet_id' => 'nullable|exists:wallets,id',
            'purchase_date' => 'required|date',
            'status' => 'required|in:pending,purchased,completed',
            'notes' => 'nullable|string|max:1000',
        ]);

        $totalAmount = (float) $request->qty * (float) $request->unit_price;
        $supplierName = trim((string) ($request->supplier_name ?? ''));
        if ($request->filled('supplier_id')) {
            $sup = Supplier::find($request->supplier_id);
            if ($sup && $supplierName === '') {
                $supplierName = $sup->name;
            }
        }

        try {
            DB::transaction(function () use ($request, $totalAmount, $supplierName) {
                $code = DocumentNumber::nextDailyCode(JitPurchase::class, 'code', 'JIT');

                if ($request->filled('wallet_id') && $totalAmount > 0 && in_array($request->status, ['purchased', 'completed'], true)) {
                    Wallet::lockAndEnsureSufficientBalance((int) $request->wallet_id, $totalAmount);
                }

                $jit = JitPurchase::create([
                    'code' => $code,
                    'user_id' => auth()->id(),
                    'supplier_id' => $request->supplier_id,
                    'supplier_name' => $supplierName !== '' ? $supplierName : 'Pembelian Langsung / Titip Beli',
                    'item_name' => $request->item_name,
                    'qty' => $request->qty,
                    'unit' => $request->unit,
                    'unit_price' => $request->unit_price,
                    'total_amount' => $totalAmount,
                    'wallet_id' => $request->wallet_id,
                    'purchase_date' => $request->purchase_date,
                    'status' => $request->status,
                    'notes' => $request->notes,
                ]);

                if ($request->filled('wallet_id') && $totalAmount > 0 && in_array($request->status, ['purchased', 'completed'], true)) {
                    CashLedger::create([
                        'wallet_id' => $request->wallet_id,
                        'user_id' => auth()->id(),
                        'type' => 'out',
                        'amount' => $totalAmount,
                        'date' => $request->purchase_date,
                        'category' => 'Belanja JIT / Titip Beli',
                        'description' => "JIT {$jit->code}: {$jit->qty} {$jit->unit} {$jit->item_name}",
                        'reference_type' => JitPurchase::class,
                        'reference_id' => $jit->id,
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with('success', 'Transaksi JIT / Titip Beli berhasil dicatat.');
    }

    public function updateStatus(Request $request, JitPurchase $jitPurchase)
    {
        $request->validate([
            'status' => 'required|in:pending,purchased,completed,cancelled',
        ]);

        try {
            DB::transaction(function () use ($request, $jitPurchase) {
                $locked = JitPurchase::lockForUpdate()->findOrFail($jitPurchase->id);
                $newStatus = $request->status;

                $hadOutflow = CashLedger::where('reference_type', JitPurchase::class)
                    ->where('reference_id', $locked->id)
                    ->exists();

                if ($newStatus === 'cancelled' && $hadOutflow) {
                    CashLedger::where('reference_type', JitPurchase::class)
                        ->where('reference_id', $locked->id)
                        ->delete();
                } elseif (in_array($newStatus, ['purchased', 'completed'], true) && !$hadOutflow && $locked->wallet_id && (float) $locked->total_amount > 0) {
                    Wallet::lockAndEnsureSufficientBalance((int) $locked->wallet_id, (float) $locked->total_amount);
                    CashLedger::create([
                        'wallet_id' => $locked->wallet_id,
                        'user_id' => auth()->id(),
                        'type' => 'out',
                        'amount' => $locked->total_amount,
                        'date' => $locked->purchase_date->toDateString(),
                        'category' => 'Belanja JIT / Titip Beli',
                        'description' => "JIT {$locked->code}: {$locked->qty} {$locked->unit} {$locked->item_name}",
                        'reference_type' => JitPurchase::class,
                        'reference_id' => $locked->id,
                    ]);
                }

                $locked->update(['status' => $newStatus]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Status JIT berhasil diperbarui.');
    }

    public function destroy(JitPurchase $jitPurchase)
    {
        DB::transaction(function () use ($jitPurchase) {
            CashLedger::where('reference_type', JitPurchase::class)
                ->where('reference_id', $jitPurchase->id)
                ->delete();
            $jitPurchase->delete();
        });

        return back()->with('success', 'Data JIT berhasil dihapus.');
    }
}
