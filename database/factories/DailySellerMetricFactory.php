<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DailySellerMetric;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailySellerMetric>
 */
final class DailySellerMetricFactory extends Factory
{
    protected $model = DailySellerMetric::class;

    public function definition(): array
    {
        $revenue = $this->faker->numberBetween(60_000, 220_000) * 100;
        $profit = (int) round($revenue * $this->faker->randomFloat(2, 0.12, 0.24));

        return [
            'seller_id' => Seller::factory(),
            'date' => now()->subDays($this->faker->numberBetween(0, 30))->toDateString(),
            'revenue' => $revenue,
            'orders_count' => $this->faker->numberBetween(40, 140),
            'units_sold' => $this->faker->numberBetween(50, 180),
            'units_returned' => $this->faker->numberBetween(0, 10),
            'avg_order_value' => 112_400,
            'commission_amount' => (int) round($revenue * 0.15),
            'logistics_amount' => (int) round($revenue * 0.04),
            'storage_amount' => (int) round($revenue * 0.01),
            'ads_spend' => (int) round($revenue * 0.074),
            'tax_amount' => (int) round($revenue * 0.06),
            'net_profit' => $profit,
            'buyout_rate' => 92.4,
            'drr' => 7.4,
            'margin' => 18.2,
        ];
    }
}
