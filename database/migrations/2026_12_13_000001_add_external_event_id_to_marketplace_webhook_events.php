<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketplace_webhook_events', function (Blueprint $table): void {
            $table->string('external_event_id', 191)->nullable()->after('event_hash');
            $table->unique(
                ['marketplace_account_id', 'external_event_id'],
                'marketplace_webhook_events_external_unique',
            );
        });

        // Дедупликация теперь идёт по external_event_id, хеш тела остаётся справочным.
        Schema::table('marketplace_webhook_events', function (Blueprint $table): void {
            $table->dropUnique('marketplace_webhook_events_event_hash_unique');
            $table->index('event_hash', 'marketplace_webhook_events_event_hash_index');
        });
    }

    public function down(): void
    {
        Schema::table('marketplace_webhook_events', function (Blueprint $table): void {
            $table->dropIndex('marketplace_webhook_events_event_hash_index');
            $table->unique('event_hash', 'marketplace_webhook_events_event_hash_unique');
            $table->dropUnique('marketplace_webhook_events_external_unique');
            $table->dropColumn('external_event_id');
        });
    }
};
