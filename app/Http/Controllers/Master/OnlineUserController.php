<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class OnlineUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::where('role', 'pelanggan')
            ->with('customer:id,name,points,deposit_balance,debt_balance')
            ->withCount('publicOrders')
            ->latest('id');

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        $buyers = $query->paginate(15)->withQueryString();
        $totalBuyers = User::where('role', 'pelanggan')->count();
        $activeBuyers = User::where('role', 'pelanggan')
            ->where(fn ($q) => $q->whereNull('employee_status')->orWhere('employee_status', '!=', 'nonaktif'))
            ->count();

        return view('master.online_users.index', compact('buyers', 'totalBuyers', 'activeBuyers'));
    }

    public function toggleStatus(User $user)
    {
        abort_unless($user->role === 'pelanggan', 404);

        $next = $user->employee_status === 'nonaktif' ? 'aktif' : 'nonaktif';
        $user->update(['employee_status' => $next]);

        return back()->with('success', "Status akun pembeli {$user->name} diubah menjadi: " . strtoupper($next) . '.');
    }

    public function destroy(User $user)
    {
        abort_unless($user->role === 'pelanggan', 404);

        $name = $user->name;
        $user->delete();

        return back()->with('success', "Akun pembeli {$name} berhasil dihapus dari daftar User Pembeli Online.");
    }
}
