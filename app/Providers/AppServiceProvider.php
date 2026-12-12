<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\ImpersonationMode;
use App\Models\ImpersonationLog;
use App\Models\User;
use App\Services\Security\ReadOnlyGuard;
use App\Support\Identity\InnHasher;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);

        $this->app->singleton(InnHasher::class, function (): InnHasher {
            return new InnHasher((string) config('polka.inn_hash_key'));
        });
    }

    public function boot(): void
    {
        app(ReadOnlyGuard::class)->register();

        Event::listen(EnterImpersonation::class, function (EnterImpersonation $event): void {
            $target = $event->impersonated;
            $seller = $target instanceof User
                ? ($target->lastSeller ?? $target->sellers()->first())
                : null;

            $log = ImpersonationLog::query()->create([
                'impersonator_id' => $event->impersonator->getAuthIdentifier(),
                'target_user_id' => $target->getAuthIdentifier(),
                'seller_id' => $seller?->id,
                'mode' => ImpersonationMode::ReadOnly,
                'reason' => (string) session('impersonation_reason', 'Обращение в поддержку'),
                'ip' => request()->ip(),
                'user_agent' => mb_substr((string) request()->userAgent(), 0, 500),
                'started_at' => now(),
            ]);

            session()->put('impersonation_log_id', $log->id);
            session()->put('impersonation_started_at', now()->toIso8601String());
        });

        Event::listen(LeaveImpersonation::class, function (): void {
            $logId = session('impersonation_log_id');
            $log = $logId ? ImpersonationLog::query()->find($logId) : null;

            $log?->update(['ended_at' => now()]);

            session()->forget([
                'impersonation_log_id',
                'impersonation_started_at',
                'impersonation_reason',
            ]);
        });
    }
}
