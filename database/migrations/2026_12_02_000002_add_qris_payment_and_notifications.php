<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE payments MODIFY COLUMN method ENUM('cash','transfer','debt','employee_debt','deposit','customer_debt','qris') NOT NULL");
            DB::statement("ALTER TABLE public_orders MODIFY COLUMN payment_method ENUM('cash','transfer','qris') NOT NULL");
        }

        Schema::table('public_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('public_orders', 'payment_status')) {
                $table->string('payment_status', 30)->default('unpaid')->after('payment_method');
            }
            if (!Schema::hasColumn('public_orders', 'payment_proof_path')) {
                $table->string('payment_proof_path')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('public_orders', 'paid_notified_at')) {
                $table->timestamp('paid_notified_at')->nullable()->after('payment_proof_path');
            }
            if (!Schema::hasColumn('public_orders', 'payment_verified_at')) {
                $table->timestamp('payment_verified_at')->nullable()->after('paid_notified_at');
            }
        });

        Schema::table('store_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('store_settings', 'qris_image')) {
                $table->string('qris_image')->nullable()->after('show_customer_accounts');
            }
            if (!Schema::hasColumn('store_settings', 'qris_label')) {
                $table->string('qris_label')->nullable()->after('qris_image');
            }
            if (!Schema::hasColumn('store_settings', 'qris_wallet_id')) {
                $table->unsignedBigInteger('qris_wallet_id')->nullable()->after('qris_label');
            }
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $cols = array_filter(['qris_image', 'qris_label', 'qris_wallet_id'], fn ($c) => Schema::hasColumn('store_settings', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('public_orders', function (Blueprint $table) {
            $cols = array_filter(['payment_status', 'payment_proof_path', 'paid_notified_at', 'payment_verified_at'], fn ($c) => Schema::hasColumn('public_orders', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE payments MODIFY COLUMN method ENUM('cash','transfer','debt','employee_debt','deposit','customer_debt') NOT NULL");
            DB::statement("ALTER TABLE public_orders MODIFY COLUMN payment_method ENUM('cash','transfer') NOT NULL");
        }
    }
};
