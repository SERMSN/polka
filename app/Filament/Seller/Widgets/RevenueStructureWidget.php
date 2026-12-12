<?php

declare(strict_types=1);

namespace App\Filament\Seller\Widgets;

use App\Models\Seller;
use App\Services\Analytics\DashboardMetricsService;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

final class RevenueStructureWidget extends ChartWidget
{
    protected static ?bool $isLazyLoaded = false;

    use InteractsWithPageFilters;

    protected ?string $heading = 'Структура выручки';

    protected ?string $description = 'по категориям';

    protected ?string $maxHeight = '240px';

    protected int|string|array $columnSpan = 1;

    protected static ?int $sort = 5;

    protected function getData(): array
    {
        $tenant = Filament::getTenant();
        $seller = $tenant instanceof Seller ? $tenant : null;

        if (! $seller) {
            return ['datasets' => [], 'labels' => []];
        }

        $rows = app(DashboardMetricsService::class)->revenueStructure($seller, $this->days(), $this->marketplaceId());

        return [
            'datasets' => [[
                'data' => array_map(fn (array $row): float => (float) $row['revenue'], $rows),
                'backgroundColor' => array_map(fn (array $row): string => $row['color'], $rows),
                'borderWidth' => 0,
                'spacing' => 2,
            ]],
            'labels' => array_map(fn (array $row): string => $row['label'], $rows),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '72%',
            'plugins' => ['legend' => ['display' => true, 'position' => 'right', 'labels' => ['color' => '#8E949D']]],
        ];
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
