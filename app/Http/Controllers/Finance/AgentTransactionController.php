<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\AgentTransaction;
use App\Models\CashLedger;
use App\Models\Wallet;
use App\Support\DocumentNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgentTransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = AgentTransaction::with(['wallet', 'user'])->latest('transaction_date')->latest('id');

        if ($request->filled('service_type')) {
            $query->where('service_type', $request->service_type);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('code', 'like', "%{$s}%")
                ->orWhere('provider', 'like', "%{$s}%")
                ->orWhere('customer_name', 'like', "%{$s}%")
                ->orWhere('reference_number', 'like', "%{$s}%"));
        }

        $totalPrincipal = (float) (clone $query)->sum('principal_amount');
        $totalAdminFee = (float) (clone $query)->sum('admin_fee');
        $transactions = $query->paginate(15)->withQueryString();
        $wallets = Wallet::where('is_active', true)->orderBy('type')->orderBy('name')->get();

        return view('finance.agent_transactions.index', compact(
            'transactions',
            'wallets',
            'totalPrincipal',
            'totalAdminFee'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'provider' => 'required|string|max:80',
            'service_type' => 'required|in:tarik_tunai,transfer,topup,bayar_tagihan',
            'customer_name' => 'nullable|string|max:255',
            'reference_number' => 'nullable|string|max:100',
            'wallet_id' => 'nullable|exists:wallets,id',
            'principal_amount' => 'required|numeric|min:1',
            'admin_fee' => 'required|numeric|min:0',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request) {
            $code = DocumentNumber::nextDailyCode(AgentTransaction::class, 'code', 'AGN');
            $walletId = $request->wallet_id ?: Wallet::where('type', 'cash')->where('is_active', true)->value('id');

            $tx = AgentTransaction::create([
                'code' => $code,
                'user_id' => auth()->id(),
                'provider' => trim($request->provider),
                'service_type' => $request->service_type,
                'customer_name' => $request->customer_name,
                'reference_number' => $request->reference_number,
                'wallet_id' => $walletId,
                'principal_amount' => $request->principal_amount,
                'admin_fee' => $request->admin_fee,
                'transaction_date' => $request->transaction_date,
                'notes' => $request->notes,
            ]);

            if ($walletId && (float) $request->admin_fee > 0) {
                CashLedger::create([
                    'wallet_id' => $walletId,
                    'user_id' => auth()->id(),
                    'type' => 'in',
                    'amount' => $request->admin_fee,
                    'date' => $request->transaction_date,
                    'category' => 'Biaya Admin Agen Bank',
                    'description' => "Fee {$tx->code} ({$tx->provider} - Rp " . number_format((float) $tx->principal_amount, 0, ',', '.') . ')',
                    'reference_type' => AgentTransaction::class,
                    'reference_id' => $tx->id,
                ]);
            }
        });

        return back()->with('success', 'Transaksi Layanan Agen Bank berhasil dicatat.');
    }

    public function destroy(AgentTransaction $agentTransaction)
    {
        DB::transaction(function () use ($agentTransaction) {
            CashLedger::where('reference_type', AgentTransaction::class)
                ->where('reference_id', $agentTransaction->id)
                ->delete();
            $agentTransaction->delete();
        });

        return back()->with('success', 'Transaksi Layanan Agen Bank berhasil dihapus.');
    }
}
