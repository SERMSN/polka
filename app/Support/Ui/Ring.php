<?php

declare(strict_types=1);

namespace App\Support\Ui;

use Illuminate\Support\HtmlString;

final class Ring
{
    public static function html(int $percent, string $tone, ?string $label = null): HtmlString
    {
        $percent = max(0, min(100, $percent));
        $label ??= $percent.'%';

        return new HtmlString(sprintf(
            '<span class="rate-ring rate-ring--%s" style="--p:%d"><b>%s</b></span>',
            e($tone),
            $percent,
            e($label),
        ));
    }
}
