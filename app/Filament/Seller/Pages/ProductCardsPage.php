<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Illuminate\Contracts\Support\Htmlable;

final class ProductCardsPage extends PlaceholderPage
{
    protected static ?string $title = 'Карточки';

    protected static ?string $navigationLabel = 'Карточки';

    protected static ?string $slug = 'product-cards';

    protected static \UnitEnum|string|null $navigationGroup = 'Инструменты';

    protected static ?int $navigationSort = 10;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::cards();
    }
}
