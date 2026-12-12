<?php

declare(strict_types=1);

namespace App\Enums;

enum SyncType: string
{
    case Products = 'products';
    case Orders = 'orders';
    case Stocks = 'stocks';
    case Finance = 'finance';
    case Reviews = 'reviews';
    case Prices = 'prices';
    case Full = 'full';

    public function label(): string
    {
        return match ($this) {
            self::Products => 'Товары',
            self::Orders => 'Заказы',
            self::Stocks => 'Остатки',
            self::Finance => 'Финансы',
            self::Reviews => 'Отзывы',
            self::Prices => 'Цены',
            self::Full => 'Полная синхронизация',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Products => 'info',
            self::Orders => 'info',
            self::Stocks => 'warning',
            self::Finance => 'success',
            self::Reviews => 'gray',
            self::Prices => 'gray',
            self::Full => 'primary',
        };
    }
}
