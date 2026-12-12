<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('last_seller_id')->nullable()->after('password')->constrained('sellers')->nullOnDelete();
            $table->boolean('is_demo')->default(false)->after('last_seller_id');
            $table->string('locale', 8)->default('ru')->after('is_demo');
            $table->string('timezone', 64)->default('Europe/Moscow')->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('last_seller_id');
            $table->dropColumn(['is_demo', 'locale', 'timezone']);
        });
    }
};
