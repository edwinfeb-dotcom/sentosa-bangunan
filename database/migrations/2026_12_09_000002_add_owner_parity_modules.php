<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('symbol', 30)->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $defaultUnits = [
            ['name' => 'Pcs', 'symbol' => 'pcs', 'description' => 'Satuan eceran / buah'],
            ['name' => 'Sak', 'symbol' => 'sak', 'description' => 'Semen / mortar / bahan curah karung'],
            ['name' => 'Dus', 'symbol' => 'dus', 'description' => 'Keramik / paku / kotak kemasan'],
            ['name' => 'Batang', 'symbol' => 'btg', 'description' => 'Besi beton / pipa / kayu'],
            ['name' => 'Lembar', 'symbol' => 'lbr', 'description' => 'Triplek / seng / asbes / amplas'],
            ['name' => 'Meter', 'symbol' => 'm', 'description' => 'Kabel / selang / pipa eceran'],
            ['name' => 'm³', 'symbol' => 'm3', 'description' => 'Pasir / batu split / bata ringan kubik'],
            ['name' => 'Kotak', 'symbol' => 'ktk', 'description' => 'Paku / sekrup / aksesoris kotak'],
            ['name' => 'Kaleng', 'symbol' => 'klg', 'description' => 'Cat / tiner / lem kaleng'],
            ['name' => 'Roll', 'symbol' => 'roll', 'description' => 'Kabel gulungan / kawat / selang'],
        ];
        $now = now();
        foreach ($defaultUnits as $u) {
            DB::table('units')->insert(array_merge($u, [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        Schema::create('manual_products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('unit', 50)->default('Pcs');
            $table->decimal('default_price', 15, 2)->default(0);
            $table->string('notes', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customer_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name');
            $table->string('phone', 30)->nullable();
            $table->string('item_name');
            $table->integer('qty')->default(1);
            $table->string('unit', 50)->nullable();
            $table->decimal('estimated_budget', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('open'); // open, ordered, fulfilled, cancelled
            $table->timestamps();
        });

        Schema::create('jit_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('supplier_name')->nullable();
            $table->string('item_name');
            $table->integer('qty')->default(1);
            $table->string('unit', 50)->default('Pcs');
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->foreignId('wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
            $table->date('purchase_date');
            $table->string('status', 30)->default('purchased'); // pending, purchased, completed, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('agent_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('provider', 80); // BRILink, Transfer Bank, E-Wallet, PPOB
            $table->string('service_type', 40); // tarik_tunai, transfer, topup, bayar_tagihan
            $table->string('customer_name')->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->foreignId('wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
            $table->decimal('principal_amount', 15, 2)->default(0);
            $table->decimal('admin_fee', 15, 2)->default(0);
            $table->date('transaction_date');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('asset_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('check_date');
            $table->string('condition_result', 30)->default('baik'); // baik, perlu_perbaikan, rusak
            $table->text('notes')->nullable();
            $table->date('next_check_date')->nullable();
            $table->timestamps();
        });

        Schema::create('project_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('worker_name');
            $table->date('loan_date');
            $table->decimal('amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->foreignId('wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
            $table->string('status', 30)->default('unpaid'); // unpaid, partial, paid
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });
        Schema::table('sale_items', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->change();
            $table->string('manual_name', 255)->nullable()->after('product_id');
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });
        DB::table('sale_items')->whereNull('product_id')->delete();
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('manual_name');
            $table->unsignedBigInteger('product_id')->nullable(false)->change();
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });

        Schema::dropIfExists('project_loans');
        Schema::dropIfExists('asset_checklists');
        Schema::dropIfExists('agent_transactions');
        Schema::dropIfExists('jit_purchases');
        Schema::dropIfExists('customer_requests');
        Schema::dropIfExists('manual_products');
        Schema::dropIfExists('units');
    }
};
