<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'project_id')) {
                $table->foreignId('project_id')->nullable()->after('customer_name')->constrained('projects')->nullOnDelete();
            }
            if (!Schema::hasColumn('sales', 'project_sub_activity')) {
                $table->string('project_sub_activity', 120)->nullable()->after('project_id');
            }
            if (!Schema::hasColumn('sales', 'delivery_status')) {
                $table->string('delivery_status', 30)->default('bawa_semua')->after('project_sub_activity');
            }
        });

        Schema::table('project_materials', function (Blueprint $table) {
            if (!Schema::hasColumn('project_materials', 'sub_activity')) {
                $table->string('sub_activity', 120)->nullable()->after('user_id');
            }
        });

        if (!Schema::hasTable('period_locks')) {
            Schema::create('period_locks', function (Blueprint $table) {
                $table->id();
                $table->string('lock_type', 20)->default('daily'); // daily, monthly
                $table->date('lock_date')->nullable();
                $table->unsignedTinyInteger('month')->nullable();
                $table->unsignedSmallInteger('year')->nullable();
                $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reason', 255)->nullable();
                $table->boolean('is_locked')->default(true);
                $table->timestamps();

                $table->index(['lock_type', 'is_locked', 'lock_date']);
                $table->index(['lock_type', 'is_locked', 'year', 'month']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('period_locks');

        Schema::table('project_materials', function (Blueprint $table) {
            if (Schema::hasColumn('project_materials', 'sub_activity')) {
                $table->dropColumn('sub_activity');
            }
        });

        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'project_id')) {
                $table->dropConstrainedForeignId('project_id');
            }
            foreach (['delivery_status', 'project_sub_activity'] as $col) {
                if (Schema::hasColumn('sales', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
