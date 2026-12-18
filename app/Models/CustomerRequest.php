<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerRequest extends Model
{
    protected $fillable = [
        'user_id', 'customer_id', 'customer_name', 'phone',
        'item_name', 'qty', 'unit', 'estimated_budget', 'notes', 'status',
    ];

    protected $casts = [
        'estimated_budget' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
