<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['sale_id', 'wallet_id', 'method', 'amount'];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public static function methodLabel(?string $method): string
    {
        return match ($method) {
            'cash' => 'Tunai (Cash)',
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            'deposit' => 'Potong Saldo Deposit',
            'customer_debt' => 'Bon / Piutang Pelanggan',
            'employee_debt' => 'Potong Gaji Karyawan',
            default => ucfirst((string) $method),
        };
    }
}
