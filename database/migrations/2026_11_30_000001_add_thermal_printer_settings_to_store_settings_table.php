<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->boolean('thermal_enabled')->default(true)->after('show_customer_accounts');
            $table->string('thermal_print_mode', 32)->default('browser_serial')->after('thermal_enabled');
            $table->unsignedSmallInteger('thermal_paper_width')->default(58)->after('thermal_print_mode');
            $table->string('thermal_printer_target', 160)->nullable()->after('thermal_paper_width');
            $table->unsignedInteger('thermal_baud_rate')->default(9600)->after('thermal_printer_target');
            $table->boolean('thermal_auto_print')->default(false)->after('thermal_baud_rate');
            $table->boolean('thermal_open_drawer')->default(true)->after('thermal_auto_print');
            $table->string('thermal_footer_note', 255)->nullable()->after('thermal_open_drawer');
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn([
                'thermal_enabled',
                'thermal_print_mode',
                'thermal_paper_width',
                'thermal_printer_target',
                'thermal_baud_rate',
                'thermal_auto_print',
                'thermal_open_drawer',
                'thermal_footer_note',
            ]);
        });
    }
};
