<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplaces', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->char('brand_color', 7)->default('#4F46E5');
            $table->string('logo_path')->nullable();
            $table->boolean('is_active')->default(false);
            $table->jsonb('capabilities')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('marketplace_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('external_client_id', 120);
            $table->text('credentials')->nullable();
            $table->char('credential_last4', 4)->nullable();
            $table->string('status', 20)->default('connected');
            $table->timestampTz('last_sync_at')->nullable();
            $table->timestampTz('last_success_at')->nullable();
            $table->string('sync_status', 20)->default('idle');
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['seller_id', 'marketplace_id', 'external_client_id'], 'marketplace_accounts_natural_unique');
            $table->index(['seller_id', 'status']);
            $table->index(['marketplace_id', 'status']);
        });

        Schema::create('marketplace_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketplace_id')->constrained()->cascadeOnDelete();
            $table->string('external_id', 120);
            $table->string('name', 160);
            $table->foreignId('parent_id')->nullable()->constrained('marketplace_categories')->nullOnDelete();
            $table->string('path')->nullable();
            $table->timestamps();

            $table->unique(['marketplace_id', 'external_id']);
            $table->index(['marketplace_id', 'parent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_categories');
        Schema::dropIfExists('marketplace_accounts');
        Schema::dropIfExists('marketplaces');
    }
};
