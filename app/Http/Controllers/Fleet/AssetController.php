<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetChecklist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $assets = Asset::withCount('checklists')->latest()->paginate(12);
        $allAssets = Asset::orderBy('name')->get();
        $checklists = AssetChecklist::with(['asset', 'user'])
            ->latest('check_date')
            ->latest('id')
            ->paginate(12, ['*'], 'checklist_page');

        $summary = [
            'total_acquisition' => $allAssets->sum('purchase_price'),
            'total_accumulated_depreciation' => $allAssets->sum(fn ($a) => $a->accumulated_depreciation),
            'total_book_value' => $allAssets->sum(fn ($a) => $a->book_value),
            'monthly_depreciation' => $allAssets->sum(fn ($a) => $a->monthly_depreciation),
        ];

        $activeTab = $request->get('tab') === 'checklist' ? 'checklist' : 'assets';

        return view('fleet.assets.index', compact('assets', 'allAssets', 'checklists', 'summary', 'activeTab'));
    }

    public function create()
    {
        $seq = Asset::count() + 1;
        $suggestedCode = 'AST-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
        return view('fleet.assets.form', compact('suggestedCode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:assets,code',
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'purchase_date' => 'required|date',
            'purchase_price' => 'required|numeric|min:0',
            'useful_life_years' => 'required|integer|min:1|max:50',
            'residual_value' => 'required|numeric|min:0|lte:purchase_price',
            'condition' => 'required|in:baik,perlu_perbaikan,rusak',
            'notes' => 'nullable|string',
        ]);

        Asset::create($request->all());

        return redirect()->route('fleet.assets.index')->with('success', 'Aset toko berhasil ditambahkan ke register.');
    }

    public function edit(Asset $asset)
    {
        return view('fleet.assets.form', compact('asset'));
    }

    public function update(Request $request, Asset $asset)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:assets,code,' . $asset->id,
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'purchase_date' => 'required|date',
            'purchase_price' => 'required|numeric|min:0',
            'useful_life_years' => 'required|integer|min:1|max:50',
            'residual_value' => 'required|numeric|min:0|lte:purchase_price',
            'condition' => 'required|in:baik,perlu_perbaikan,rusak',
            'notes' => 'nullable|string',
        ]);

        $asset->update($request->all());

        return redirect()->route('fleet.assets.index')->with('success', 'Data aset berhasil diperbarui.');
    }

    public function destroy(Asset $asset)
    {
        $asset->delete();
        return redirect()->route('fleet.assets.index')->with('success', 'Aset berhasil dihapus.');
    }

    public function storeChecklist(Request $request)
    {
        $request->validate([
            'asset_id' => 'required|exists:assets,id',
            'check_date' => 'required|date',
            'condition_result' => 'required|in:baik,perlu_perbaikan,rusak',
            'next_check_date' => 'nullable|date|after_or_equal:check_date',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request) {
            AssetChecklist::create([
                'asset_id' => $request->asset_id,
                'user_id' => auth()->id(),
                'check_date' => $request->check_date,
                'condition_result' => $request->condition_result,
                'next_check_date' => $request->next_check_date,
                'notes' => $request->notes,
            ]);

            Asset::where('id', $request->asset_id)->update([
                'condition' => $request->condition_result,
            ]);
        });

        return redirect()->route('fleet.assets.index', ['tab' => 'checklist'])->with('success', 'Checklist rutin aset berhasil dicatat dan kondisi aset diperbarui.');
    }

    public function destroyChecklist(AssetChecklist $checklist)
    {
        $checklist->delete();
        return redirect()->route('fleet.assets.index', ['tab' => 'checklist'])->with('success', 'Catatan checklist aset berhasil dihapus.');
    }
}
