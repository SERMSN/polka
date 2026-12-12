<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Marketplace;
use Illuminate\Database\Seeder;

final class MarketplaceSeeder extends Seeder
{
    public function run(): void
    {
        $marketplaces = [
            [
                'code' => 'ozon',
                'name' => 'Ozon',
                'brand_color' => '#005BFF',
                'is_active' => true,
                'capabilities' => ['products' => true, 'orders' => true, 'stocks' => true, 'finance' => true, 'ads' => true, 'reviews' => true, 'prices' => true],
                'sort_order' => 10,
            ],
            [
                'code' => 'wildberries',
                'name' => 'Wildberries',
                'brand_color' => '#C2189C',
                'is_active' => true,
                'capabilities' => ['products' => true, 'orders' => true, 'stocks' => true, 'finance' => true, 'ads' => true, 'reviews' => true, 'prices' => true],
                'sort_order' => 20,
            ],
            [
                'code' => 'yandex_market',
                'name' => 'Яндекс.Маркет',
                'brand_color' => '#FFCC00',
                'is_active' => false,
                'capabilities' => ['products' => false, 'orders' => false, 'stocks' => false, 'finance' => false],
                'sort_order' => 30,
            ],
            [
                'code' => 'megamarket',
                'name' => 'Megamarket',
                'brand_color' => '#8B5CF6',
                'is_active' => false,
                'capabilities' => ['products' => false, 'orders' => false, 'stocks' => false, 'finance' => false],
                'sort_order' => 40,
            ],
        ];

        foreach ($marketplaces as $marketplace) {
            Marketplace::query()->updateOrCreate(['code' => $marketplace['code']], $marketplace);
        }
    }
}
