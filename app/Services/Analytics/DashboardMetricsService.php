<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Models\Alert;
use App\Models\DailyAccountMetric;
use App\Models\DailyProductMetric;
use App\Models\DailySellerMetric;
use App\Models\MarketplaceAccount;
use App\Models\Stock;
use App\Models\Seller;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class DashboardMetricsService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(Seller $seller, int $days = 30, ?int $marketplaceId = null, ?CarbonImmutable $endDate = null): array
    {
        $end = $endDate ?? $this->latestDate($seller, $marketplaceId);
        $start = $end->subDays($days - 1);
        $previousStart = $start->subDays($days);
        $previousEnd = $start->subDay();

        $current = $this->rows($seller, $start, $end, $marketplaceId);
        $previous = $this->rows($seller, $previousStart, $previousEnd, $marketplaceId);

        $revenue = (int) $current->sum('revenue');
        $orders = (int) $current->sum('orders_count');
        $profit = (int) $current->sum('net_profit');
        $previousRevenue = (int) $previous->sum('revenue');
        $previousOrders = (int) $previous->sum('orders_count');
        $previousProfit = (int) $previous->sum('net_profit');
        $units = (int) $current->sum('units_sold');
        $returned = (int) $current->sum('units_returned');
        $ads = (int) $current->sum('ads_spend');

        return [
            'revenue' => $revenue,
            'orders' => $orders,
            'average_order_value' => $orders > 0 ? intdiv($revenue, $orders) : 0,
            'net_profit' => $profit,
            'margin' => $revenue > 0 ? round($profit / $revenue * 100, 1) : 0.0,
            'drr' => $revenue > 0 ? round($ads / $revenue * 100, 1) : 0.0,
            'buyout' => $units > 0 ? round(($units - $returned) / $units * 100, 1) : 0.0,
            'previous' => [
                'revenue' => $previousRevenue,
                'profit' => $previousProfit,
                'orders' => $previousOrders,
                'margin' => $previousRevenue > 0 ? round($previousProfit / $previousRevenue * 100, 1) : 0.0,
                'drr' => $previousRevenue > 0 ? round((int) $previous->sum('ads_spend') / $previousRevenue * 100, 1) : 0.0,
            ],
            'deltas' => [
                'revenue' => $this->delta($revenue, $previousRevenue),
                'orders' => $this->delta($orders, $previousOrders),
                'average_order_value' => $this->delta(
                    $orders > 0 ? intdiv($revenue, $orders) : 0,
                    $previousOrders > 0 ? intdiv($previousRevenue, $previousOrders) : 0,
                ),
                'net_profit' => $this->delta($profit, $previousProfit),
            ],
            'ads' => $ads,
            'series' => $this->series($current, $start, $end),
            'previous_series' => $this->series($previous, $previousStart, $previousEnd),
            'period' => ['start' => $start->toDateString(), 'end' => $end->toDateString(), 'days' => $days],
        ];
    }

    /**
     * @return array{a: array{count: int, revenue: int, share: float}, b: array{count: int, revenue: int, share: float}, c: array{count: int, revenue: int, share: float}, total: int, top: list<array{name: string, share: float}>}
     */
    public function abcAnalysis(Seller $seller, int $days = 30, ?int $marketplaceId = null, ?CarbonImmutable $endDate = null): array
    {
        $end = $endDate ?? $this->latestDate($seller, $marketplaceId);
        $start = $end->subDays($days - 1);

        $rows = DB::table('daily_product_metrics as m')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->where('m.seller_id', $seller->id)
            ->whereBetween('m.date', [$start->toDateString(), $end->toDateString()])
            ->when($marketplaceId !== null, fn ($query) => $query->where('p.marketplace_id', $marketplaceId))
            ->selectRaw('p.name as name, SUM(m.revenue) as revenue')
            ->groupBy('p.id', 'p.name')
            ->orderByDesc('revenue')
            ->get();

        $total = (int) $rows->sum('revenue');
        $groups = ['a' => ['count' => 0, 'revenue' => 0], 'b' => ['count' => 0, 'revenue' => 0], 'c' => ['count' => 0, 'revenue' => 0]];
        $cumulative = 0.0;
        $top = [];

        foreach ($rows as $row) {
            $revenue = (int) $row->revenue;
            $cumulative += $total > 0 ? $revenue / $total * 100 : 0;

            $group = $cumulative <= 80 ? 'a' : ($cumulative <= 95 ? 'b' : 'c');

            $groups[$group]['count']++;
            $groups[$group]['revenue'] += $revenue;

            if ($group === 'a' && count($top) < 3) {
                $top[] = ['name' => (string) $row->name, 'share' => $total > 0 ? round($revenue / $total * 100, 1) : 0.0];
            }
        }

        return [
            'a' => [...$groups['a'], 'share' => $total > 0 ? round($groups['a']['revenue'] / $total * 100, 1) : 0.0],
            'b' => [...$groups['b'], 'share' => $total > 0 ? round($groups['b']['revenue'] / $total * 100, 1) : 0.0],
            'c' => [...$groups['c'], 'share' => $total > 0 ? round($groups['c']['revenue'] / $total * 100, 1) : 0.0],
            'total' => $total,
            'top' => $top,
        ];
    }

    /**
     * @return list<array{code: string, name: string, revenue: int, profit: int, percent: float}>
     */
    public function channelBreakdown(Seller $seller, int $days = 30, ?int $marketplaceId = null, ?CarbonImmutable $endDate = null): array
    {
        $end = $endDate ?? $this->latestDate($seller, $marketplaceId);
        $start = $end->subDays($days - 1);

        $rows = DB::table('daily_product_metrics as m')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->join('marketplaces as mp', 'mp.id', '=', 'p.marketplace_id')
            ->where('m.seller_id', $seller->id)
            ->whereBetween('m.date', [$start->toDateString(), $end->toDateString()])
            ->when($marketplaceId !== null, fn ($query) => $query->where('mp.id', $marketplaceId))
            ->selectRaw('mp.code as code, mp.name as name, SUM(m.revenue) as revenue, SUM(m.net_profit) as profit')
            ->groupBy('mp.code', 'mp.name')
            ->orderByDesc('revenue')
            ->get();

        $total = (int) $rows->sum('revenue');

        return $rows->map(fn ($row): array => [
            'code' => (string) $row->code,
            'name' => (string) $row->name,
            'revenue' => (int) $row->revenue,
            'profit' => (int) $row->profit,
            'percent' => $total > 0 ? round((int) $row->revenue / $total * 100, 1) : 0.0,
        ])->all();
    }

    /**
     * @return list<array{name: string, code: string, revenue: int, profit: int, margin: float, share: float}>
     */
    public function accountBreakdown(Seller $seller, int $days = 30, ?int $marketplaceId = null, ?CarbonImmutable $endDate = null): array
    {
        $end = $endDate ?? $this->latestDate($seller, $marketplaceId);
        $start = $end->subDays($days - 1);

        $rows = DB::table('daily_account_metrics as m')
            ->join('marketplace_accounts as a', 'a.id', '=', 'm.marketplace_account_id')
            ->join('marketplaces as mp', 'mp.id', '=', 'a.marketplace_id')
            ->where('m.seller_id', $seller->id)
            ->whereBetween('m.date', [$start->toDateString(), $end->toDateString()])
            ->when($marketplaceId !== null, fn ($query) => $query->where('mp.id', $marketplaceId))
            ->selectRaw('a.name as name, mp.code as code, SUM(m.revenue) as revenue, SUM(m.net_profit) as profit')
            ->groupBy('a.name', 'mp.code')
            ->orderByDesc('revenue')
            ->get();

        $total = (int) $rows->sum('revenue');

        return $rows->map(fn ($row): array => [
            'name' => (string) $row->name,
            'code' => (string) $row->code,
            'revenue' => (int) $row->revenue,
            'profit' => (int) $row->profit,
            'margin' => (int) $row->revenue > 0 ? round((int) $row->profit / (int) $row->revenue * 100, 1) : 0.0,
            'share' => $total > 0 ? round((int) $row->revenue / $total * 100, 1) : 0.0,
        ])->all();
    }

    /**
     * @return array{available: int, transit: int, deficit: int, average_days: float}
     */
    public function stockSummary(Seller $seller): array
    {
        $query = Stock::query()->where('seller_id', $seller->id);

        return [
            'available' => (int) (clone $query)->sum('available_quantity'),
            'transit' => (int) (clone $query)->sum('in_transit_quantity'),
            'deficit' => (clone $query)->where('days_of_stock', '<', 7)->count(),
            'average_days' => round((float) (clone $query)->avg('days_of_stock'), 1),
        ];
    }

    public function latestDate(Seller $seller, ?int $marketplaceId = null): CarbonImmutable
    {
        $query = $marketplaceId === null
            ? DailySellerMetric::query()->where('seller_id', $seller->id)
            : DailyAccountMetric::query()
                ->where('seller_id', $seller->id)
                ->whereHas('account', fn ($query) => $query->where('marketplace_id', $marketplaceId));

        $latest = $query->max('date');

        if ($latest === null) {
            return CarbonImmutable::today();
        }

        $date = CarbonImmutable::parse($latest);

        return $date->greaterThan(CarbonImmutable::today()) ? CarbonImmutable::today() : $date;
    }

    /**
     * @return Collection<int, DailySellerMetric|DailyAccountMetric>
     */
    private function rows(Seller $seller, CarbonImmutable $start, CarbonImmutable $end, ?int $marketplaceId): Collection
    {
        if ($marketplaceId === null) {
            return DailySellerMetric::query()
                ->where('seller_id', $seller->id)
                ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->orderBy('date')
                ->get();
        }

        return DailyAccountMetric::query()
            ->where('seller_id', $seller->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereHas('account', fn ($query) => $query->where('marketplace_id', $marketplaceId))
            ->orderBy('date')
            ->get();
    }

    /**
     * @param  Collection<int, DailySellerMetric|DailyAccountMetric>  $rows
     * @return array{labels: list<string>, revenue: list<int>, profit: list<int>, orders: list<int>, average: list<int>}
     */
    private function series(Collection $rows, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $byDate = $rows->groupBy(fn ($row): string => $row->date->toDateString());
        $labels = [];
        $revenue = [];
        $profit = [];
        $orders = [];
        $average = [];

        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            $key = $date->toDateString();
            $day = $byDate->get($key);
            $dayRevenue = (int) ($day?->sum('revenue') ?? 0);
            $dayOrders = (int) ($day?->sum('orders_count') ?? 0);

            $labels[] = $date->translatedFormat('j M');
            $revenue[] = $dayRevenue;
            $profit[] = (int) ($day?->sum('net_profit') ?? 0);
            $orders[] = $dayOrders;
            $average[] = $dayOrders > 0 ? intdiv($dayRevenue, $dayOrders) : 0;
        }

        return compact('labels', 'revenue', 'profit', 'orders', 'average');
    }

    private function delta(int|float $current, int|float $previous): float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round(($current - $previous) / abs($previous) * 100, 1);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function topProducts(Seller $seller, int $days = 30, ?int $marketplaceId = null, int $limit = 4): array
    {
        $end = $this->latestDate($seller, $marketplaceId);
        $start = $end->subDays($days - 1);

        $rows = DailyProductMetric::query()
            ->with(['product.stocks', 'product.marketplace'])
            ->selectRaw('product_id, SUM(revenue) as revenue, SUM(units_sold) as units_sold, SUM(ads_spend) as ads_spend, AVG(stock_days) as stock_days')
            ->where('seller_id', $seller->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->when($marketplaceId, fn ($query) => $query->whereHas('product', fn ($q) => $q->where('marketplace_id', $marketplaceId)))
            ->groupBy('product_id')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();

        return $rows->map(function (DailyProductMetric $row): array {
            $product = $row->product;

            $stockDays = $row->stock_days !== null ? (float) $row->stock_days : null;

            return [
                'product' => $product,
                'revenue' => (int) $row->revenue,
                'units' => (int) $row->units_sold,
                'margin' => $product?->marginPercent(),
                'stock' => $product?->availableStock() ?? 0,
                'drr' => (int) $row->revenue > 0 ? round((int) $row->ads_spend / (int) $row->revenue * 100, 1) : 0.0,
                'stock_days' => $stockDays,
                'stock_width' => $stockDays !== null ? (int) min(100, max(8, round($stockDays / 60 * 100))) : 0,
                'stock_tone' => $stockDays !== null && $stockDays < 7 ? 'red' : ($stockDays !== null && $stockDays < 14 ? 'amber' : 'green'),
            ];
        })->all();
    }

    /**
     * @return list<array{label: string, revenue: int, percent: float, color: string}>
     */
    public function revenueStructure(Seller $seller, int $days = 30, ?int $marketplaceId = null, ?CarbonImmutable $endDate = null): array
    {
        $end = $endDate ?? $this->latestDate($seller, $marketplaceId);
        $start = $end->subDays($days - 1);

        $rows = DB::table('daily_product_metrics as m')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->leftJoin('marketplace_categories as c', 'c.id', '=', 'p.category_id')
            ->where('m.seller_id', $seller->id)
            ->whereBetween('m.date', [$start->toDateString(), $end->toDateString()])
            ->when($marketplaceId, fn ($query) => $query->where('p.marketplace_id', $marketplaceId))
            ->selectRaw("COALESCE(c.name, 'Без категории') as category, SUM(m.revenue) as revenue")
            ->groupBy('category')
            ->orderByDesc('revenue')
            ->limit(6)
            ->get();

        $total = max(1, (int) $rows->sum('revenue'));
        $colors = ['#4F46E5', '#0E9F6A', '#F0A028', '#D6D2FB', '#A6AAB1', '#2FA8D8'];

        return $rows->values()->map(fn ($row, int $index): array => [
            'label' => (string) $row->category,
            'revenue' => (int) $row->revenue,
            'percent' => round((int) $row->revenue / $total * 100, 1),
            'color' => $colors[$index] ?? '#A6AAB1',
        ])->all();
    }

    /**
     * @return list<Alert>
     */
    public function attention(Seller $seller, int $limit = 3): array
    {
        return Alert::query()
            ->where('seller_id', $seller->id)
            ->whereNull('resolved_at')
            ->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'warning' THEN 2 ELSE 3 END")
            ->latest()
            ->limit($limit)
            ->get()
            ->all();
    }

    public function accountsCount(Seller $seller): int
    {
        return MarketplaceAccount::query()->where('seller_id', $seller->id)->count();
    }
}
