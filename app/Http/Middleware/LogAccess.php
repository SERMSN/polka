<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\AccessLog;
use App\Models\Seller;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class LogAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $response = $next($request);

        try {
            $this->write($request, $response, (int) round((microtime(true) - $startedAt) * 1000));
        } catch (\Throwable) {
            // Журнал доступа не должен ломать основной запрос.
        }

        return $response;
    }

    private function write(Request $request, Response $response, int $durationMs): void
    {
        if (! $request->isMethod('GET') || $request->expectsJson()) {
            return;
        }

        if (! preg_match('#^(admin|seller)/#', $request->path())) {
            return;
        }

        $user = $request->user();

        if ($user === null) {
            return;
        }

        $tenant = Filament::getTenant();

        AccessLog::query()->create([
            'user_id' => $user->id,
            'seller_id' => $tenant instanceof Seller ? $tenant->id : $user->last_seller_id,
            'method' => $request->method(),
            'path' => Str::limit('/'.$request->path(), 250),
            'status' => $response->getStatusCode(),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250),
            'duration_ms' => $durationMs,
            'created_at' => now(),
        ]);
    }
}
