<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

final class Login extends BaseLogin
{
    public function getHeading(): string|Htmlable|null
    {
        return 'Вход в кабинет';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Ozon и WB в одном окне · 14 дней бесплатно';
    }
}
