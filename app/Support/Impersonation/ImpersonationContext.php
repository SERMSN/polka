<?php

declare(strict_types=1);

namespace App\Support\Impersonation;

use Carbon\CarbonImmutable;
use STS\FilamentImpersonate\ImpersonateManager;

final class ImpersonationContext
{
    public function isActive(): bool
    {
        return session()->has(ImpersonateManager::SESSION_KEY);
    }

    public function isReadOnly(): bool
    {
        return $this->isActive() && (bool) config('polka.impersonation.read_only', true);
    }

    public function impersonatorId(): ?int
    {
        $id = session(ImpersonateManager::SESSION_KEY);

        return $id !== null ? (int) $id : null;
    }

    public function startedAt(): ?CarbonImmutable
    {
        $value = session('impersonation_started_at');

        return $value ? CarbonImmutable::parse($value) : null;
    }

    public function markStarted(): void
    {
        session()->put('impersonation_started_at', now()->toIso8601String());
    }

    public function clear(): void
    {
        session()->forget([
            'impersonation_started_at',
            'impersonation_reason',
            'impersonation_log_id',
        ]);
    }
}
