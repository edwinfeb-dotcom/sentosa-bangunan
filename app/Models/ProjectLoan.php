<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectLoan extends Model
{
    protected $fillable = [
        'project_id', 'user_id', 'worker_name', 'loan_date',
        'amount', 'paid_amount', 'wallet_id', 'status', 'notes',
    ];

    protected $casts = [
        'loan_date' => 'date',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(0, (float) $this->amount - (float) $this->paid_amount);
    }
}
