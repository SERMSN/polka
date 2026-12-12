<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;

final class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Система';

    protected static ?string $navigationLabel = 'Обзор';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?int $navigationSort = -10;

    public function getSubheading(): ?string
    {
        return 'Сводка по платформе: селлеры, пользователи, заказы и оборот';
    }
}
