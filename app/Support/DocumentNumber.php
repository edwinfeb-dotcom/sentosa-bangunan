<?php

namespace App\Support;

use Illuminate\Support\Str;

class DocumentNumber
{
    /**
     * Generate the next unique daily sequential code (e.g. INV-20261203-0001).
     */
    public static function nextDailyCode(string $modelClass, string $column, string $prefix, int $pad = 4): string
    {
        $likePrefix = $prefix . '-' . date('Ymd') . '-';
        $latest = $modelClass::query()
            ->where($column, 'like', $likePrefix . '%')
            ->orderByDesc('id')
            ->value($column);

        $seq = 1;
        if (is_string($latest) && preg_match('/-(\d+)$/', $latest, $matches)) {
            $seq = ((int) $matches[1]) + 1;
        } else {
            $seq = $modelClass::query()->where($column, 'like', $likePrefix . '%')->count() + 1;
        }

        do {
            $candidate = $likePrefix . str_pad((string) $seq, $pad, '0', STR_PAD_LEFT);
            $exists = $modelClass::query()->where($column, $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Generate a unique daily random code (e.g. PUB-20261203-A1B2).
     */
    public static function nextUniqueRandomCode(string $modelClass, string $column, string $prefix, int $randomLength = 4): string
    {
        $base = $prefix . '-' . date('Ymd') . '-';

        do {
            $candidate = $base . strtoupper(Str::random($randomLength));
        } while ($modelClass::query()->where($column, $candidate)->exists());

        return $candidate;
    }
}
