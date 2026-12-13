<?php

declare(strict_types=1);

namespace App\Support\Ui;

use Illuminate\Support\HtmlString;

final class MarketplaceDot
{
    public static function html(?string $marketplaceCode, string $text): HtmlString
    {
        $variant = match ($marketplaceCode) {
            'ozon' => 'ozon',
            'wildberries' => 'wb',
            default => 'gray',
        };

        return new HtmlString(
            '<span class="mk-line"><i class="mk-dot mk-dot--'.$variant.'"></i>'.e($text).'</span>'
        );
    }
}
