<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketplaceAccount>
 */
final class MarketplaceAccountFactory extends Factory
{
    protected $model = MarketplaceAccount::class;

    public function definition(): array
    {
        return [
            'seller_id' => Seller::factory(),
            'marketplace_id' => Marketplace::factory(),
            'name' => 'Основной магазин',
            'external_client_id' => (string) $this->faker->numberBetween(100000, 999999),
            'credentials' => ['client_id' => 'demo', 'api_key' => 'demo-key'],
            'credential_last4' => 'demo',
            'status' => 'connected',
            'environment' => 'fake',
            'capabilities' => ['products' => true, 'orders' => true, 'finance' => true, 'prices' => true, 'stocks' => true],
            'sync_status' => 'idle',
        ];
    }
}
