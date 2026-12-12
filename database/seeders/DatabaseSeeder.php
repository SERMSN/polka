<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PlanSeeder::class,
            MarketplaceSeeder::class,
            RoleSeeder::class,
            AdminUserSeeder::class,
            DemoSeeder::class,
            P1Seeder::class,
        ]);
    }
}
