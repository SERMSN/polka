<?php

declare(strict_types=1);

namespace App\Support\Charts;

final class SvgChart
{
    /**
     * @param  list<int|float>  $values
     * @return list<array{0: float, 1: float}>
     */
    public static function points(array $values, float $x0, float $x1, float $yTop, float $yBottom, float $max): array
    {
        $count = count($values);

        if ($count === 0) {
            return [];
        }

        if ($count === 1) {
            return [[$x0, $yBottom]];
        }

        $max = max($max, 1);
        $points = [];

        foreach (array_values($values) as $index => $value) {
            $x = $x0 + ($index / ($count - 1)) * ($x1 - $x0);
            $y = $yBottom - (max(0, (float) $value) / $max) * ($yBottom - $yTop);
            $points[] = [$x, $y];
        }

        return $points;
    }

    /**
     * @param  list<array{0: float, 1: float}>  $points
     */
    public static function smoothPath(array $points): string
    {
        $count = count($points);

        if ($count === 0) {
            return '';
        }

        if ($count === 1) {
            return sprintf('M %.2f %.2f', $points[0][0], $points[0][1]);
        }

        $path = sprintf('M %.2f %.2f', $points[0][0], $points[0][1]);

        for ($i = 0; $i < $count - 1; $i++) {
            $p0 = $points[max(0, $i - 1)];
            $p1 = $points[$i];
            $p2 = $points[$i + 1];
            $p3 = $points[min($count - 1, $i + 2)];

            $cp1x = $p1[0] + ($p2[0] - $p0[0]) / 6;
            $cp1y = $p1[1] + ($p2[1] - $p0[1]) / 6;
            $cp2x = $p2[0] - ($p3[0] - $p1[0]) / 6;
            $cp2y = $p2[1] - ($p3[1] - $p1[1]) / 6;

            $path .= sprintf(' C %.2f %.2f, %.2f %.2f, %.2f %.2f', $cp1x, $cp1y, $cp2x, $cp2y, $p2[0], $p2[1]);
        }

        return $path;
    }

    /**
     * @param  list<array{0: float, 1: float}>  $points
     */
    public static function areaPath(array $points, float $baseline): string
    {
        if ($points === []) {
            return '';
        }

        $last = $points[array_key_last($points)];
        $first = $points[0];

        return self::smoothPath($points)
            .sprintf(' L %.2f %.2f L %.2f %.2f Z', $last[0], $baseline, $first[0], $baseline);
    }

    /**
     * @param  list<int|float>  $values
     */
    public static function sparkline(array $values, int $width = 110, int $height = 46): string
    {
        if ($values === []) {
            return '';
        }

        $min = min($values);
        $max = max($values);
        $range = max($max - $min, 1);
        $points = [];

        foreach (array_values($values) as $index => $value) {
            $count = count($values);
            $x = $count > 1 ? ($index / ($count - 1)) * $width : 0;
            $y = $height - (($value - $min) / $range) * ($height - 10) - 4;
            $points[] = [$x, $y];
        }

        return self::smoothPath($points);
    }

    /**
     * @param  list<int|float>  $values
     */
    public static function sparklineArea(array $values, int $width = 220, int $height = 48): string
    {
        if ($values === []) {
            return '';
        }

        $min = min($values);
        $max = max($values);
        $range = max($max - $min, 1);
        $points = [];
        $count = count($values);

        foreach (array_values($values) as $index => $value) {
            $x = $count > 1 ? ($index / ($count - 1)) * $width : 0;
            $y = $height - (($value - $min) / $range) * ($height - 10) - 4;
            $points[] = [$x, $y];
        }

        return self::areaPath($points, $height);
    }

    /**
     * @param  list<array{label: string, revenue: int, percent: float, color: string}>  $rows
     * @return list<array{color: string, dasharray: string, dashoffset: float}>
     */
    public static function donutSegments(array $rows, float $radius = 48): array
    {
        $circumference = 2 * M_PI * $radius;
        $offset = 0.0;
        $segments = [];

        foreach ($rows as $row) {
            $length = max(0, $circumference * ((float) $row['percent'] / 100));
            $visible = max(0.5, $length - 2.5);
            $segments[] = [
                'color' => $row['color'],
                'dasharray' => number_format($visible, 2, '.', '').' '.number_format($circumference - $visible, 2, '.', ''),
                'dashoffset' => -$offset,
            ];
            $offset += $length;
        }

        return $segments;
    }
}
