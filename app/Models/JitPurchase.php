<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JitPurchase extends Model
{
    protected $fillable = [
        'code', 'user_id', 'supplier_id', 'supplier_name', 'item_name',
        'qty', 'unit', 'unit_price', 'total_amount', 'wallet_id',
        'purchase_date', 'status', 'notes',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'purchase_date' => 'date',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
