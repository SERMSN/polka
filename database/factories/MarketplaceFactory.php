<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Marketplace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Marketplace>
 */
final class MarketplaceFactory extends Factory
{
    protected $model = Marketplace::class;

    public function definition(): array
    {
        $code = $this->faker->unique()->slug(2);

        return [
            'code' => $code,
            'name' => Str::headline($code),
            'brand_color' => '#4F46E5',
            'is_active' => true,
            'capabilities' => [
                'products' => true,
                'orders' => true,
                'stocks' => true,
                'finance' => true,
                'ads' => false,
                'reviews' => false,
                'prices' => false,
            ],
            'sort_order' => 0,
        ];
    }
}
