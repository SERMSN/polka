<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Illuminate\Contracts\Support\Htmlable;

final class ReviewsPage extends PlaceholderPage
{
    protected static ?string $title = 'Отзывы';

    protected static ?string $navigationLabel = 'Отзывы';

    protected static ?string $slug = 'reviews';

    protected static ?int $navigationSort = 50;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::reviews();
    }

    public static function getNavigationBadge(): ?string
    {
        return '12';
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }
}
