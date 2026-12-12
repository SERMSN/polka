<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

final class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('polka.demo.admin_password') ?: 'ChangeMe!2026';

        $admins = [
            ['name' => 'Алексей Смирнов', 'email' => 'admin@polka.test', 'role' => 'super_admin'],
            ['name' => 'Мария Поддержка', 'email' => 'support@polka.test', 'role' => 'support'],
            ['name' => 'Ольга Финансы', 'email' => 'finance@polka.test', 'role' => 'finance'],
        ];

        foreach ($admins as $admin) {
            /** @var User $user */
            $user = User::query()->updateOrCreate(
                ['email' => $admin['email']],
                [
                    'name' => $admin['name'],
                    'password' => $password,
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([$admin['role']]);
        }
    }
}
