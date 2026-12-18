<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index(Request $request)
    {
        $query = Unit::orderBy('name');
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('symbol', 'like', "%{$s}%"));
        }

        $units = $query->paginate(15)->withQueryString();
        $usageCounts = Product::selectRaw('LOWER(unit) as unit_key, COUNT(*) as total')
            ->groupBy('unit_key')
            ->pluck('total', 'unit_key');

        return view('master.units.index', compact('units', 'usageCounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:60|unique:units,name',
            'symbol' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:255',
        ]);

        Unit::create([
            'name' => trim($request->name),
            'symbol' => $request->filled('symbol') ? trim((string) $request->symbol) : null,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Satuan barang berhasil ditambahkan.');
    }

    public function update(Request $request, Unit $unit)
    {
        $request->validate([
            'name' => 'required|string|max:60|unique:units,name,' . $unit->id,
            'symbol' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:255',
        ]);

        $unit->update([
            'name' => trim($request->name),
            'symbol' => $request->filled('symbol') ? trim((string) $request->symbol) : null,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Data satuan berhasil diperbarui.');
    }

    public function destroy(Unit $unit)
    {
        $inUse = Product::whereRaw('LOWER(unit) = ?', [strtolower($unit->name)])->exists();
        if ($inUse) {
            return back()->with('error', "Satuan '{$unit->name}' masih dipakai oleh data produk sehingga tidak dapat dihapus.");
        }

        $unit->delete();
        return back()->with('success', 'Satuan berhasil dihapus.');
    }
}
