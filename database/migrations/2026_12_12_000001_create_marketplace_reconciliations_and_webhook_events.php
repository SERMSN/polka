<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_reconciliations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_account_id')->constrained()->cascadeOnDelete();
            $table->date('period_from');
            $table->date('period_to');
            $table->string('status', 20)->default('running');
            $table->jsonb('stats')->nullable();
            $table->jsonb('discrepancies')->nullable();
            $table->text('error_message')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->timestamps();

            $table->index(['marketplace_account_id', 'created_at']);
            $table->index(['seller_id', 'status']);
        });

        Schema::create('marketplace_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('marketplace_account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('marketplace_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_hash', 64)->unique();
            $table->string('event_type', 100)->nullable();
            $table->jsonb('payload');
            $table->jsonb('headers')->nullable();
            $table->string('status', 20)->default('received');
            $table->text('error_message')->nullable();
            $table->timestampTz('received_at');
            $table->timestampTz('processed_at')->nullable();
            $table->timestamps();

            $table->index(['marketplace_account_id', 'received_at']);
            $table->index('event_type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_webhook_events');
        Schema::dropIfExists('marketplace_reconciliations');
    }
};
