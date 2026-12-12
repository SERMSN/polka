<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Impersonation\ImpersonationContext;
use Closure;
use Illuminate\Http\Request;
use STS\FilamentImpersonate\Facades\Impersonation;
use Symfony\Component\HttpFoundation\Response;

final class EnforceImpersonationTtl
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(ImpersonationContext::class);

        if (! $context->isActive()) {
            return $next($request);
        }

        $startedAt = $context->startedAt();
        $ttl = (int) config('polka.impersonation.ttl_minutes', 60);

        if ($startedAt !== null && $startedAt->addMinutes($ttl)->isPast()) {
            Impersonation::leave();
            $context->clear();

            return redirect('/admin');
        }

        return $next($request);
    }
}
