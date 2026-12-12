<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Product;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
final class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $price = $this->faker->numberBetween(499, 4999) * 100;
        $cost = (int) round($price * $this->faker->randomFloat(2, 0.25, 0.55));

        return [
            'seller_id' => Seller::factory(),
            'marketplace_account_id' => MarketplaceAccount::factory(),
            'marketplace_id' => Marketplace::factory(),
            'category_id' => null,
            'external_product_id' => (string) $this->faker->numberBetween(100000000, 999999999),
            'external_variant_id' => (string) $this->faker->numberBetween(100000000, 999999999),
            'external_sku' => strtoupper($this->faker->bothify('??-###-??')),
            'barcode' => (string) $this->faker->ean13(),
            'name' => $this->faker->words(3, true),
            'brand' => $this->faker->company(),
            'status' => ProductStatus::Active,
            'price' => $price,
            'cost_price' => $cost,
            'commission_rate' => 15,
            'logistics_cost' => 8000,
            'storage_cost' => 1500,
            'tax_rate' => 6,
            'card_quality_score' => $this->faker->numberBetween(55, 100),
            'attributes' => ['color' => $this->faker->colorName()],
        ];
    }
}
