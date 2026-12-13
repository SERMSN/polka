<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Models\DailySellerMetric;
use App\Models\Marketplace;
use App\Models\Seller;
use App\Services\Analytics\DashboardMetricsService;
use App\Support\Charts\SvgChart;
use App\Support\Filters\PeriodFilter;
use App\Support\Money\Money;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

final class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.seller.dashboard';

    protected static ?string $title = 'Обзор';

    protected static ?string $navigationLabel = 'Обзор';

    protected static ?int $navigationSort = -10;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::overview();
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return null;
    }

    protected function getViewData(): array
    {
        return $this->dashboardData();
    }

    /**
     * @return array<string, mixed>
     */
    private function dashboardData(): array
    {
        $tenant = Filament::getTenant();
        $seller = $tenant instanceof Seller ? $tenant : null;
        $filter = PeriodFilter::fromRequest();
        $period = $filter->days();
        $endDate = $filter->isCustom ? $filter->to : null;
        $marketplace = $this->marketplace();
        $service = app(DashboardMetricsService::class);

        $summary = $seller ? $service->summary($seller, $period, $marketplace?->id, $endDate) : $this->emptySummary($period);
        $series = $summary['series'];
        $revenueRubles = array_map(static fn (int $value): float => Money::rubles($value), $series['revenue']);
        $profitRubles = array_map(static fn (int $value): float => Money::rubles($value), $series['profit']);
        $max = max(1, max([...$revenueRubles, ...$profitRubles]));
        $max = max(100_000, (int) (ceil($max / 50_000) * 50_000));

        $previousPoints = SvgChart::points($summary['previous_series']['revenue'], 44, 850, 14, 234, $max * 100);
        $revenuePoints = SvgChart::points($series['revenue'], 44, 850, 14, 234, $max * 100);
        $profitPoints = SvgChart::points($series['profit'], 44, 850, 14, 234, $max * 100);
        $tooltipIndex = max(0, min((int) round(count($series['revenue']) * 0.7), count($series['revenue']) - 1));

        $chartPoints = collect($series['labels'])->map(fn (string $label, int $index): array => [
            'x' => round($revenuePoints[$index][0] ?? 0, 2),
            'revenueY' => round($revenuePoints[$index][1] ?? 0, 2),
            'profitY' => round($profitPoints[$index][1] ?? 0, 2),
            'label' => $label,
            'revenue' => Money::format($series['revenue'][$index] ?? 0),
            'profit' => Money::format($series['profit'][$index] ?? 0),
        ])->values()->all();

        $structure = $seller ? $service->revenueStructure($seller, $period, $marketplace?->id, $endDate) : [];

        $goalTarget = (int) ($seller?->settings['revenue_goal'] ?? 0);
        $monthStart = CarbonImmutable::now()->startOfMonth();
        $monthRevenue = $seller
            ? (int) DailySellerMetric::query()
                ->where('seller_id', $seller->id)
                ->whereBetween('date', [$monthStart->toDateString(), CarbonImmutable::today()->toDateString()])
                ->sum('revenue')
            : 0;

        return [
            'seller' => $seller,
            'userName' => (string) (auth()->user()?->name ?? ''),
            'today' => CarbonImmutable::now()->locale('ru')->translatedFormat('l, j F'),
            'trialEndsAt' => $seller?->trial_ends_at,
            'trialDaysLeft' => $seller?->trial_ends_at !== null
                ? (int) now()->startOfDay()->diffInDays($seller->trial_ends_at->startOfDay(), false)
                : null,
            'period' => $period,
            'periodLabel' => mb_strtolower($filter->label()),
            'marketplace' => $marketplace,
            'accountsCount' => $seller ? $service->accountsCount($seller) : 0,
            'updatedAt' => $this->updatedAt($seller),
            'summary' => $summary,
            'kpis' => $this->kpis($summary),
            'chart' => [
                'max' => $max,
                'previousPath' => SvgChart::smoothPath($previousPoints),
                'revenuePath' => SvgChart::smoothPath($revenuePoints),
                'profitPath' => SvgChart::smoothPath($profitPoints),
                'areaPath' => SvgChart::areaPath($revenuePoints, 248),
                'xLabels' => $this->xLabels($series['labels']),
                'grid' => collect(range(4, 0))->map(fn (int $index): array => [
                    'y' => 14 + (4 - $index) * 55,
                    'label' => number_format($max * $index / 4, 0, ',', ' '),
                ])->all(),
                'points' => $chartPoints,
                'index' => $tooltipIndex,
                'tooltip' => [
                    'label' => $series['labels'][$tooltipIndex] ?? '',
                    'revenue' => Money::format($series['revenue'][$tooltipIndex] ?? 0),
                    'profit' => Money::format($series['profit'][$tooltipIndex] ?? 0),
                    'left' => $revenuePoints[$tooltipIndex][0] ?? 596,
                ],
            ],
            'structure' => $structure,
            'donutSegments' => SvgChart::donutSegments($structure),
            'goal' => [
                'target' => $goalTarget,
                'revenue' => $monthRevenue,
                'percent' => $goalTarget > 0 ? round($monthRevenue / $goalTarget * 100, 1) : 0.0,
                'month' => CarbonImmutable::now()->locale('ru')->translatedFormat('F'),
            ],
            'abc' => $seller ? $service->abcAnalysis($seller, $period, $marketplace?->id, $endDate) : [],
            'feed' => $this->buildFeed($summary),
            'topProducts' => $seller ? $service->topProducts($seller, $period, $marketplace?->id, 6) : [],
            'channels' => $seller ? $service->channelBreakdown($seller, $period, $marketplace?->id, $endDate) : [],
            'stockSummary' => $seller ? $service->stockSummary($seller) : ['available' => 0, 'transit' => 0, 'deficit' => 0, 'average_days' => 0.0],
            'accountBreakdown' => $seller ? $service->accountBreakdown($seller, $period, $marketplace?->id, $endDate) : [],
            'alerts' => $seller ? $service->attention($seller) : [],
            'formatMoney' => Money::format(...),
            'formatCompact' => Money::formatCompact(...),
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return list<array{title: string, hint: string, delta: string, tone: string}>
     */
    private function buildFeed(array $summary): array
    {
        $previous = $summary['previous'];
        $deltas = $summary['deltas'];
        $marginDiff = round((float) $summary['margin'] - (float) $previous['margin'], 1);
        $drrDiff = round((float) $summary['drr'] - (float) $previous['drr'], 1);

        return [
            [
                'title' => 'Выручка',
                'hint' => 'к прошлому периоду',
                'delta' => $this->signedPercent((float) $deltas['revenue']),
                'tone' => $deltas['revenue'] >= 0 ? 'green' : 'red',
            ],
            [
                'title' => 'Чистая прибыль',
                'hint' => 'к прошлому периоду',
                'delta' => $this->signedPercent((float) $deltas['net_profit']),
                'tone' => $deltas['net_profit'] >= 0 ? 'green' : 'red',
            ],
            [
                'title' => 'Маржа',
                'hint' => 'сейчас '.number_format((float) $summary['margin'], 1, ',', ' ').'%',
                'delta' => $this->signedPoints($marginDiff),
                'tone' => $marginDiff >= 0 ? 'green' : 'red',
            ],
            [
                'title' => 'ДРР',
                'hint' => 'сейчас '.number_format((float) $summary['drr'], 1, ',', ' ').'%',
                'delta' => $this->signedPoints($drrDiff),
                'tone' => $drrDiff <= 0 ? 'green' : 'red',
            ],
        ];
    }

    private function signedPercent(float $value): string
    {
        return ($value > 0 ? '+' : ($value < 0 ? '−' : '')).number_format(abs($value), 1, ',', ' ').'%';
    }

    private function signedPoints(float $value): string
    {
        return ($value > 0 ? '+' : ($value < 0 ? '−' : '')).number_format(abs($value), 1, ',', ' ').' п.п.';
    }

    private function updatedAt(?Seller $seller): string
    {
        $lastSync = $seller?->accounts()->max('last_success_at');

        return $lastSync ? CarbonImmutable::parse($lastSync)->format('H:i') : now()->format('H:i');
    }

    private function period(): int
    {
        $period = (int) request()->query('period', 30);

        return in_array($period, [7, 30, 90], true) ? $period : 30;
    }

    private function marketplace(): ?Marketplace
    {
        $code = (string) request()->query('marketplace', '');

        if ($code === '') {
            return null;
        }

        return Marketplace::query()->where('code', $code)->where('is_active', true)->first();
    }

    private function periodLabel(int $period, ?string $endDate = null): string
    {
        $end = $endDate !== null ? CarbonImmutable::parse($endDate) : CarbonImmutable::today();
        $start = $end->subDays($period - 1);

        return $start->translatedFormat('j').'–'.$end->translatedFormat('j F');
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return list<array<string, mixed>>
     */
    private function kpis(array $summary): array
    {
        $series = $summary['series'];
        $delta = static fn (float $value): string => ($value >= 0 ? '+' : '').number_format($value, 1, ',', ' ').'%';
        $class = static fn (float $value): string => $value >= 0 ? 'up' : 'down';

        return [
            ['label' => 'Выручка', 'value' => Money::format($summary['revenue'], false), 'unit' => '₽', 'delta' => $delta($summary['deltas']['revenue']), 'class' => $class($summary['deltas']['revenue']), 'spark' => SvgChart::sparkline($series['revenue'], 220, 48), 'spark_area' => SvgChart::sparklineArea($series['revenue'], 220, 48), 'color' => '#4f46e5'],
            ['label' => 'Заказы', 'value' => number_format($summary['orders'], 0, ',', ' '), 'unit' => null, 'delta' => $delta($summary['deltas']['orders']), 'class' => $class($summary['deltas']['orders']), 'spark' => SvgChart::sparkline($series['orders'], 220, 48), 'spark_area' => SvgChart::sparklineArea($series['orders'], 220, 48), 'color' => '#0e9f6a'],
            ['label' => 'Средний чек', 'value' => Money::format($summary['average_order_value'], false), 'unit' => '₽', 'delta' => $delta($summary['deltas']['average_order_value']), 'class' => $class($summary['deltas']['average_order_value']), 'spark' => SvgChart::sparkline($series['average'], 220, 48), 'spark_area' => SvgChart::sparklineArea($series['average'], 220, 48), 'color' => '#4f46e5'],
            ['label' => 'Чистая прибыль', 'value' => Money::format($summary['net_profit'], false), 'unit' => '₽', 'delta' => $delta($summary['deltas']['net_profit']), 'class' => $class($summary['deltas']['net_profit']), 'spark' => SvgChart::sparkline($series['profit'], 220, 48), 'spark_area' => SvgChart::sparklineArea($series['profit'], 220, 48), 'color' => '#d9453d'],
        ];
    }

    /**
     * @param  list<string>  $labels
     * @return list<string>
     */
    private function xLabels(array $labels): array
    {
        $count = count($labels);

        if ($count === 0) {
            return [];
        }

        return collect([0, 0.25, 0.5, 0.75, 1])
            ->map(fn (float $ratio): string => $labels[(int) floor(($count - 1) * $ratio)] ?? '')
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySummary(int $period): array
    {
        $zero = array_fill(0, $period, 0);

        return [
            'revenue' => 0,
            'orders' => 0,
            'average_order_value' => 0,
            'net_profit' => 0,
            'margin' => 0.0,
            'drr' => 0.0,
            'buyout' => 0.0,
            'deltas' => ['revenue' => 0.0, 'orders' => 0.0, 'average_order_value' => 0.0, 'net_profit' => 0.0],
            'series' => ['labels' => array_fill(0, $period, ''), 'revenue' => $zero, 'profit' => $zero, 'orders' => $zero, 'average' => $zero],
            'period' => ['start' => '', 'end' => '', 'days' => $period],
        ];
    }
}
