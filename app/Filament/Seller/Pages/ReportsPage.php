<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Illuminate\Contracts\Support\Htmlable;

final class ReportsPage extends PlaceholderPage
{
    protected static ?string $title = 'Отчёты';

    protected static ?string $navigationLabel = 'Отчёты';

    protected static ?string $slug = 'reports';

    protected static \UnitEnum|string|null $navigationGroup = 'Инструменты';

    protected static ?int $navigationSort = 20;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::reports();
    }
}
