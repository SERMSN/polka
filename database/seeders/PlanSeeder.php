<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

final class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'code' => 'start',
                'name' => 'Старт',
                'description' => 'Для первого магазина и небольшого ассортимента.',
                'price_monthly' => 149_000,
                'price_yearly' => 1_430_400,
                'limits' => ['skus' => 500, 'accounts' => 1, 'users' => 3, 'exports_per_month' => 20],
                'features' => ['dashboard', 'products', 'orders', 'stocks', 'finance', 'dark_mode'],
                'sort_order' => 10,
            ],
            [
                'code' => 'growth',
                'name' => 'Рост',
                'description' => 'Для селлера с несколькими магазинами и командой.',
                'price_monthly' => 399_000,
                'price_yearly' => 3_830_400,
                'limits' => ['skus' => 3_000, 'accounts' => 5, 'users' => 10, 'exports_per_month' => 100],
                'features' => ['dashboard', 'products', 'orders', 'stocks', 'finance', 'dark_mode', 'team', 'exports'],
                'sort_order' => 20,
            ],
            [
                'code' => 'pro',
                'name' => 'Про',
                'description' => 'Для крупного ассортимента и нескольких юрлиц.',
                'price_monthly' => 799_000,
                'price_yearly' => 7_670_400,
                'limits' => ['skus' => 20_000, 'accounts' => 10, 'users' => 30, 'exports_per_month' => 500],
                'features' => ['dashboard', 'products', 'orders', 'stocks', 'finance', 'dark_mode', 'team', 'exports', 'priority_support'],
                'sort_order' => 30,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['code' => $plan['code']], $plan);
        }
    }
}
