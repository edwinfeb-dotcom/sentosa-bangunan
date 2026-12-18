<?php

namespace App\Http\Middleware;

use App\Support\MenuRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();
        $userRole = $user ? strtolower(trim((string) $user->role)) : '';
        $allowedRoles = array_map(fn ($r) => strtolower(trim((string) $r)), $roles);

        if (!$user) {
            abort(403, 'Akses ditolak. Silakan login terlebih dahulu.');
        }

        // Pembeli online tidak pernah diizinkan mengakses rute staf ERP
        if ($userRole === 'pelanggan' && !in_array('pelanggan', $allowedRoles, true)) {
            abort(403, 'Akses ditolak. Role Anda tidak memiliki izin.');
        }

        $routeName = $request->route()?->getName();
        $menuKey = MenuRegistry::menuKeyForRoute($routeName);

        // Jika akun memakai daftar menu kustom (allowed_menus != null), cek otorisasi granular
        if (is_array($user->allowed_menus) && $menuKey !== null) {
            if (!MenuRegistry::userCanAccessMenu($user, $menuKey)) {
                abort(403, 'Akses menu ini belum diaktifkan untuk akun Anda.');
            }

            // Kunci sub-aksi sensitif agar tetap hanya untuk Owner / Kepala Toko
            if (in_array($routeName, MenuRegistry::OWNER_ADMIN_ONLY_ROUTES, true)
                && !in_array($userRole, ['owner', 'admin'], true)
            ) {
                abort(403, 'Akses ditolak. Fitur ini khusus Owner atau Kepala Toko.');
            }

            // Menu Akses & Sandi hanya boleh dibuka Owner & Super Admin (dengan batas di AccessController)
            if ($menuKey === 'access_control' && !in_array($userRole, ['owner', 'super_admin'], true)) {
                abort(403, 'Akses ditolak. Role Anda tidak memiliki izin.');
            }

            return $next($request);
        }

        // Periksa batas Super Admin walau route membuka role lain
        if ($userRole === 'super_admin' && $menuKey !== null && $menuKey !== 'access_control') {
            $defs = MenuRegistry::definitions();
            if (isset($defs[$menuKey]) && !$defs[$menuKey]['assignable_by_super_admin']) {
                abort(403, 'Akses ditolak. Role Super Admin dibatasi dari fitur keuangan dan pengaturan toko.');
            }
        }

        if (!in_array($userRole, $allowedRoles, true)) {
            abort(403, 'Akses ditolak. Role Anda tidak memiliki izin.');
        }

        return $next($request);
    }
}
