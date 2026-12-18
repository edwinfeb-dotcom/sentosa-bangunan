<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyReport extends Model
{
    protected $fillable = ['user_id', 'date', 'verification_code', 'status', 'report_data', 'verified_by', 'verified_at'];

    protected $casts = [
        'report_data' => 'array', // Otomatis convert JSON ke Array
        'verified_at' => 'datetime',
         'date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Aturan bagian Form Laporan Harian per role ('required', 'optional', atau false).
     *
     * @return array<string, string|false>
     */
    public static function sectionRulesForRole(?string $role): array
    {
        return match ($role) {
            'karyawan' => [
                'piket' => 'required',
                'kasir' => false,
                'barang_datang' => false,
                'cek_aset' => false,
                'absensi' => false,
                'foto' => 'optional',
                'ceklis_sore' => 'required',
            ],
            'kasir' => [
                'piket' => 'optional',
                'kasir' => 'required',
                'barang_datang' => false,
                'cek_aset' => 'optional',
                'absensi' => false,
                'foto' => 'optional',
                'ceklis_sore' => 'required',
            ],
            'gudang' => [
                'piket' => 'required',
                'kasir' => false,
                'barang_datang' => 'required',
                'cek_aset' => 'required',
                'absensi' => false,
                'foto' => 'optional',
                'ceklis_sore' => 'required',
            ],
            'driver' => [
                'piket' => false,
                'kasir' => false,
                'barang_datang' => false,
                'cek_aset' => 'required',
                'absensi' => 'required',
                'foto' => 'optional',
                'ceklis_sore' => false,
            ],
            'super_admin' => [
                'piket' => 'required',
                'kasir' => false,
                'barang_datang' => 'required',
                'cek_aset' => 'required',
                'absensi' => 'required',
                'foto' => 'optional',
                'ceklis_sore' => 'required',
            ],
            default => [
                'piket' => 'required',
                'kasir' => 'required',
                'barang_datang' => 'required',
                'cek_aset' => 'required',
                'absensi' => 'required',
                'foto' => 'optional',
                'ceklis_sore' => 'required',
            ],
        };
    }

    public static function canViewCashFigures(?string $role): bool
    {
        return in_array($role, ['owner', 'admin', 'kasir'], true);
    }

    public static function canViewAllReports(?string $role): bool
    {
        return in_array($role, ['owner', 'admin', 'super_admin'], true);
    }

    public static function roleDisplayName(?string $role): string
    {
        return match ($role) {
            'owner' => 'Owner',
            'admin' => 'Kepala Toko',
            'super_admin' => 'Super Admin',
            'kasir' => 'Kasir',
            'gudang' => 'Gudang',
            'driver' => 'Driver',
            'karyawan' => 'Karyawan',
            default => ucfirst((string) $role),
        };
    }

    /**
     * Kode otorisasi edit laporan harian 6 digit yang berlaku untuk tanggal tertentu (khas kontrol Owner).
     */
    public static function dailyEditAuthCode(?string $date = null): string
    {
        $targetDate = $date ?: date('Y-m-d');
        $hash = hash_hmac('sha256', 'sb-daily-edit:' . $targetDate, (string) config('app.key'));
        $numeric = abs((int) hexdec(substr($hash, 0, 8)));

        return str_pad((string) ($numeric % 1000000), 6, '0', STR_PAD_LEFT);
    }
}