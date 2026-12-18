<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'invoice_number', 'idempotency_key', 'cash_session_id', 'user_id',
        'customer_id', 'customer_name', 'project_id', 'project_sub_activity', 'delivery_status',
        'total_amount', 'discount_amount', 'manual_discount', 'discount_note', 'status',
    ];

    public function items() { return $this->hasMany(SaleItem::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function cashier() { return $this->belongsTo(User::class, 'user_id'); }
    public function project() { return $this->belongsTo(Project::class); }

    public function deliveryStatusLabel(): string
    {
        return match ($this->delivery_status ?? 'bawa_semua') {
            'bawa_sebagian' => 'Bawa Sebagian',
            'titip_semua' => 'Titip Semua',
            'antar_semua' => 'Antar Semua',
            default => 'Bawa Semua',
        };
    }
}