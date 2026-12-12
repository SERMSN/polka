<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use Filament\Pages\Page;

abstract class PlaceholderPage extends Page
{
    protected string $view = 'filament.seller.coming-soon';

    protected function getViewData(): array
    {
        return [
            'heading' => static::$title,
            'description' => 'Раздел появится в следующем обновлении. Сейчас в нём собрана структура навигации и дизайн-система.',
        ];
    }
}
