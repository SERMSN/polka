<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Order;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
final class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $total = $this->faker->numberBetween(500, 5000) * 100;

        return [
            'seller_id' => Seller::factory(),
            'marketplace_account_id' => MarketplaceAccount::factory(),
            'marketplace_id' => Marketplace::factory(),
            'external_order_id' => (string) $this->faker->unique()->numberBetween(100000000, 999999999),
            'order_number' => 'OZ-'.$this->faker->numerify('######'),
            'status' => OrderStatus::Delivered,
            'delivery_type' => DeliveryType::Fbs,
            'ordered_at' => now()->subDays($this->faker->numberBetween(0, 30)),
            'total_amount' => $total,
            'commission_amount' => (int) round($total * 0.15),
            'logistics_amount' => 8000,
            'buyer_region' => $this->faker->city(),
        ];
    }
}
