<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

final class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        // Дашборд очередей доступен только администраторам платформы.
        Horizon::auth(static function ($request): bool {
            $user = $request->user();

            return $user instanceof User && $user->hasRole('super_admin');
        });

        Gate::define('viewHorizon', static function (User $user): bool {
            return $user->hasRole('super_admin');
        });
    }

    protected function authorization(): void
    {
        //
    }
}
