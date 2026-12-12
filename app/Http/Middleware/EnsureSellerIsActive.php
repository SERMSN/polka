<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Seller;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureSellerIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();

        if ($tenant instanceof Seller && ! $tenant->isActive()) {
            abort(403, 'Кабинет приостановлен. Свяжитесь с поддержкой.');
        }

        return $next($request);
    }
}
