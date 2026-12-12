<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

final class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['super_admin', 'support', 'finance', 'analyst'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}
