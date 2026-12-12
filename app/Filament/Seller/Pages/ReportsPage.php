<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Models\FinanceTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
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
        $period = (int) request()->query('period', 30);
        $period = in_array($period, [7, 30, 90], true) ? $period : 30;
        $since = now()->subDays($period);

        $sellerId = $seller instanceof Seller ? $seller->id : 0;

        return [
            'period' => $period,
            'ordersCount' => Order::query()->where('seller_id', $sellerId)->where('ordered_at', '>=', $since)->count(),
            'productsCount' => Product::query()->where('seller_id', $sellerId)->count(),
            'financeCount' => FinanceTransaction::query()->where('seller_id', $sellerId)->where('occurred_at', '>=', $since)->count(),
        ];
    }
}
