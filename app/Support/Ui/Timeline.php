<?php

declare(strict_types=1);

namespace App\Support\Ui;

use Carbon\CarbonInterface;
use Illuminate\Support\HtmlString;

final class Timeline
{
    public static function html(?CarbonInterface $start, ?CarbonInterface $end, string $tone, ?string $meta = null): HtmlString
    {
        $startLabel = $start?->format('H:i:s') ?? '—';
        $endLabel = $end?->format('H:i:s') ?? '…';

        $html = '<span class="tl">'
            .'<span class="tl-time">'.e($startLabel).'</span>'
            .'<i class="tl-dot tl-dot--'.e($tone).'"></i>'
            .'<i class="tl-line"></i>'
            .'<i class="tl-dot tl-dot--'.e($tone).'"></i>'
            .'<span class="tl-time">'.e($endLabel).'</span>';

        if ($meta !== null && $meta !== '') {
            $html .= '<span class="tl-meta">'.e($meta).'</span>';
        }

        return new HtmlString($html.'</span>');
    }
}
