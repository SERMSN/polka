<?php

declare(strict_types=1);

namespace App\Filament\Seller\Widgets;

use App\Models\Seller;
use App\Services\Analytics\DashboardMetricsService;
use App\Support\Money\Money;
use Filament\Facades\Filament;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

final class TopProductsWidget extends Widget
{
    protected static ?bool $isLazyLoaded = false;

    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.top-products';

    protected int|string|array $columnSpan = 2;

    protected static ?int $sort = 4;

    protected function getViewData(): array
    {
        $tenant = Filament::getTenant();
        $seller = $tenant instanceof Seller ? $tenant : null;

        if (! $seller) {
            return ['products' => [], 'formatMoney' => Money::format(...)];
        }

        $products = app(DashboardMetricsService::class)->topProducts(
            $seller,
            $this->days(),
            $this->marketplaceId(),
        );

        return [
            'products' => $products,
            'formatMoney' => Money::format(...),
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
}
