<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

final class DemoController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        $user = User::query()->where('email', 'demo@polka.test')->where('is_demo', true)->first();

        if (! $user) {
            return redirect('/seller/login')->with('status', 'Демо-кабинет ещё не создан.');
        }

        Auth::login($user);
        session(['demo_mode' => true]);

        $seller = $user->lastSeller ?? $user->sellers()->first();

        return $seller
            ? redirect('/seller/'.$seller->public_id)
            : redirect('/seller/login');
    }
}
