<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('severity', 20)->default('warning');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('entity_type', 80)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('action_url', 500)->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestampTz('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'resolved_at']);
            $table->index(['seller_id', 'is_read']);
        });

        Schema::create('impersonation_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('impersonator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('mode', 20)->default('read_only');
            $table->string('reason', 500);
            $table->ipAddress('ip')->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestamps();

            $table->index(['impersonator_id', 'started_at']);
            $table->index(['target_user_id', 'started_at']);
            $table->index(['seller_id', 'started_at']);
        });

        Schema::create('sync_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_account_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('full');
            $table->string('status', 20)->default('queued');
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->jsonb('stats')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['marketplace_account_id', 'started_at']);
            $table->index(['seller_id', 'status']);
        });

        Schema::create('marketplace_raw_payloads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_account_id')->constrained()->cascadeOnDelete();
            $table->string('entity_type', 40);
            $table->string('external_id', 120);
            $table->jsonb('payload');
            $table->timestampTz('received_at');
            $table->timestamps();

            $table->index(['marketplace_account_id', 'entity_type', 'received_at'], 'raw_payloads_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_raw_payloads');
        Schema::dropIfExists('sync_runs');
        Schema::dropIfExists('impersonation_logs');
        Schema::dropIfExists('alerts');
    }
};
