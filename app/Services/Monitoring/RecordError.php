<?php

declare(strict_types=1);

namespace App\Services\Monitoring;

use App\Models\PlatformError;
use App\Models\Seller;
use Filament\Facades\Filament;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class RecordError
{
    public function handle(Throwable $exception): void
    {
        if ($this->isExpected($exception)) {
            return;
        }

        try {
            $hash = sha1(implode('|', [
                $exception::class,
                $exception->getMessage(),
                $exception->getFile(),
                (string) $exception->getLine(),
            ]));

            $existing = PlatformError::query()->where('hash', $hash)->first();

            if ($existing !== null) {
                $existing->increment('count', 1, ['last_seen_at' => now()]);

                return;
            }

            $tenant = Filament::getTenant();
            $user = auth()->user();

            PlatformError::query()->create([
                'hash' => $hash,
                'class' => $exception::class,
                'message' => Str::limit($exception->getMessage(), 2000),
                'file' => Str::limit($exception->getFile(), 250),
                'line' => $exception->getLine(),
                'url' => Str::limit((string) request()?->fullUrl(), 250),
                'method' => request()?->method(),
                'user_id' => $user?->id,
                'seller_id' => $tenant instanceof Seller ? $tenant->id : $user?->last_seller_id,
                'count' => 1,
                'context' => [
                    'trace' => collect($exception->getTrace())
                        ->take(12)
                        ->map(static fn (array $frame): string => sprintf(
                            '%s:%s %s%s%s()',
                            $frame['file'] ?? '?',
                            $frame['line'] ?? '?',
                            $frame['class'] ?? '',
                            $frame['type'] ?? '',
                            $frame['function'] ?? '',
                        ))
                        ->all(),
                ],
                'first_seen_at' => now(),
                'last_seen_at' => now(),
            ]);
        } catch (Throwable) {
            // Ошибка учёта ошибок не должна ронять обработку исходного исключения.
        }
    }

    private function isExpected(Throwable $exception): bool
    {
        if ($exception instanceof ValidationException
            || $exception instanceof AuthenticationException
            || $exception instanceof ModelNotFoundException) {
            return true;
        }

        if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500) {
            return true;
        }

        return false;
    }
}
