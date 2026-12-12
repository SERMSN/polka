<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_seller_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('revenue')->default(0);
            $table->unsignedInteger('orders_count')->default(0);
            $table->unsignedInteger('units_sold')->default(0);
            $table->unsignedInteger('units_returned')->default(0);
            $table->unsignedBigInteger('avg_order_value')->default(0);
            $table->unsignedBigInteger('commission_amount')->default(0);
            $table->unsignedBigInteger('logistics_amount')->default(0);
            $table->unsignedBigInteger('storage_amount')->default(0);
            $table->unsignedBigInteger('ads_spend')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->bigInteger('net_profit')->default(0);
            $table->decimal('buyout_rate', 5, 2)->default(0);
            $table->decimal('drr', 5, 2)->default(0);
            $table->decimal('margin', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['seller_id', 'date']);
        });

        Schema::create('daily_account_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_account_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('revenue')->default(0);
            $table->unsignedInteger('orders_count')->default(0);
            $table->unsignedInteger('units_sold')->default(0);
            $table->unsignedInteger('units_returned')->default(0);
            $table->unsignedBigInteger('avg_order_value')->default(0);
            $table->unsignedBigInteger('commission_amount')->default(0);
            $table->unsignedBigInteger('logistics_amount')->default(0);
            $table->unsignedBigInteger('storage_amount')->default(0);
            $table->unsignedBigInteger('ads_spend')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->bigInteger('net_profit')->default(0);
            $table->decimal('buyout_rate', 5, 2)->default(0);
            $table->decimal('drr', 5, 2)->default(0);
            $table->decimal('margin', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['seller_id', 'marketplace_account_id', 'date'], 'daily_account_metrics_unique');
        });

        Schema::create('daily_product_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('revenue')->default(0);
            $table->unsignedInteger('orders_count')->default(0);
            $table->unsignedInteger('units_sold')->default(0);
            $table->unsignedInteger('units_returned')->default(0);
            $table->unsignedBigInteger('avg_order_value')->default(0);
            $table->unsignedBigInteger('commission_amount')->default(0);
            $table->unsignedBigInteger('logistics_amount')->default(0);
            $table->unsignedBigInteger('storage_amount')->default(0);
            $table->unsignedBigInteger('ads_spend')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->bigInteger('net_profit')->default(0);
            $table->decimal('buyout_rate', 5, 2)->default(0);
            $table->decimal('drr', 5, 2)->default(0);
            $table->decimal('margin', 5, 2)->default(0);
            $table->decimal('stock_days', 8, 2)->nullable();
            $table->timestamps();

            $table->unique(['seller_id', 'product_id', 'date'], 'daily_product_metrics_unique');
            $table->index(['seller_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_product_metrics');
        Schema::dropIfExists('daily_account_metrics');
        Schema::dropIfExists('daily_seller_metrics');
    }
};
