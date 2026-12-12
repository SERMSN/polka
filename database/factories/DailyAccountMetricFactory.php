<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DailyAccountMetric;
use App\Models\MarketplaceAccount;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyAccountMetric>
 */
final class DailyAccountMetricFactory extends Factory
{
    protected $model = DailyAccountMetric::class;

    public function definition(): array
    {
        $revenue = $this->faker->numberBetween(20_000, 80_000) * 100;

        return [
            'seller_id' => Seller::factory(),
            'marketplace_account_id' => MarketplaceAccount::factory(),
            'date' => now()->subDays($this->faker->numberBetween(0, 30))->toDateString(),
            'revenue' => $revenue,
            'orders_count' => $this->faker->numberBetween(10, 50),
            'units_sold' => $this->faker->numberBetween(15, 70),
            'units_returned' => $this->faker->numberBetween(0, 5),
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
        ];
    }
}
