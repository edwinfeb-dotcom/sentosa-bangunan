<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->boolean('catalog_wa_enabled')->default(true)->after('show_customer_accounts');
            $table->string('catalog_wa_number', 50)->nullable()->after('catalog_wa_enabled');
            $table->string('catalog_wa_greeting', 255)->nullable()->after('catalog_wa_number');
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn([
                'catalog_wa_enabled',
                'catalog_wa_number',
                'catalog_wa_greeting',
            ]);
        });
    }
};
