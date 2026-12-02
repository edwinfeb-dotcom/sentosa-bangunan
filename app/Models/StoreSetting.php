<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class StoreSetting extends Model
{
    public const DEFAULT_ADDRESS = 'Jl. Raya Km 6, Desa Amboyo Inti, Kecamatan Ngabang, Kabupaten Landak, Kalimantan Barat 79357';

    protected $fillable = [
        'store_name',
        'store_address',
        'store_phone',
        'bank_transfer_note',
        'show_customer_accounts',
        'qris_image',
        'qris_label',
        'qris_wallet_id',
        'thermal_enabled',
        'thermal_print_mode',
        'thermal_paper_width',
        'thermal_printer_target',
        'thermal_baud_rate',
        'thermal_auto_print',
        'thermal_open_drawer',
        'thermal_footer_note',
    ];

    protected $casts = [
        'show_customer_accounts' => 'boolean',
        'qris_wallet_id' => 'integer',
        'thermal_enabled' => 'boolean',
        'thermal_paper_width' => 'integer',
        'thermal_baud_rate' => 'integer',
        'thermal_auto_print' => 'boolean',
        'thermal_open_drawer' => 'boolean',
    ];

    public static function current(): self
    {
        if (!Schema::hasTable('store_settings')) {
            return new self([
                'store_name' => 'Sentosa Bangunan',
                'store_address' => self::DEFAULT_ADDRESS,
                'show_customer_accounts' => true,
            ]);
        }

        return self::first() ?? self::create([
            'store_name' => 'Sentosa Bangunan',
            'store_address' => self::DEFAULT_ADDRESS,
            'show_customer_accounts' => true,
        ]);
    }

    public function resolveWalletId(string $method, ?int $explicitWalletId = null): ?int
    {
        if ($explicitWalletId) {
            return $explicitWalletId;
        }

        if ($method === 'qris') {
            if ($this->qris_wallet_id) {
                $configured = Wallet::where('id', $this->qris_wallet_id)->where('is_active', true)->value('id');
                if ($configured) {
                    return (int) $configured;
                }
            }

            $ewalletId = Wallet::where('type', 'ewallet')->where('is_active', true)->value('id');
            if ($ewalletId) {
                return (int) $ewalletId;
            }

            $bankId = Wallet::where('type', 'bank')->where('is_active', true)->value('id');
            return $bankId ? (int) $bankId : null;
        }

        $walletType = $method === 'transfer' ? 'bank' : 'cash';
        $id = Wallet::where('type', $walletType)->where('is_active', true)->value('id');

        return $id ? (int) $id : null;
    }
}
