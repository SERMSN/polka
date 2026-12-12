<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Illuminate\Contracts\Support\Htmlable;

final class PricesPage extends PlaceholderPage
{
    protected static ?string $title = 'Цены';

    protected static ?string $navigationLabel = 'Цены';

    protected static ?string $slug = 'prices';

    protected static ?int $navigationSort = 40;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::prices();
    }
}
