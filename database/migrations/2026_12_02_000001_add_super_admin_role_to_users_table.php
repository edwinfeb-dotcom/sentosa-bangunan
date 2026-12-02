<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('owner','admin','super_admin','kasir','gudang','driver','karyawan','pelanggan') NOT NULL DEFAULT 'karyawan'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('users')->where('role', 'super_admin')->update(['role' => 'admin']);
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('owner','admin','kasir','gudang','driver','karyawan','pelanggan') NOT NULL DEFAULT 'karyawan'");
        }
    }
};
