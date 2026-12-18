<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_active', 'name'], 'idx_products_active_name');
            $table->index(['is_active', 'category_id'], 'idx_products_active_category');
        });

        Schema::table('stock_ledgers', function (Blueprint $table) {
            $table->index(['product_id', 'type'], 'idx_stock_ledgers_product_type');
        });

        Schema::table('cash_ledgers', function (Blueprint $table) {
            $table->index(['wallet_id', 'type'], 'idx_cash_ledgers_wallet_type');
            $table->index(['date', 'type'], 'idx_cash_ledgers_date_type');
            $table->index(['reference_type', 'reference_id', 'type'], 'idx_cash_ledgers_ref_type');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_sales_status_created');
            $table->index(['cash_session_id', 'status'], 'idx_sales_session_status');
        });

        Schema::table('public_orders', function (Blueprint $table) {
            $table->index(['payment_status', 'status'], 'idx_public_orders_pay_status');
            $table->index(['status', 'created_at'], 'idx_public_orders_status_created');
        });

        Schema::table('employee_debts', function (Blueprint $table) {
            $table->index(['user_id', 'status'], 'idx_employee_debts_user_status');
        });
    }

    public function down(): void
    {
        Schema::table('employee_debts', function (Blueprint $table) {
            $table->dropIndex('idx_employee_debts_user_status');
        });

        Schema::table('public_orders', function (Blueprint $table) {
            $table->dropIndex('idx_public_orders_pay_status');
            $table->dropIndex('idx_public_orders_status_created');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('idx_sales_status_created');
            $table->dropIndex('idx_sales_session_status');
        });

        Schema::table('cash_ledgers', function (Blueprint $table) {
            $table->dropIndex('idx_cash_ledgers_wallet_type');
            $table->dropIndex('idx_cash_ledgers_date_type');
            $table->dropIndex('idx_cash_ledgers_ref_type');
        });

        Schema::table('stock_ledgers', function (Blueprint $table) {
            $table->dropIndex('idx_stock_ledgers_product_type');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_active_name');
            $table->dropIndex('idx_products_active_category');
        });
    }
};
