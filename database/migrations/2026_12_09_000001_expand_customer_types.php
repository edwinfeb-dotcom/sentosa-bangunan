<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE customers MODIFY COLUMN type VARCHAR(32) NOT NULL DEFAULT 'reguler'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE customers SET type = 'reguler' WHERE type NOT IN ('reguler', 'toko', 'kontraktor')");
            DB::statement("ALTER TABLE customers MODIFY COLUMN type ENUM('reguler', 'toko', 'kontraktor') NOT NULL DEFAULT 'reguler'");
        }
    }
};
