<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class EmployeeDebt extends Model
{
    protected $fillable = ['user_id', 'sale_id', 'payroll_id', 'amount', 'status', 'notes'];
    public function user() { return $this->belongsTo(User::class); }
    public function payroll() { return $this->belongsTo(Payroll::class); }
}