<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Models\FinanceTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Support\Filters\PeriodFilter;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Support\Htmlable;

final class ReportsPage extends Page
{
    protected static ?string $title = 'Отчёты';

    protected static ?string $navigationLabel = 'Отчёты';

    protected static ?string $slug = 'reports';

    protected static \UnitEnum|string|null $navigationGroup = 'Инструменты';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.seller.reports';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::reports();
    }

    /**
     * @return array<string, int>
     */
    protected function getViewData(): array
    {
        $seller = Filament::getTenant();
        $filter = PeriodFilter::fromRequest();

        $sellerId = $seller instanceof Seller ? $seller->id : 0;
        $range = [$filter->from->toDateString(), $filter->to->endOfDay()->toDateTimeString()];

        return [
            'periodLabel' => $filter->label(),
            'from' => $filter->from->toDateString(),
            'to' => $filter->to->toDateString(),
            'ordersCount' => Order::query()->where('seller_id', $sellerId)->whereBetween('ordered_at', $range)->count(),
            'productsCount' => Product::query()->where('seller_id', $sellerId)->count(),
            'financeCount' => FinanceTransaction::query()->where('seller_id', $sellerId)->whereBetween('occurred_at', $range)->count(),
            'lastExports' => collect(['orders', 'products', 'finance'])
                ->mapWithKeys(fn (string $type): array => [
                    $type => Cache::get('seller-report:last:'.$sellerId.':'.$type),
                ])
                ->all(),
        ];
    }
}
