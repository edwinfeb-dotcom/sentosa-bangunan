<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Imports\ProjectsImport;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectMaterial;
use App\Models\StockLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $projects = Project::with('customer')
            ->withSum('materials', 'subtotal')
            ->withSum('loans', 'amount')
            ->withSum('loans', 'paid_amount')
            ->latest()
            ->paginate(10);

        $loans = \App\Models\ProjectLoan::with(['project', 'wallet', 'user'])
            ->latest('loan_date')
            ->latest('id')
            ->paginate(10, ['*'], 'loans_page');
        $allProjects = Project::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $wallets = \App\Models\Wallet::where('is_active', true)->orderBy('type')->orderBy('name')->get();
        $activeTab = $request->get('tab') === 'loans' ? 'loans' : 'projects';

        $activeProjectsCount = Project::where('status', 'active')->count();
        $totalProjectBudget = (float) Project::where('status', '!=', 'cancelled')->sum('budget');
        $totalProjectRealization = (float) ProjectMaterial::sum('subtotal');
        $totalProjectRemainingBudget = max(0, $totalProjectBudget - $totalProjectRealization);

        return view('project.projects.index', compact(
            'projects', 'loans', 'allProjects', 'wallets', 'activeTab',
            'activeProjectsCount', 'totalProjectBudget', 'totalProjectRealization', 'totalProjectRemainingBudget'
        ));
    }

    public function create()
    {
        $customers = Customer::where('is_active', true)
            ->orderByRaw("CASE WHEN type = 'kontraktor' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();
        return view('project.projects.form', compact('customers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'name' => 'required|string|max:255',
            'budget' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:active,completed,cancelled',
        ]);

        Project::create([
            'customer_id' => $request->filled('customer_id') ? $request->customer_id : null,
            'name' => $request->name,
            'budget' => $request->budget,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'status' => $request->status,
        ]);

        return redirect()->route('project.projects.index')->with('success', 'Proyek berhasil ditambahkan.');
    }

    public function show(Project $project)
    {
        $project->load(['customer', 'materials.product', 'materials.user', 'payments.user', 'payments.wallet', 'loans.wallet', 'loans.user']);
        $products = Product::withStock()->where('is_active', true)->orderBy('name')->get();
        $wallets = \App\Models\Wallet::where('is_active', true)->orderBy('type')->orderBy('name')->get();

        $netTakenMaterials = $project->materials
            ->groupBy('product_id')
            ->map(function ($rows) {
                $first = $rows->first();
                return [
                    'product_id' => $first->product_id,
                    'product_name' => $first->product->name ?? 'Produk',
                    'unit' => $first->product->unit ?? '',
                    'net_qty' => (int) $rows->sum('qty'),
                    'last_price' => (float) $first->unit_price,
                ];
            })
            ->filter(fn ($row) => $row['net_qty'] > 0)
            ->values();

        $subActivitySummary = $project->materials
            ->groupBy(fn ($m) => $m->sub_activity ?: 'UMUM')
            ->map(fn ($rows, $sub) => [
                'sub_activity' => $sub,
                'items_count' => $rows->count(),
                'total_subtotal' => (float) $rows->sum('subtotal'),
            ])
            ->values();

        return view('project.projects.show', compact('project', 'products', 'netTakenMaterials', 'wallets', 'subActivitySummary'));
    }

    public function recordPayment(Request $request, Project $project)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'wallet_id' => 'nullable|exists:wallets,id',
            'notes' => 'nullable|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($request, $project) {
                $lockedProject = Project::lockForUpdate()->findOrFail($project->id);
                if (in_array($lockedProject->status, ['completed', 'cancelled'], true)) {
                    throw new \RuntimeException('Proyek berstatus Selesai/Dibatalkan tidak dapat menerima pembayaran baru.');
                }

                $walletId = $request->wallet_id ?: \App\Models\Wallet::where('is_active', true)->value('id');
                $payment = \App\Models\ProjectPayment::create([
                    'project_id' => $lockedProject->id,
                    'user_id' => auth()->id(),
                    'wallet_id' => $walletId,
                    'amount' => $request->amount,
                    'payment_date' => $request->payment_date,
                    'notes' => $request->notes,
                ]);

                $lockedProject->increment('paid_amount', $request->amount);

                \App\Models\CashLedger::create([
                    'user_id' => auth()->id(),
                    'wallet_id' => $walletId,
                    'type' => 'in',
                    'category' => 'pembayaran_proyek',
                    'amount' => $request->amount,
                    'description' => "Pembayaran Proyek: {$lockedProject->name}" . ($request->notes ? " ({$request->notes})" : ''),
                    'reference_type' => \App\Models\ProjectPayment::class,
                    'reference_id' => $payment->id,
                    'date' => $request->payment_date,
                ]);
            });

            return back()->with('success', 'Pembayaran / termin proyek berhasil dicatat ke Buku Kas.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function printInvoice(Project $project)
    {
        $project->load(['customer', 'materials.product', 'payments.wallet']);
        return view('project.projects.invoice', compact('project'));
    }

    public function storeMaterial(Request $request, Project $project)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'sub_activity' => 'nullable|string|max:120',
            'qty' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0',
            'used_date' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($request, $project) {
                $lockedProject = Project::lockForUpdate()->findOrFail($project->id);
                if (in_array($lockedProject->status, ['completed', 'cancelled'], true)) {
                    throw new \RuntimeException('Proyek berstatus Selesai/Dibatalkan tidak dapat menambah material.');
                }

                $product = Product::lockForUpdate()->findOrFail($request->product_id);
                $stockBefore = $product->current_stock;
                if ($stockBefore < $request->qty) {
                    throw new \RuntimeException("Stok {$product->name} tidak mencukupi (tersisa {$stockBefore} {$product->unit}).");
                }

                $subtotal = $request->qty * $request->unit_price;

                $material = ProjectMaterial::create([
                    'project_id' => $lockedProject->id,
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'sub_activity' => trim((string) $request->input('sub_activity', '')) ?: 'UMUM',
                    'qty' => $request->qty,
                    'unit_price' => $request->unit_price,
                    'subtotal' => $subtotal,
                    'used_date' => $request->used_date,
                    'notes' => $request->notes,
                ]);

                StockLedger::create([
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'type' => 'out',
                    'qty' => $request->qty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockBefore - $request->qty,
                    'reference_type' => ProjectMaterial::class,
                    'reference_id' => $material->id,
                    'description' => "Realisasi Material Proyek: {$lockedProject->name}",
                ]);
            });

            return back()->with('success', 'Penggunaan material proyek berhasil dicatat dan stok otomatis terpotong.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function returnMaterial(Request $request, Project $project)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty' => 'required|integer|min:1',
            'used_date' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($request, $project) {
                $lockedProject = Project::lockForUpdate()->findOrFail($project->id);
                if (in_array($lockedProject->status, ['completed', 'cancelled'], true)) {
                    throw new \RuntimeException('Proyek berstatus Selesai/Dibatalkan tidak dapat memproses retur material.');
                }

                $product = Product::lockForUpdate()->findOrFail($request->product_id);
                $netTaken = (int) ProjectMaterial::where('project_id', $lockedProject->id)
                    ->where('product_id', $product->id)
                    ->sum('qty');

                if ($netTaken < $request->qty) {
                    throw new \RuntimeException("Jumlah retur melebihi total material terpakai pada proyek ini ({$netTaken} {$product->unit}).");
                }

                $lastPrice = (float) (ProjectMaterial::where('project_id', $lockedProject->id)
                    ->where('product_id', $product->id)
                    ->where('qty', '>', 0)
                    ->latest('id')
                    ->value('unit_price') ?? $product->selling_price);

                $returnQty = (int) $request->qty;
                $material = ProjectMaterial::create([
                    'project_id' => $lockedProject->id,
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'qty' => -$returnQty,
                    'unit_price' => $lastPrice,
                    'subtotal' => -($returnQty * $lastPrice),
                    'used_date' => $request->used_date,
                    'notes' => 'Retur Sisa Material' . ($request->notes ? ': ' . $request->notes : ''),
                ]);

                $stockBefore = $product->current_stock;
                StockLedger::create([
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'type' => 'in',
                    'qty' => $returnQty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockBefore + $returnQty,
                    'reference_type' => ProjectMaterial::class,
                    'reference_id' => $material->id,
                    'description' => "Retur Sisa Material Proyek: {$lockedProject->name}",
                ]);
            });

            return back()->with('success', 'Retur sisa material proyek berhasil dicatat dan stok toko kembali bertambah.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function edit(Project $project)
    {
        $customers = Customer::where('is_active', true)
            ->orderByRaw("CASE WHEN type = 'kontraktor' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();
        return view('project.projects.form', compact('project', 'customers'));
    }

    public function update(Request $request, Project $project)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'name' => 'required|string|max:255',
            'budget' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:active,completed,cancelled',
        ]);

        $project->update([
            'customer_id' => $request->filled('customer_id') ? $request->customer_id : null,
            'name' => $request->name,
            'budget' => $request->budget,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'status' => $request->status,
        ]);

        return redirect()->route('project.projects.index')->with('success', 'Proyek berhasil diperbarui.');
    }

    public function destroy(Project $project)
    {
        $project->delete();
        return redirect()->route('project.projects.index')->with('success', 'Proyek berhasil dihapus.');
    }

    public function storeLoan(Request $request, Project $project)
    {
        $request->validate([
            'worker_name' => 'required|string|max:255',
            'loan_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'wallet_id' => 'nullable|exists:wallets,id',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($request, $project) {
                $lockedProject = Project::lockForUpdate()->findOrFail($project->id);
                $amount = (float) $request->amount;
                $walletId = $request->wallet_id ?: \App\Models\Wallet::where('type', 'cash')->where('is_active', true)->value('id');

                if ($walletId) {
                    \App\Models\Wallet::lockAndEnsureSufficientBalance((int) $walletId, $amount);
                }

                $loan = \App\Models\ProjectLoan::create([
                    'project_id' => $lockedProject->id,
                    'user_id' => auth()->id(),
                    'worker_name' => trim($request->worker_name),
                    'loan_date' => $request->loan_date,
                    'amount' => $amount,
                    'paid_amount' => 0,
                    'wallet_id' => $walletId,
                    'status' => 'unpaid',
                    'notes' => $request->notes,
                ]);

                if ($walletId) {
                    \App\Models\CashLedger::create([
                        'wallet_id' => $walletId,
                        'user_id' => auth()->id(),
                        'type' => 'out',
                        'amount' => $amount,
                        'date' => $request->loan_date,
                        'category' => 'Kasbon Tukang Proyek',
                        'description' => "Kasbon {$loan->worker_name} ({$lockedProject->name})",
                        'reference_type' => \App\Models\ProjectLoan::class,
                        'reference_id' => $loan->id,
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with('success', 'Kasbon tukang proyek berhasil dicatat.');
    }

    public function payLoan(Request $request, \App\Models\ProjectLoan $loan)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'wallet_id' => 'nullable|exists:wallets,id',
        ]);

        try {
            DB::transaction(function () use ($request, $loan) {
                $lockedLoan = \App\Models\ProjectLoan::with('project')->lockForUpdate()->findOrFail($loan->id);
                $remaining = max(0, (float) $lockedLoan->amount - (float) $lockedLoan->paid_amount);
                if ($remaining <= 0) {
                    throw new \RuntimeException('Kasbon tukang ini sudah lunas.');
                }

                $payAmount = (float) $request->amount;
                if ($payAmount > $remaining + 0.01) {
                    throw new \RuntimeException('Nominal pelunasan melebihi sisa kasbon (Rp ' . number_format($remaining, 0, ',', '.') . ').');
                }

                $newPaid = (float) $lockedLoan->paid_amount + $payAmount;
                $newStatus = $newPaid >= ((float) $lockedLoan->amount - 0.01) ? 'paid' : 'partial';

                $lockedLoan->update([
                    'paid_amount' => $newPaid,
                    'status' => $newStatus,
                ]);

                $walletId = $request->wallet_id ?: $lockedLoan->wallet_id ?: \App\Models\Wallet::where('type', 'cash')->where('is_active', true)->value('id');
                if ($walletId) {
                    \App\Models\CashLedger::create([
                        'wallet_id' => $walletId,
                        'user_id' => auth()->id(),
                        'type' => 'in',
                        'amount' => $payAmount,
                        'date' => $request->payment_date,
                        'category' => 'Pelunasan Kasbon Tukang',
                        'description' => "Cicilan/Lunas Kasbon {$lockedLoan->worker_name} ({$lockedLoan->project->name})",
                        'reference_type' => \App\Models\ProjectLoan::class,
                        'reference_id' => $lockedLoan->id,
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pembayaran kasbon tukang berhasil dicatat.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,xlsm,csv,txt|max:25600',
        ]);

        try {
            @set_time_limit(180);
            $importer = new ProjectsImport();
            $ext = strtolower($request->file('file')->getClientOriginalExtension());

            DB::transaction(function () use ($importer, $request, $ext) {
                $importer->import($request->file('file')->getRealPath(), $ext);
            });

            if ($importer->createdCount === 0 && $importer->updatedCount === 0) {
                return back()->with('error', 'Tidak ada data proyek yang terbaca. Pastikan sheet MASTER memiliki kolom NAMA / SUMBER / DEPO.');
            }

            return back()->with('success', "Import proyek selesai: {$importer->createdCount} proyek baru, {$importer->updatedCount} diperbarui.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengimport Excel proyek: ' . $e->getMessage());
        }
    }
}
