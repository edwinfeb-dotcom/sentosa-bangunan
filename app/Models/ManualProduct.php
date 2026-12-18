<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ManualProduct extends Model
{
    protected $fillable = ['name', 'unit', 'default_price', 'notes', 'is_active'];

    protected $casts = [
        'default_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
