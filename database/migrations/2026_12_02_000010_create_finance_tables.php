<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_account_id')->constrained()->cascadeOnDelete();
            $table->string('external_id', 120);
            $table->string('type', 20);
            $table->bigInteger('amount');
            $table->char('currency', 3)->default('RUB');
            $table->timestampTz('occurred_at');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('document_number', 120)->nullable();
            $table->string('description')->nullable();
            $table->jsonb('raw_payload')->nullable();
            $table->timestamps();

            $table->unique(['marketplace_account_id', 'external_id'], 'finance_transactions_natural_unique');
            $table->index(['seller_id', 'occurred_at']);
            $table->index(['seller_id', 'type']);
        });

        Schema::create('payouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_account_id')->constrained()->cascadeOnDelete();
            $table->string('external_id', 120);
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3)->default('RUB');
            $table->string('status', 20)->default('pending');
            $table->timestampTz('paid_at')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->timestamps();

            $table->unique(['marketplace_account_id', 'external_id'], 'payouts_natural_unique');
            $table->index(['seller_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
        Schema::dropIfExists('finance_transactions');
    }
};
