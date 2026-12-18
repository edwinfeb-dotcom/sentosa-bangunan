<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PeriodLock extends Model
{
    protected $fillable = [
        'lock_type',
        'lock_date',
        'month',
        'year',
        'locked_by',
        'reason',
        'is_locked',
    ];

    protected $casts = [
        'lock_date' => 'date',
        'month' => 'integer',
        'year' => 'integer',
        'is_locked' => 'boolean',
    ];

    public function locker()
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    /**
     * Periksa apakah tanggal transaksi/laporan berada pada periode yang dikunci (Tutup Buku).
     */
    public static function activeLockForDate($date): ?self
    {
        if (!Schema::hasTable('period_locks')) {
            return null;
        }

        $parsed = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);

        $daily = self::where('lock_type', 'daily')
            ->where('is_locked', true)
            ->whereDate('lock_date', $parsed->toDateString())
            ->first();

        if ($daily) {
            return $daily;
        }

        return self::where('lock_type', 'monthly')
            ->where('is_locked', true)
            ->where('month', (int) $parsed->month)
            ->where('year', (int) $parsed->year)
            ->first();
    }
}
