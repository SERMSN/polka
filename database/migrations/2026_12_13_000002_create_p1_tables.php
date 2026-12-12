<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('old_price')->nullable();
            $table->string('source', 20)->default('sync');
            $table->timestampTz('recorded_at');
            $table->timestamps();

            $table->index(['product_id', 'recorded_at']);
            $table->index(['seller_id', 'recorded_at']);
        });

        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id', 120);
            $table->string('author', 120)->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('text')->nullable();
            $table->string('sentiment', 20)->nullable();
            $table->timestampTz('published_at');
            $table->timestampTz('answered_at')->nullable();
            $table->text('answer')->nullable();
            $table->timestamps();

            $table->unique(['marketplace_account_id', 'external_id']);
            $table->index(['seller_id', 'answered_at']);
            $table->index(['seller_id', 'rating']);
        });

        Schema::create('ad_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id', 120);
            $table->string('name', 160);
            $table->string('type', 30)->default('search');
            $table->string('status', 20)->default('active');
            $table->unsignedBigInteger('daily_budget')->nullable();
            $table->timestamps();

            $table->unique(['marketplace_account_id', 'external_id']);
            $table->index(['seller_id', 'status']);
        });

        Schema::create('ad_campaign_stats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ad_campaign_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->unsignedBigInteger('spend')->default(0);
            $table->unsignedBigInteger('revenue')->default(0);
            $table->unsignedInteger('orders_count')->default(0);
            $table->timestamps();

            $table->unique(['ad_campaign_id', 'date']);
            $table->index(['seller_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_campaign_stats');
        Schema::dropIfExists('ad_campaigns');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('price_histories');
    }
};
