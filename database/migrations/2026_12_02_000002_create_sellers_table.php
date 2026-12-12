<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sellers', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name', 160);
            $table->string('legal_form', 20)->default('ip');
            $table->string('legal_name')->nullable();
            $table->text('inn')->nullable();
            $table->char('inn_hash', 64)->nullable()->unique();
            $table->char('inn_last4', 4)->nullable();
            $table->char('ogrnip', 15)->nullable();
            $table->string('tax_system', 20)->default('usn_6');
            $table->char('currency', 3)->default('RUB');
            $table->string('timezone', 64)->default('Europe/Moscow');
            $table->string('status', 20)->default('trial');
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->timestampTz('trial_ends_at')->nullable();
            $table->timestampTz('onboarding_completed_at')->nullable();
            $table->jsonb('settings')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('is_demo');
            $table->index(['status', 'trial_ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sellers');
    }
};
