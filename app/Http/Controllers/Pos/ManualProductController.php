<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Models\ManualProduct;
use App\Models\SaleItem;
use Illuminate\Http\Request;

class ManualProductController extends Controller
{
    public function index()
    {
        $manualProducts = ManualProduct::orderBy('name')->paginate(12, ['*'], 'preset_page');
        $recentManualSales = SaleItem::with('sale.cashier')
            ->whereNull('product_id')
            ->whereNotNull('manual_name')
            ->latest()
            ->paginate(12, ['*'], 'history_page');

        return view('pos.manual_products.index', compact('manualProducts', 'recentManualSales'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'unit' => 'required|string|max:50',
            'default_price' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        ManualProduct::create([
            'name' => trim($request->name),
            'unit' => trim($request->unit),
            'default_price' => $request->default_price,
            'notes' => $request->notes,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Item barang manual berhasil ditambahkan untuk kasir POS.');
    }

    public function update(Request $request, ManualProduct $manualProduct)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'unit' => 'required|string|max:50',
            'default_price' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $manualProduct->update([
            'name' => trim($request->name),
            'unit' => trim($request->unit),
            'default_price' => $request->default_price,
            'notes' => $request->notes,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Item barang manual berhasil diperbarui.');
    }

    public function destroy(ManualProduct $manualProduct)
    {
        $manualProduct->delete();
        return back()->with('success', 'Item barang manual berhasil dihapus.');
    }
}
