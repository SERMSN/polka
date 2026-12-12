<?php

declare(strict_types=1);

namespace App\Support\Money;

final readonly class Money
{
    public static function format(int|float|null $kopecks, bool $withCurrency = true): string
    {
        $value = (int) round((float) ($kopecks ?? 0) / 100);
        $formatted = number_format($value, 0, ',', ' ');

        return $withCurrency ? $formatted.' ₽' : $formatted;
    }

    public static function formatCompact(int|float|null $kopecks, bool $withCurrency = true): string
    {
        $rubles = (float) ($kopecks ?? 0) / 100;
        $suffix = $withCurrency ? ' ₽' : '';

        return match (true) {
            $rubles >= 1_000_000 => number_format($rubles / 1_000_000, 1, ',', ' ').' млн'.$suffix,
            $rubles >= 1_000 => number_format($rubles / 1_000, 0, ',', ' ').' тыс'.$suffix,
            default => number_format($rubles, 0, ',', ' ').$suffix,
        };
    }

    public static function rubles(int|float|null $kopecks): float
    {
        return round((float) ($kopecks ?? 0) / 100, 2);
    }
}
