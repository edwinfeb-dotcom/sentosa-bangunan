<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentTransaction extends Model
{
    protected $fillable = [
        'code', 'user_id', 'provider', 'service_type', 'customer_name',
        'reference_number', 'wallet_id', 'principal_amount', 'admin_fee',
        'transaction_date', 'notes',
    ];

    protected $casts = [
        'principal_amount' => 'decimal:2',
        'admin_fee' => 'decimal:2',
        'transaction_date' => 'date',
    ];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
