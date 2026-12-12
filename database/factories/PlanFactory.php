<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
final class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        return [
            'code' => $this->faker->unique()->slug(2),
            'name' => $this->faker->words(2, true),
            'description' => $this->faker->sentence(),
            'price_monthly' => $this->faker->numberBetween(1_000, 10_000) * 100,
            'price_yearly' => $this->faker->numberBetween(10_000, 100_000) * 100,
            'limits' => ['skus' => 500, 'accounts' => 1, 'users' => 3],
            'features' => ['analytics' => true],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
