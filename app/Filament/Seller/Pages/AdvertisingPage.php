<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Illuminate\Contracts\Support\Htmlable;

final class AdvertisingPage extends PlaceholderPage
{
    protected static ?string $title = 'Реклама';

    protected static ?string $navigationLabel = 'Реклама';

    protected static ?string $slug = 'advertising';

    protected static ?int $navigationSort = 20;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::advertising();
    }
}
