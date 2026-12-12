<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Product;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stock>
 */
final class StockFactory extends Factory
{
    protected $model = Stock::class;

    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(0, 500);

        return [
            'seller_id' => Seller::factory(),
            'product_id' => Product::factory(),
            'warehouse_id' => Warehouse::factory(),
            'quantity' => $quantity,
            'reserved_quantity' => 0,
            'in_transit_quantity' => 0,
            'available_quantity' => $quantity,
            'avg_daily_sales' => 0,
            'days_of_stock' => $this->faker->randomFloat(2, 0, 120),
            'source_updated_at' => now(),
        ];
    }
}
