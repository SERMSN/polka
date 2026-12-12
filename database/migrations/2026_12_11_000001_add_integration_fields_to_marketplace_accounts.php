<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketplace_accounts', function (Blueprint $table): void {
            $table->string('environment', 20)->default('fake')->after('status');
            $table->jsonb('capabilities')->nullable()->after('environment');
            $table->jsonb('sync_cursors')->nullable()->after('capabilities');
            $table->text('last_error')->nullable()->after('sync_status');
            $table->timestampTz('last_checked_at')->nullable()->after('last_error');

            $table->index(['seller_id', 'environment']);
        });
    }

    public function down(): void
    {
        Schema::table('marketplace_accounts', function (Blueprint $table): void {
            $table->dropIndex(['seller_id', 'environment']);
            $table->dropColumn([
                'environment',
                'capabilities',
                'sync_cursors',
                'last_error',
                'last_checked_at',
            ]);
        });
    }
};
