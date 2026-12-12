<?php

declare(strict_types=1);

namespace App\Filament\Seller\Widgets;

use App\Models\Seller;
use App\Services\Analytics\DashboardMetricsService;
use App\Support\Money\Money;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

final class RevenueProfitChartWidget extends ChartWidget
{
    protected static ?bool $isLazyLoaded = false;

    use InteractsWithPageFilters;

    protected ?string $heading = 'Выручка и чистая прибыль';

    protected ?string $description = 'по дням';

    protected ?string $maxHeight = '320px';

    protected int|string|array $columnSpan = 2;

    protected function getData(): array
    {
        $seller = $this->seller();

        if (! $seller) {
            return ['datasets' => [], 'labels' => []];
        }

        $data = app(DashboardMetricsService::class)->summary($seller, $this->days(), $this->marketplaceId());

        return [
            'datasets' => [
                [
                    'label' => 'Выручка',
                    'data' => array_map(fn (int $value): float => Money::rubles($value), $data['series']['revenue']),
                    'borderColor' => '#4F46E5',
                    'backgroundColor' => 'rgba(79, 70, 229, .12)',
                    'fill' => true,
                    'tension' => 0.35,
                    'pointRadius' => 0,
                    'borderWidth' => 2,
                ],
                [
                    'label' => 'Чистая прибыль',
                    'data' => array_map(fn (int $value): float => Money::rubles($value), $data['series']['profit']),
                    'borderColor' => '#0E9F6A',
                    'backgroundColor' => 'rgba(14, 159, 106, .08)',
                    'fill' => false,
                    'tension' => 0.35,
                    'pointRadius' => 0,
                    'borderWidth' => 2,
                ],
            ],
            'labels' => $data['series']['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => true, 'position' => 'top', 'align' => 'end', 'labels' => ['color' => '#8E949D']]],
            'scales' => [
                'y' => ['beginAtZero' => true, 'grid' => ['color' => 'rgba(127, 127, 127, .16)'], 'border' => ['display' => false], 'ticks' => ['color' => '#8E949D']],
                'x' => ['grid' => ['display' => false], 'border' => ['display' => false], 'ticks' => ['color' => '#8E949D']],
            ],
        ];
    }

    private function seller(): ?Seller
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Seller ? $tenant : null;
    }

    private function days(): int
    {
        $days = (int) ($this->pageFilters['period'] ?? 30);

        return in_array($days, [7, 30, 90], true) ? $days : 30;
    }

    private function marketplaceId(): ?int
    {
        $value = $this->pageFilters['marketplace_id'] ?? null;

        return filled($value) ? (int) $value : null;
    }

    protected function getPollingInterval(): ?string
    {
        return null;
    }
}
