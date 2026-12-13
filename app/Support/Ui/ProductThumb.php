<?php

declare(strict_types=1);

namespace App\Support\Ui;

use App\Models\Product;
use Illuminate\Support\HtmlString;

final class ProductThumb
{
    public static function html(Product $product): HtmlString
    {
        if (filled($product->image_url)) {
            return new HtmlString(sprintf(
                '<span class="p-thumb"><img src="%s" alt="" loading="lazy"></span>',
                e((string) $product->image_url),
            ));
        }

        $tone = match ($product->marketplace?->code) {
            'ozon' => 'ozon',
            'wildberries' => 'wb',
            default => 'gray',
        };

        $initial = mb_strtoupper(mb_substr(trim((string) $product->name), 0, 1));

        return new HtmlString(sprintf(
            '<span class="p-thumb p-thumb--%s"><span>%s</span></span>',
            $tone,
            e($initial !== '' ? $initial : '•'),
        ));
    }
}
