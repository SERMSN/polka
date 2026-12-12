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
    /**
     * Водопад «из чего складывается прибыль»: выручка, расходы по статьям, прибыль.
     *
     * @param  list<array{label: string, value: int, kind?: string, display?: string}>  $steps
     */
    public static function waterfall(array $steps, int $width = 720, int $height = 280): string
    {
        if ($steps === []) {
            return '';
        }

        $padTop = 26.0;
        $padBottom = 28.0;
        $padX = 6.0;
        $plotHeight = $height - $padTop - $padBottom;
        $slot = ($width - $padX * 2) / count($steps);
        $barWidth = min(58.0, $slot * 0.62);

        $cumulative = 0.0;
        $bars = [];

        foreach (array_values($steps) as $index => $step) {
            $value = (float) $step['value'];
            $kind = $step['kind'] ?? 'delta';

            if ($kind === 'total') {
                $start = min(0.0, $value);
                $end = max(0.0, $value);

                if ($index === 0) {
                    $cumulative = $value;
                }
            } else {
                $start = $cumulative;
                $end = $cumulative + $value;
                $cumulative = $end;
            }

            $bars[] = [
                'label' => (string) $step['label'],
                'display' => (string) ($step['display'] ?? number_format($value, 0, ',', ' ')),
                'start' => $start,
                'end' => $end,
                'kind' => $kind,
                'index' => $index,
            ];
        }

        $max = 0.0;
        $min = 0.0;

        foreach ($bars as $bar) {
            $max = max($max, $bar['start'], $bar['end']);
            $min = min($min, $bar['start'], $bar['end']);
        }

        $max = max($max, 1.0);
        $range = max($max - $min, 1.0);
        $y = static fn (float $value): float => $padTop + (1 - ($value - $min) / $range) * $plotHeight;

        $last = count($bars) - 1;
        $svg = '<svg viewBox="0 0 '.$width.' '.$height.'" width="100%" role="img" aria-label="Из чего складывается прибыль">';

        $baseline = $y(0);
        $svg .= sprintf(
            '<line x1="%1$s" y1="%2$.1f" x2="%3$s" y2="%2$.1f" stroke="var(--polka-line)" stroke-dasharray="3 4"/>',
            $padX,
            $baseline,
            $width - $padX,
        );

        foreach ($bars as $position => $bar) {
            $x = $padX + $position * $slot + ($slot - $barWidth) / 2;
            $top = $y(max($bar['start'], $bar['end']));
            $bottom = $y(min($bar['start'], $bar['end']));
            $heightValue = max(2.0, $bottom - $top);

            $color = match (true) {
                $bar['kind'] === 'total' && $bar['index'] === 0 => 'var(--polka-indigo)',
                $bar['kind'] === 'total' => $bar['end'] >= 0 ? 'var(--polka-green)' : 'var(--polka-red)',
                default => 'var(--polka-waterfall)',
            };

            $svg .= sprintf(
                '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="3" fill="%s"/>',
                $x,
                $top,
                $barWidth,
                $heightValue,
                $color,
            );

            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="10" fill="var(--polka-muted)">%s</text>',
                $x + $barWidth / 2,
                $top - 6,
                htmlspecialchars($bar['display'], ENT_QUOTES),
            );

            $svg .= sprintf(
                '<text x="%.1f" y="%d" text-anchor="middle" font-size="10" fill="var(--polka-faint)">%s</text>',
                $x + $barWidth / 2,
                $height - 8,
                htmlspecialchars($bar['label'], ENT_QUOTES),
            );

            if ($position < $last) {
                $next = $bars[$position + 1];
                $lineY = $y($bar['end']);

                $svg .= sprintf(
                    '<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="var(--polka-line)" stroke-dasharray="2 3"/>',
                    $x + $barWidth,
                    $lineY,
                    $x + $slot,
                    $lineY,
                );
            }
        }

        return $svg.'</svg>';
    }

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
