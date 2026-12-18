<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetChecklist extends Model
{
    protected $fillable = [
        'asset_id', 'user_id', 'check_date', 'condition_result', 'notes', 'next_check_date',
    ];

    protected $casts = [
        'check_date' => 'date',
        'next_check_date' => 'date',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
