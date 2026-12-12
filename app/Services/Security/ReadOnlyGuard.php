<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\ImpersonationLog;
use App\Support\Impersonation\ImpersonationContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;

final class ReadOnlyGuard
{
    public function __construct(
        private readonly ImpersonationContext $context,
    ) {}

    public function register(): void
    {
        Event::listen('eloquent.saving:*', function (string $event, array $payload): void {
            $this->assertWritable($payload[0]);
        });

        Event::listen('eloquent.deleting:*', function (string $event, array $payload): void {
            $this->assertWritable($payload[0]);
        });
    }

    private function assertWritable(Model $model): void
    {
        if (! $this->context->isReadOnly() && ! session('demo_mode', false)) {
            return;
        }

        if ($model instanceof ImpersonationLog) {
            return;
        }

        throw new AuthorizationException('В режиме просмотра изменения запрещены.');
    }
}
