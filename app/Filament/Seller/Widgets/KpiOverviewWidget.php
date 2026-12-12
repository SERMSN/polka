<?php

declare(strict_types=1);

namespace App\Filament\Seller\Widgets;

use App\Models\Seller;
use App\Services\Analytics\DashboardMetricsService;
use App\Support\Money\Money;
use Filament\Facades\Filament;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class KpiOverviewWidget extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $seller = $this->seller();

        if (! $seller) {
            return [];
        }

        $data = app(DashboardMetricsService::class)->summary(
            $seller,
            $this->days(),
            $this->marketplaceId(),
        );

        return [
            Stat::make('Выручка', Money::format($data['revenue']))
                ->description($this->deltaLabel($data['deltas']['revenue']))
                ->descriptionIcon($data['deltas']['revenue'] >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($data['deltas']['revenue'] >= 0 ? 'success' : 'danger')
                ->chart($data['series']['revenue']),
            Stat::make('Заказы', number_format($data['orders'], 0, ',', ' '))
                ->description($this->deltaLabel($data['deltas']['orders']))
                ->descriptionIcon($data['deltas']['orders'] >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($data['deltas']['orders'] >= 0 ? 'success' : 'danger')
                ->chart(array_map(fn (int $v): int => (int) round($v / 1000), $data['series']['revenue'])),
            Stat::make('Средний чек', Money::format($data['average_order_value']))
                ->description($this->deltaLabel($data['deltas']['average_order_value']))
                ->descriptionIcon($data['deltas']['average_order_value'] >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($data['deltas']['average_order_value'] >= 0 ? 'success' : 'danger')
                ->chart($data['series']['profit']),
            Stat::make('Чистая прибыль', Money::format($data['net_profit']))
                ->description($this->deltaLabel($data['deltas']['net_profit']).' · маржа '.number_format($data['margin'], 1, ',', ' ').'%')
                ->descriptionIcon($data['deltas']['net_profit'] >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($data['deltas']['net_profit'] >= 0 ? 'success' : 'danger')
                ->chart($data['series']['profit']),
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

    private function deltaLabel(float $delta): string
    {
        return ($delta >= 0 ? '+' : '').number_format($delta, 1, ',', ' ').'% к прошлому периоду';
    }

    protected function getPollingInterval(): ?string
    {
        return null;
    }
}
