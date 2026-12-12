<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Marketplace;
use App\Models\Seller;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Warehouse>
 */
final class WarehouseFactory extends Factory
{
    protected $model = Warehouse::class;

    public function definition(): array
    {
        return [
            'seller_id' => Seller::factory(),
            'marketplace_id' => Marketplace::factory(),
            'external_id' => 'wh-'.$this->faker->unique()->numberBetween(100_000, 999_999),
            'name' => 'Склад '.$this->faker->city(),
            'city' => $this->faker->city(),
            'type' => 'fbo',
            'is_active' => true,
        ];
    }
}
