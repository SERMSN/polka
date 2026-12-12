<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_id')->constrained()->restrictOnDelete();
            $table->foreignId('parent_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('marketplace_categories')->nullOnDelete();
            $table->string('external_product_id', 120);
            $table->string('external_variant_id', 120)->nullable();
            $table->string('external_sku', 120);
            $table->string('barcode', 64)->nullable();
            $table->string('name');
            $table->string('brand', 120)->nullable();
            $table->string('image_url', 500)->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedBigInteger('old_price')->nullable();
            $table->unsignedBigInteger('cost_price')->nullable();
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('logistics_cost')->default(0);
            $table->unsignedBigInteger('storage_cost')->default(0);
            $table->decimal('tax_rate', 5, 2)->default(6);
            $table->char('currency', 3)->default('RUB');
            $table->unsignedTinyInteger('card_quality_score')->nullable();
            $table->jsonb('attributes')->nullable();
            $table->timestampTz('source_updated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['seller_id', 'status']);
            $table->index(['seller_id', 'marketplace_id', 'status']);
            $table->index(['seller_id', 'category_id']);
            $table->index(['seller_id', 'external_sku']);
            $table->index('parent_product_id');
            $table->index('marketplace_account_id');
        });

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX products_variant_unique
            ON products (seller_id, marketplace_id, external_variant_id)
            WHERE external_variant_id IS NOT NULL
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
