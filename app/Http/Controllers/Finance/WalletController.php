<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\CashLedger;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    public function index()
    {
        $wallets = Wallet::orderBy('type')->orderBy('name')->get();
        $totalBalance = $wallets->sum(fn ($w) => $w->current_balance);

        return view('finance.wallets.index', compact('wallets', 'totalBalance'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:cash,bank,ewallet',
            'account_number' => 'nullable|string|max:100',
            'account_holder' => 'nullable|string|max:120',
            'initial_balance' => 'required|numeric|min:0',
        ]);

        Wallet::create([
            'name' => $request->name,
            'type' => $request->type,
            'account_number' => $request->account_number,
            'account_holder' => $request->account_holder,
            'initial_balance' => $request->initial_balance,
            'is_active' => true,
            'show_on_catalog' => $request->boolean('show_on_catalog'),
        ]);

        return back()->with('success', 'Dompet / Rekening baru berhasil ditambahkan.');
    }

    public function update(Request $request, Wallet $wallet)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:cash,bank,ewallet',
            'account_number' => 'nullable|string|max:100',
            'account_holder' => 'nullable|string|max:120',
            'initial_balance' => 'required|numeric|min:0',
        ]);

        $wallet->update([
            'name' => $request->name,
            'type' => $request->type,
            'account_number' => $request->account_number,
            'account_holder' => $request->account_holder,
            'initial_balance' => $request->initial_balance,
            'is_active' => $request->has('is_active'),
            'show_on_catalog' => $request->has('show_on_catalog'),
        ]);

        return back()->with('success', 'Data dompet berhasil diperbarui.');
    }

    public function destroy(Wallet $wallet)
    {
        if ($wallet->type === 'cash' && Wallet::where('type', 'cash')->count() <= 1) {
            return back()->with('error', 'Minimal harus ada 1 dompet Tunai (Cash) aktif untuk transaksi kasir.');
        }

        if ($wallet->cashLedgers()->exists()) {
            return back()->with('error', 'Rekening ini sudah memiliki riwayat transaksi kas sehingga tidak dapat dihapus. Silakan nonaktifkan melalui Edit / Nonaktifkan.');
        }

        \App\Models\StoreSetting::where('qris_wallet_id', $wallet->id)->update(['qris_wallet_id' => null]);
        $wallet->delete();

        return back()->with('success', 'Rekening / dompet yang tidak terpakai berhasil dihapus.');
    }

    public function transfer(Request $request)
    {
        $request->validate([
            'from_wallet_id' => 'required|exists:wallets,id|different:to_wallet_id',
            'to_wallet_id' => 'required|exists:wallets,id',
            'amount' => 'required|numeric|min:1',
            'date' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ], [
            'from_wallet_id.different' => 'Dompet asal dan tujuan tidak boleh sama.',
        ]);

        try {
            $result = DB::transaction(function () use ($request) {
                $from = Wallet::lockAndEnsureSufficientBalance((int) $request->from_wallet_id, (float) $request->amount);
                $to = Wallet::lockForUpdate()->findOrFail($request->to_wallet_id);
                $desc = $request->notes ? "Transfer Kas ({$from->name} -> {$to->name}): {$request->notes}" : "Transfer Kas ({$from->name} -> {$to->name})";

                CashLedger::create([
                    'user_id' => auth()->id(),
                    'wallet_id' => $from->id,
                    'type' => 'out',
                    'category' => 'transfer_kas',
                    'amount' => $request->amount,
                    'description' => $desc,
                    'date' => $request->date,
                ]);

                CashLedger::create([
                    'user_id' => auth()->id(),
                    'wallet_id' => $to->id,
                    'type' => 'in',
                    'category' => 'transfer_kas',
                    'amount' => $request->amount,
                    'description' => $desc,
                    'date' => $request->date,
                ]);

                return "Transfer saldo dari {$from->name} ke {$to->name} berhasil dicatat.";
            });

            return back()->with('success', $result);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
