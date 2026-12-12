<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use App\Support\Money\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class AdminStatsWidget extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $revenue = (int) Order::query()->sum('total_amount');

        return [
            Stat::make('Селлеры', (string) Seller::query()->count())
                ->description('активных кабинетов: '.Seller::query()->where('status', 'active')->count())
                ->color('primary'),
            Stat::make('Пользователи', (string) User::query()->count())
                ->description('включая команды селлеров')
                ->color('info'),
            Stat::make('Заказы', number_format(Order::query()->count(), 0, ',', ' '))
                ->description('за всё время демо')
                ->color('success'),
            Stat::make('Оборот', Money::format($revenue))
                ->description('сумма заказов')
                ->color('warning'),
        ];
    }
}
