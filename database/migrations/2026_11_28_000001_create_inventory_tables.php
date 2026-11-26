<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->unsignedInteger('cost')->nullable()->after('sale_price');
            $table->unsignedInteger('low_stock_level')->nullable()->after('stock');
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('contact', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 12)->default('ordered')->index();
            $table->date('expected_on')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('sku');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('received')->default(0);
            $table->unsignedInteger('unit_cost');
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 12)->index();
            $table->integer('change');
            $table->unsignedInteger('stock_after');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['product_variant_id', 'id']);
        });

        foreach (['inventory', 'vendors'] as $permission) {
            DB::table('role_permissions')->insertOrIgnore(['role' => 'admin', 'permission' => $permission]);
        }

        Cache::forget('role-permissions');
    }

    public function down(): void
    {
        DB::table('role_permissions')->whereIn('permission', ['inventory', 'vendors'])->delete();
        Cache::forget('role-permissions');

        foreach (['stock_movements', 'purchase_items', 'purchase_orders', 'suppliers'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn(['cost', 'low_stock_level']);
        });
    }
};
