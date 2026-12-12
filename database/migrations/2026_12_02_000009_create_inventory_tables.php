<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_id')->constrained()->restrictOnDelete();
            $table->string('external_id', 120);
            $table->string('name', 160);
            $table->string('city', 120)->nullable();
            $table->string('type', 20)->default('fbo');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['seller_id', 'marketplace_id', 'external_id'], 'warehouses_natural_unique');
        });

        Schema::create('stocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedInteger('reserved_quantity')->default(0);
            $table->unsignedInteger('in_transit_quantity')->default(0);
            $table->unsignedInteger('available_quantity')->default(0);
            $table->decimal('avg_daily_sales', 10, 3)->default(0);
            $table->decimal('days_of_stock', 8, 2)->default(0);
            $table->timestampTz('source_updated_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'warehouse_id']);
            $table->index(['seller_id', 'days_of_stock']);
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->integer('quantity');
            $table->string('source_document', 120)->nullable();
            $table->timestampTz('occurred_at');
            $table->jsonb('meta')->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'occurred_at']);
            $table->index(['product_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stocks');
        Schema::dropIfExists('warehouses');
    }
};
