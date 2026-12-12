<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Seller;
use App\Support\Tenancy\TenantContext;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ApplyTenantScopes
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();

        if ($tenant instanceof Seller) {
            app(TenantContext::class)->set($tenant);
        }

        return $next($request);
    }
}
