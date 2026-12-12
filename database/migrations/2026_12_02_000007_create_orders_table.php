<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_id')->constrained()->restrictOnDelete();
            $table->string('external_order_id', 120);
            $table->string('order_number', 120);
            $table->string('status', 20)->default('pending');
            $table->string('delivery_type', 20)->default('fbs');
            $table->timestampTz('ordered_at');
            $table->timestampTz('shipped_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->char('currency', 3)->default('RUB');
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('commission_amount')->default(0);
            $table->unsignedBigInteger('logistics_amount')->default(0);
            $table->string('buyer_region', 120)->nullable();
            $table->boolean('is_return')->default(false);
            $table->string('return_reason')->nullable();
            $table->timestampTz('source_updated_at')->nullable();
            $table->string('raw_hash', 64)->nullable();
            $table->timestamps();

            $table->unique(['marketplace_account_id', 'external_order_id'], 'orders_natural_unique');
            $table->index(['seller_id', 'ordered_at']);
            $table->index(['seller_id', 'marketplace_id', 'ordered_at']);
            $table->index(['seller_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_sku', 120);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedBigInteger('total_price')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('commission_amount')->default(0);
            $table->string('status', 20)->default('delivered');
            $table->timestamps();

            $table->index(['seller_id', 'product_id']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
