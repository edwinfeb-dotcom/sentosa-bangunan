<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MenuRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccessController extends Controller
{
    private const ALL_STAFF_ROLES = ['owner', 'admin', 'super_admin', 'kasir', 'gudang', 'driver', 'karyawan'];

    public function index()
    {
        $actor = auth()->user();
        $isOwner = $actor->role === 'owner';

        $query = User::where('role', '!=', 'pelanggan')->orderBy('role')->orderBy('name');
        if (!$isOwner) {
            $query->whereIn('role', MenuRegistry::SUPER_ADMIN_MANAGED_ROLES);
        }

        $users = $query->paginate(12);
        $assignableMenus = MenuRegistry::assignableDefinitionsForActor($actor);
        $allowedRolesForActor = $isOwner ? self::ALL_STAFF_ROLES : MenuRegistry::SUPER_ADMIN_MANAGED_ROLES;

        return view('setting.access.index', compact(
            'users',
            'assignableMenus',
            'allowedRolesForActor',
            'isOwner'
        ));
    }

    public function store(Request $request)
    {
        $actor = auth()->user();
        $isOwner = $actor->role === 'owner';

        if (!$isOwner && !in_array((string) $request->input('role'), MenuRegistry::SUPER_ADMIN_MANAGED_ROLES, true)) {
            abort(403, 'Super Admin hanya dapat membuat akun staf operasional (Kasir, Gudang, Driver, Karyawan).');
        }

        $allowedRolesList = implode(',', $isOwner ? self::ALL_STAFF_ROLES : MenuRegistry::SUPER_ADMIN_MANAGED_ROLES);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:' . $allowedRolesList,
            'password' => 'required|string|min:4',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'password' => Hash::make($request->password),
            'employee_status' => 'aktif',
            'daily_salary' => 100000,
        ]);

        return redirect()->route('setting.access.index')->with('success', 'Akun ' . $request->name . ' (' . User::roleLabel($request->role) . ') berhasil dibuat.');
    }

    public function update(Request $request, User $user)
    {
        $this->guardTargetUser($user);

        $actor = auth()->user();
        $isOwner = $actor->role === 'owner';

        if (!$isOwner && !in_array((string) $request->input('role'), MenuRegistry::SUPER_ADMIN_MANAGED_ROLES, true)) {
            abort(403, 'Super Admin tidak diizinkan menetapkan role Owner, Kepala Toko, atau Super Admin.');
        }

        $allowedRolesList = implode(',', $isOwner ? self::ALL_STAFF_ROLES : MenuRegistry::SUPER_ADMIN_MANAGED_ROLES);

        $request->validate([
            'role' => 'required|in:' . $allowedRolesList,
            'password' => 'nullable|min:4',
        ]);

        if ($user->id === auth()->id() && $request->role !== $user->role) {
            return back()->with('error', 'Anda tidak dapat menurunkan atau mengubah peran akun Anda sendiri yang sedang login.');
        }

        $data = ['role' => $request->role];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('setting.access.index')->with('success', 'Akses dan sandi untuk ' . $user->name . ' berhasil diperbarui.');
    }

    public function updateMenus(Request $request, User $user)
    {
        $this->guardTargetUser($user);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat membatasi daftar menu akun Anda sendiri.');
        }

        if ($request->boolean('reset_default')) {
            $user->update(['allowed_menus' => null]);

            return redirect()->route('setting.access.index')->with('success', 'Hak akses menu ' . $user->name . ' dikembalikan ke bawaan role.');
        }

        $actor = auth()->user();
        $assignableKeys = array_keys(MenuRegistry::assignableDefinitionsForActor($actor));
        $submitted = array_values(array_unique(array_filter((array) $request->input('menus', []))));

        foreach ($submitted as $key) {
            if (!in_array($key, $assignableKeys, true)) {
                abort(403, 'Anda tidak diizinkan memberikan akses menu: ' . $key);
            }
        }

        $request->validate([
            'menus' => 'nullable|array',
            'menus.*' => 'string|in:' . implode(',', array_keys(MenuRegistry::definitions())),
        ]);

        $user->update(['allowed_menus' => $submitted]);

        return redirect()->route('setting.access.index')->with(
            'success',
            'Daftar menu untuk ' . $user->name . ' diperbarui (' . count($submitted) . ' menu aktif).'
        );
    }

    public function toggleStatus(User $user)
    {
        $this->guardTargetUser($user);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang login.');
        }

        $next = $user->employee_status === 'nonaktif' ? 'aktif' : 'nonaktif';
        $user->update(['employee_status' => $next]);

        return back()->with('success', 'Status login ' . $user->name . ' diubah menjadi: ' . strtoupper($next) . '.');
    }

    private function guardTargetUser(User $target): void
    {
        if ($target->role === 'pelanggan') {
            abort(404);
        }

        $actor = auth()->user();
        if ($actor->role !== 'owner' && !in_array($target->role, MenuRegistry::SUPER_ADMIN_MANAGED_ROLES, true)) {
            abort(403, 'Super Admin hanya dapat mengatur akses akun staf operasional (Kasir, Gudang, Driver, Karyawan).');
        }
    }
}
