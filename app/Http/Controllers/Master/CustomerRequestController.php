<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerRequest;
use Illuminate\Http\Request;

class CustomerRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = CustomerRequest::with(['customer', 'user'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('item_name', 'like', "%{$s}%")
                ->orWhere('customer_name', 'like', "%{$s}%")
                ->orWhere('phone', 'like', "%{$s}%"));
        }

        $requests = $query->paginate(12)->withQueryString();
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone']);
        $openCount = CustomerRequest::where('status', 'open')->count();

        return view('master.customer_requests.index', compact('requests', 'customers', 'openCount'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'required_without:customer_id|nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'item_name' => 'required|string|max:255',
            'qty' => 'required|integer|min:1',
            'unit' => 'nullable|string|max:50',
            'estimated_budget' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        $customerName = trim((string) ($request->customer_name ?? ''));
        $phone = $request->phone;
        if ($request->filled('customer_id')) {
            $cust = Customer::find($request->customer_id);
            if ($cust) {
                $customerName = $customerName !== '' ? $customerName : $cust->name;
                $phone = $phone ?: $cust->phone;
            }
        }

        CustomerRequest::create([
            'user_id' => auth()->id(),
            'customer_id' => $request->customer_id,
            'customer_name' => $customerName !== '' ? $customerName : 'Pelanggan Umum',
            'phone' => $phone,
            'item_name' => $request->item_name,
            'qty' => $request->qty,
            'unit' => $request->unit ?: 'Pcs',
            'estimated_budget' => $request->filled('estimated_budget') ? $request->estimated_budget : null,
            'notes' => $request->notes,
            'status' => 'open',
        ]);

        return back()->with('success', 'Permintaan barang pelanggan berhasil dicatat.');
    }

    public function updateStatus(Request $request, CustomerRequest $customerRequest)
    {
        $request->validate([
            'status' => 'required|in:open,ordered,fulfilled,cancelled',
        ]);

        $customerRequest->update(['status' => $request->status]);

        return back()->with('success', 'Status permintaan pelanggan diperbarui.');
    }

    public function destroy(CustomerRequest $customerRequest)
    {
        $customerRequest->delete();
        return back()->with('success', 'Catatan permintaan pelanggan berhasil dihapus.');
    }
}
