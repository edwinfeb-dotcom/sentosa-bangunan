<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Pusat definisi hak akses menu per modul & proteksi batas Super Admin vs Owner (Opsi 1).
 *
 * Jika kolom users.allowed_menus bernilai null, user mengikuti daftar menu standar per role-nya.
 * Jika sudah dikustomisasi lewat halaman Akses & Sandi, menu di sidebar, Ctrl+K, tab cepat,
 * dan middleware EnsureRole merujuk ke daftar allowed_menus tersebut.
 */
class MenuRegistry
{
    /** Role staf operasional yang boleh diatur akun & menunya oleh Super Admin */
    public const SUPER_ADMIN_MANAGED_ROLES = ['kasir', 'gudang', 'driver', 'karyawan'];

    /** Sub-route sensitif yang tetap butuh role Owner / Kepala Toko walau modulnya dibuka */
    public const OWNER_ADMIN_ONLY_ROUTES = [
        'daily-reports.verify',
        'daily-reports.export',
        'project.projects.payments.store',
        'project.projects.loans.store',
        'project.projects.loans.pay',
    ];

    /**
     * Daftar definisi seluruh menu sistem.
     *
     * @return array<string, array{
     *     label: string,
     *     description: string,
     *     group: 'operasional'|'keuangan_owner',
     *     assignable_by_super_admin: bool,
     *     default_roles: array<int, string>,
     *     route_patterns: array<int, string>
     * }>
     */
    public static function definitions(): array
    {
        return [
            'dashboard' => [
                'label' => '1. Dashboard Utama',
                'description' => 'Ringkasan aktivitas harian sesuai peran akun.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin', 'kasir', 'gudang', 'driver'],
                'route_patterns' => ['dashboard'],
            ],
            'daily_reports' => [
                'label' => '2. Laporan Harian & Verifikasi',
                'description' => 'Isi dan lihat laporan operasional harian toko.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin', 'kasir', 'gudang', 'driver', 'karyawan'],
                'route_patterns' => ['daily-reports.*'],
            ],
            'pos' => [
                'label' => '3. Kasir (POS) & Barang Manual',
                'description' => 'Buka/tutup shift kasir, transaksi POS, nota, dan barang manual.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin', 'kasir'],
                'route_patterns' => ['pos.*'],
            ],
            'agent_transactions' => [
                'label' => '4. Layanan Agen Bank',
                'description' => 'Catat tarik tunai, transfer, topup, dan cetak bukti nasabah.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'kasir'],
                'route_patterns' => ['finance.agent-transactions.*'],
            ],
            'public_orders' => [
                'label' => '5. Pesanan Online & QR Katalog',
                'description' => 'Proses pesanan pembeli dari katalog publik dan poster QR.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin', 'kasir', 'gudang'],
                'route_patterns' => ['public-orders.*', 'catalog.qr'],
            ],
            'products' => [
                'label' => '6. Produk, Kategori, Satuan & Barcode',
                'description' => 'Kelola daftar produk, barcode stiker, kategori, dan multi-satuan.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin', 'kasir', 'gudang'],
                'route_patterns' => ['master.products.*', 'master.categories.*', 'master.units.*'],
            ],
            'inventory' => [
                'label' => '7. Stok, Opname, PO, JIT & Supplier',
                'description' => 'Purchase Order, JIT Titip Beli, Nota Supplier, Retur, Kartu Stok & Opname.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin', 'kasir', 'gudang'],
                'route_patterns' => ['inventory.*', 'master.suppliers.*'],
            ],
            'customers' => [
                'label' => '8. Pelanggan, Permintaan & Pembeli Online',
                'description' => 'Data pelanggan, poin, deposit/bon pelanggan, dan permintaan barang.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin', 'kasir', 'gudang'],
                'route_patterns' => ['master.customers.*', 'master.customer-requests.*', 'master.online-users.*'],
            ],
            'projects' => [
                'label' => '9. Proyek & Material',
                'description' => 'Pantau proyek pembangunan dan pemakaian material per sub-kegiatan.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin'],
                'route_patterns' => ['project.*'],
            ],
            'fleet_assets' => [
                'label' => '10. Armada, Pengiriman & Register Aset',
                'description' => 'Jadwal kirim driver, surat jalan, daftar armada, tarif ongkir, dan aset.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin', 'gudang', 'driver'],
                'route_patterns' => ['fleet.*'],
            ],
            'attendance' => [
                'label' => '11. Absensi & Scan QR',
                'description' => 'Clock in/out pribadi, scan QR absensi, serta kiosk absensi.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin', 'kasir', 'gudang', 'driver', 'karyawan'],
                'route_patterns' => [
                    'hr.attendance.index',
                    'hr.attendance.clock-in',
                    'hr.attendance.clock-out',
                    'hr.attendance.scan-qr',
                    'hr.attendance.qr-kiosk',
                    'hr.attendance.qr-refresh',
                    'hr.attendance.mark-status',
                    'hr.attendance.sync-alpha',
                ],
            ],
            'employees' => [
                'label' => '12. Management Karyawan',
                'description' => 'Direktori biodata staf dan status kepegawaian (tanpa slip gaji).',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin'],
                'route_patterns' => ['hr.employees.*'],
            ],
            'checklists' => [
                'label' => '13. Form Tugas & Ceklis',
                'description' => 'Atur template tugas harian piket, aset, dan ceklis sore.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin'],
                'route_patterns' => ['setting.checklists.*'],
            ],
            'sales_reports' => [
                'label' => '14. Laporan Penjualan',
                'description' => 'Rekap penjualan produk, kategori, dan metode bayar.',
                'group' => 'operasional',
                'assignable_by_super_admin' => true,
                'default_roles' => ['owner', 'admin', 'super_admin', 'kasir'],
                'route_patterns' => ['reports.sales.*'],
            ],

            // --- GRUP KEUANGAN & KONTROL OWNER (Hanya boleh dikelola Owner, dilarang untuk Super Admin) ---
            'finance_wallets' => [
                'label' => 'Dompet, Buku Kas & Arus Kas',
                'description' => 'Saldo rekening bank/tunai, transfer antar-dompet, buku kas, dan arus kas.',
                'group' => 'keuangan_owner',
                'assignable_by_super_admin' => false,
                'default_roles' => ['owner', 'admin'],
                'route_patterns' => ['finance.wallets.*', 'finance.cash-ledger.*', 'finance.cash-flow.*'],
            ],
            'payroll' => [
                'label' => 'Payroll, Gaji & Export Absensi',
                'description' => 'Nominal gaji pokok/harian, bonus, potongan bon, dan slip gaji karyawan.',
                'group' => 'keuangan_owner',
                'assignable_by_super_admin' => false,
                'default_roles' => ['owner', 'admin'],
                'route_patterns' => ['hr.payroll.*', 'hr.attendance.export-monthly'],
            ],
            'targets_store' => [
                'label' => 'Strategi, Target & Tutup Buku',
                'description' => 'Target omzet bulanan dan penguncian periode tutup buku.',
                'group' => 'keuangan_owner',
                'assignable_by_super_admin' => false,
                'default_roles' => ['owner', 'admin'],
                'route_patterns' => ['setting.targets.*', 'setting.period-locks.*'],
            ],
            'store_backup' => [
                'label' => 'Profil Toko, Thermal & Backup SQL/XLSM',
                'description' => 'Pengaturan rekening toko, printer thermal, backup SQL, dan export XLSM.',
                'group' => 'keuangan_owner',
                'assignable_by_super_admin' => false,
                'default_roles' => ['owner', 'admin'],
                'route_patterns' => ['setting.store.*', 'setting.backup.*'],
            ],
            'access_control' => [
                'label' => 'Akses & Sandi',
                'description' => 'Kelola akun login staf, role, reset sandi, dan hak akses menu.',
                'group' => 'keuangan_owner',
                'assignable_by_super_admin' => false,
                'default_roles' => ['owner', 'super_admin'],
                'route_patterns' => ['setting.access.*'],
            ],
        ];
    }

    /**
     * Daftar menu standar untuk suatu role bila allowed_menus belum dikustomisasi (null).
     *
     * @return array<int, string>
     */
    public static function defaultMenusForRole(?string $role): array
    {
        $role = strtolower(trim((string) $role));
        if ($role === '' || $role === 'pelanggan') {
            return [];
        }

        $keys = [];
        foreach (self::definitions() as $key => $def) {
            if (in_array($role, $def['default_roles'], true)) {
                $keys[] = $key;
            }
        }

        // Khusus kasir tetap punya akses Buku Kas Shift bawaan jika memakai default role
        if ($role === 'kasir' && !in_array('finance_wallets', $keys, true)) {
            $keys[] = 'finance_wallets';
        }

        return $keys;
    }

    /**
     * Kembalikan daftar menu aktif yang benar-benar berlaku untuk user ini.
     *
     * @return array<int, string>
     */
    public static function resolvedMenusForUser(User $user): array
    {
        $role = strtolower(trim((string) $user->role));
        $defs = self::definitions();

        $menus = is_array($user->allowed_menus)
            ? array_values(array_intersect(array_keys($defs), $user->allowed_menus))
            : self::defaultMenusForRole($role);

        // Hard boundary untuk Super Admin: dilarang mengakses modul keuangan rahasia, gaji, target, backup, & profil
        if ($role === 'super_admin') {
            $menus = array_values(array_filter($menus, function (string $key) use ($defs): bool {
                if ($key === 'access_control') {
                    return true;
                }

                return (bool) ($defs[$key]['assignable_by_super_admin'] ?? false);
            }));
        }

        return $menus;
    }

    /**
     * Apakah user memiliki izin membuka suatu kunci menu.
     */
    public static function userCanAccessMenu(User $user, string $menuKey): bool
    {
        $role = strtolower(trim((string) $user->role));
        if ($role === 'pelanggan') {
            return false;
        }

        return in_array($menuKey, self::resolvedMenusForUser($user), true);
    }

    /**
     * Cari kunci menu yang memetakan suatu nama route Laravel.
     */
    public static function menuKeyForRoute(?string $routeName): ?string
    {
        if (!$routeName) {
            return null;
        }

        foreach (self::definitions() as $key => $def) {
            foreach ($def['route_patterns'] as $pattern) {
                if (Str::is($pattern, $routeName)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /**
     * Menu operasional yang diizinkan untuk dicentang oleh aktor tertentu (Owner vs Super Admin).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function assignableDefinitionsForActor(User $actor): array
    {
        $isOwner = strtolower((string) $actor->role) === 'owner';

        return array_filter(
            self::definitions(),
            fn (array $def) => $isOwner || $def['assignable_by_super_admin']
        );
    }
}
