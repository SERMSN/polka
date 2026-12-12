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
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('trialing');
            $table->string('billing_cycle', 20)->default('monthly');
            $table->unsignedBigInteger('price')->default(0);
            $table->char('currency', 3)->default('RUB');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->nullable();
            $table->timestampTz('trial_ends_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->string('provider', 40)->nullable();
            $table->string('external_id', 120)->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'status']);
        });

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX subscriptions_one_active_per_seller
            ON subscriptions (seller_id)
            WHERE status IN ('trialing', 'active', 'past_due')
        SQL);

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3)->default('RUB');
            $table->string('status', 20)->default('pending');
            $table->string('provider', 40)->nullable();
            $table->string('external_id', 120)->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'status']);
            $table->unique(['provider', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriptions');
    }
};
