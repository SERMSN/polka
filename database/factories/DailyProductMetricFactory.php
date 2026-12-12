<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DailyProductMetric;
use App\Models\Product;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyProductMetric>
 */
final class DailyProductMetricFactory extends Factory
{
    protected $model = DailyProductMetric::class;

    public function definition(): array
    {
        $revenue = $this->faker->numberBetween(5_000, 40_000) * 100;

        return [
            'seller_id' => Seller::factory(),
            'product_id' => Product::factory(),
            'date' => now()->subDays($this->faker->numberBetween(0, 30))->toDateString(),
            'revenue' => $revenue,
            'orders_count' => $this->faker->numberBetween(1, 20),
            'units_sold' => $this->faker->numberBetween(1, 30),
            'units_returned' => $this->faker->numberBetween(0, 3),
            'avg_order_value' => 112_400,
            'commission_amount' => (int) round($revenue * 0.15),
            'logistics_amount' => (int) round($revenue * 0.04),
            'storage_amount' => (int) round($revenue * 0.01),
            'ads_spend' => (int) round($revenue * 0.074),
            'tax_amount' => (int) round($revenue * 0.06),
            'net_profit' => (int) round($revenue * 0.18),
            'buyout_rate' => 92.4,
            'drr' => 7.4,
            'margin' => 18.2,
            'stock_days' => 20,
        ];
    }
}
