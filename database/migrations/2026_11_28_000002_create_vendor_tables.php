<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name', 80)->unique();
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->string('banner')->nullable();
            $table->text('description')->nullable();
            $table->string('phone', 20);
            $table->string('email');
            $table->string('district', 60);
            $table->string('address');
            $table->string('status', 10)->default('pending')->index();
            $table->string('status_note', 500)->nullable();
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->string('payout_method', 10)->default('bkash');
            $table->text('payout_account')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('category_id')->constrained()->restrictOnDelete();
            $table->string('approval', 10)->default('approved')->after('vendor_id')->index();
            $table->string('approval_note', 500)->nullable()->after('approval');
        });

        Schema::create('vendor_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('commission');
            $table->unsignedInteger('earning');
            $table->string('courier', 60)->nullable();
            $table->string('tracking_number', 60)->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'vendor_id']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('product_variant_id')->constrained()->restrictOnDelete();
            $table->foreignId('vendor_order_id')->nullable()->after('vendor_id')->constrained()->nullOnDelete();
            $table->decimal('commission_rate', 5, 2)->default(0)->after('total');
            $table->unsignedInteger('commission')->default(0)->after('commission_rate');
            $table->unsignedInteger('cost')->nullable()->after('commission');
        });

        Schema::create('vendor_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount');
            $table->string('status', 10)->default('pending')->index();
            $table->string('method', 10);
            $table->text('account')->nullable();
            $table->string('reference', 100)->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('vendor_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->foreignId('vendor_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vendor_payout_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 12);
            $table->integer('amount');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['vendor_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_transactions');
        Schema::dropIfExists('vendor_payouts');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_order_id');
            $table->dropConstrainedForeignId('vendor_id');
            $table->dropColumn(['commission_rate', 'commission', 'cost']);
        });

        Schema::dropIfExists('vendor_orders');

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
            $table->dropIndex(['approval']);
            $table->dropColumn(['approval', 'approval_note']);
        });

        Schema::dropIfExists('vendors');
    }
};
