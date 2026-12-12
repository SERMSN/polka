<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ImpersonationMode;
use App\Models\ImpersonationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImpersonationLog>
 */
final class ImpersonationLogFactory extends Factory
{
    protected $model = ImpersonationLog::class;

    public function definition(): array
    {
        return [
            'impersonator_id' => User::factory(),
            'target_user_id' => User::factory(),
            'seller_id' => null,
            'mode' => ImpersonationMode::ReadOnly,
            'reason' => 'Проверка обращения в поддержку',
            'started_at' => now()->subMinutes(10),
            'ended_at' => now(),
        ];
    }
}
