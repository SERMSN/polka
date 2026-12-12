<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Models\DailyProductMetric;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class UnitEconomics
{
    /**
     * Расчёт юнит-экономики товара по одной единице. Все суммы — в копейках.
     *
     * @return array{
     *     price: int,
     *     cost: int,
     *     commission: int,
     *     logistics: int,
     *     storage: int,
     *     ads: int,
     *     tax: int,
     *     profit: int,
     *     margin: float,
     *     roi: float,
     *     break_even_price: int
     * }
     */
    public function forProduct(Product $product, int $adsSpend = 0, int $unitsSold = 0): array
    {
        $price = (int) $product->price;
        $cost = (int) ($product->cost_price ?? 0);
        $commissionRate = (float) $product->commission_rate;
        $taxRate = (float) $product->tax_rate;

        $commission = (int) round($price * $commissionRate / 100);
        $logistics = (int) $product->logistics_cost;
        $storage = (int) $product->storage_cost;
        $ads = $unitsSold > 0 ? (int) round($adsSpend / $unitsSold) : 0;

        $tax = (int) round(($price - $commission) * $taxRate / 100);

        $profit = $price - $commission - $logistics - $storage - $ads - $tax - $cost;

        $margin = $price > 0 ? round($profit / $price * 100, 1) : 0.0;
        $roi = $cost > 0 ? round($profit / $cost * 100, 1) : 0.0;

        $variableRate = ($commissionRate + $taxRate) / 100;
        $breakEven = $variableRate < 1
            ? (int) round(($cost + $logistics + $storage + $ads) / (1 - $variableRate))
            : 0;

        return [
            'price' => $price,
            'cost' => $cost,
            'commission' => $commission,
            'logistics' => $logistics,
            'storage' => $storage,
            'ads' => $ads,
            'tax' => $tax,
            'profit' => $profit,
            'margin' => $margin,
            'roi' => $roi,
            'break_even_price' => $breakEven,
        ];
    }

    /**
     * Помесячная экономика товара: суммы расходов, прибыль, точка безубыточности и сценарии.
     *
     * @return array<string, mixed>
     */
    public function monthly(Product $product, int $days = 30, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): array
    {
        $metrics = $product->dailyMetrics()
            ->when(
                $from !== null && $to !== null,
                fn ($query) => $query->whereBetween('date', [$from->toDateString(), $to->toDateString()]),
                fn ($query) => $query->where('date', '>=', now()->subDays($days)->toDateString()),
            )
            ->get();

        $revenue = (int) $metrics->sum('revenue');
        $units = (int) $metrics->sum('units_sold');
        $returned = (int) $metrics->sum('units_returned');

        $commission = (int) $metrics->sum('commission_amount');
        $logistics = (int) $metrics->sum('logistics_amount');
        $storage = (int) $metrics->sum('storage_amount');
        $ads = (int) $metrics->sum('ads_spend');
        $tax = (int) $metrics->sum('tax_amount');

        $cost = $units * (int) ($product->cost_price ?? 0);
        $returns = $returned * (int) $product->logistics_cost;

        $profit = $revenue - $cost - $commission - $logistics - $storage - $ads - $returns - $tax;
        $margin = $revenue > 0 ? round($profit / $revenue * 100, 1) : 0.0;
        $drr = $revenue > 0 ? round($ads / $revenue * 100, 1) : 0.0;

        $perUnit = static fn (int $value): int => $units > 0 ? (int) round($value / $units) : 0;

        $contribution = $perUnit($revenue - $commission - $logistics - $tax - $cost);
        $breakEvenUnits = $contribution > 0 ? (int) ceil(($ads + $storage) / $contribution) : 0;
        $stockUnits = max(0, $units - $breakEvenUnits);

        return [
            'days' => $days,
            'units' => $units,
            'revenue' => $revenue,
            'cost' => $cost,
            'commission' => $commission,
            'logistics' => $logistics,
            'storage' => $storage,
            'ads' => $ads,
            'returns' => $returns,
            'tax' => $tax,
            'profit' => $profit,
            'margin' => $margin,
            'drr' => $drr,
            'units_returned' => $returned,
            'average_price' => $units > 0 ? (int) round($revenue / $units) : (int) $product->price,
            'profit_per_unit' => $perUnit($profit),
            'break_even_units' => $breakEvenUnits,
            'break_even_reserve' => $stockUnits,
            'structure' => $this->structure($revenue, [
                'Себестоимость' => $cost,
                'Комиссия' => $commission,
                'Логистика и хранение' => $logistics + $storage,
                'Реклама' => $ads,
                'Возвраты и налог' => $returns + $tax,
                'Прибыль' => max(0, $profit),
            ]),
            'waterfall' => [
                ['label' => 'Выручка', 'value' => $revenue, 'kind' => 'total'],
                ['label' => 'Себест.', 'value' => -$cost, 'kind' => 'delta'],
                ['label' => 'Комиссия', 'value' => -$commission, 'kind' => 'delta'],
                ['label' => 'Логистика', 'value' => -$logistics, 'kind' => 'delta'],
                ['label' => 'Хранение', 'value' => -$storage, 'kind' => 'delta'],
                ['label' => 'Реклама', 'value' => -$ads, 'kind' => 'delta'],
                ['label' => 'Возвраты', 'value' => -$returns, 'kind' => 'delta'],
                ['label' => 'Налог', 'value' => -$tax, 'kind' => 'delta'],
                ['label' => 'Прибыль', 'value' => $profit, 'kind' => 'total'],
            ],
            'scenarios' => $this->scenarios($product, $perUnit($ads), $drr),
        ];
    }

    /**
     * Сводка по набору товаров (магазин целиком).
     *
     * @param  Collection<int, Product>  $products
     * @return array<string, mixed>
     */
    public function summary(Collection $products, int $days = 30, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): array
    {
        $ids = $products->pluck('id')->all();

        $metrics = DailyProductMetric::query()
            ->whereIn('product_id', $ids)
            ->when(
                $from !== null && $to !== null,
                fn ($query) => $query->whereBetween('date', [$from->toDateString(), $to->toDateString()]),
                fn ($query) => $query->where('date', '>=', now()->subDays($days)->toDateString()),
            )
            ->get();

        $unitsByProduct = $metrics->groupBy('product_id')->map(fn ($rows): int => (int) $rows->sum('units_sold'));
        $returnsByProduct = $metrics->groupBy('product_id')->map(fn ($rows): int => (int) $rows->sum('units_returned'));

        $revenue = (int) $metrics->sum('revenue');
        $cost = (int) $products->sum(
            fn (Product $product): int => (int) ($product->cost_price ?? 0) * (int) ($unitsByProduct[$product->id] ?? 0),
        );
        $commission = (int) $metrics->sum('commission_amount');
        $logistics = (int) $metrics->sum('logistics_amount');
        $storage = (int) $metrics->sum('storage_amount');
        $ads = (int) $metrics->sum('ads_spend');
        $tax = (int) $metrics->sum('tax_amount');
        $returns = (int) $products->sum(
            fn (Product $product): int => (int) ($returnsByProduct[$product->id] ?? 0) * (int) $product->logistics_cost,
        );

        $profit = $revenue - $cost - $commission - $logistics - $storage - $ads - $returns - $tax;

        $parts = [
            'Себестоимость' => $cost,
            'Комиссия' => $commission,
            'Логистика' => $logistics,
            'Хранение' => $storage,
            'Реклама' => $ads,
            'Возвраты' => $returns,
            'Налог' => $tax,
            'Прибыль' => $profit,
        ];

        return [
            'products' => $products->count(),
            'units' => (int) $metrics->sum('units_sold'),
            'revenue' => $revenue,
            'expenses' => $revenue - $profit,
            'profit' => $profit,
            'margin' => $revenue > 0 ? round($profit / $revenue * 100, 1) : 0.0,
            'drr' => $revenue > 0 ? round($ads / $revenue * 100, 1) : 0.0,
            'parts' => $parts,
            'structure' => $this->structure($revenue, $parts),
        ];
    }

    /**
     * @param  array<string, int>  $parts
     * @return list<array{label: string, percent: float, color: string, amount: int}>
     */
    private function structure(int $revenue, array $parts): array
    {
        $colors = ['#c9a227', '#4f46e5', '#14b8a6', '#38bdf8', '#f59e0b', '#f87171', '#94a3b8', '#0e9f6a'];
        $rows = [];

        foreach (array_values($parts) as $index => $amount) {
            $rows[] = [
                'label' => array_keys($parts)[$index],
                'amount' => $amount,
                'percent' => $revenue > 0 ? round($amount / $revenue * 100, 0) : 0,
                'color' => $colors[$index] ?? '#94a3b8',
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{label: string, hint: string, price: int, profit: int, delta: int}>
     */
    private function scenarios(Product $product, int $adsPerUnit, float $drr): array
    {
        $baseProfit = $this->forProduct($product, $adsPerUnit, 1)['profit'];

        $price = (int) $product->price;
        $commissionRate = (float) $product->commission_rate;
        $taxRate = (float) $product->tax_rate;
        $fixed = (int) $product->cost_price + (int) $product->logistics_cost + (int) $product->storage_cost;

        $calc = static function (int $unitPrice, int $ads) use ($commissionRate, $taxRate, $fixed): int {
            $commission = (int) round($unitPrice * $commissionRate / 100);
            $tax = (int) round(($unitPrice - $commission) * $taxRate / 100);

            return $unitPrice - $commission - $tax - $ads - $fixed;
        };

        $betterDrr = (int) round($price * 0.05);
        $priceUp = (int) round($price * 1.05);
        $priceDown = (int) round($price * 0.93);

        return [
            [
                'label' => 'Базовый',
                'hint' => number_format($price / 100, 0, ',', ' ').' ₽ · ДРР '.number_format($drr, 1, ',', ' ').'%',
                'price' => $price,
                'profit' => $baseProfit,
                'delta' => 0,
            ],
            [
                'label' => 'ДРР 5%',
                'hint' => 'та же цена, чище реклама',
                'price' => $price,
                'profit' => $calc($price, $betterDrr),
                'delta' => $calc($price, $betterDrr) - $baseProfit,
            ],
            [
                'label' => 'Цена +5%',
                'hint' => number_format($priceUp / 100, 0, ',', ' ').' ₽',
                'price' => $priceUp,
                'profit' => $calc($priceUp, $adsPerUnit),
                'delta' => $calc($priceUp, $adsPerUnit) - $baseProfit,
            ],
            [
                'label' => 'Цена −7%',
                'hint' => number_format($priceDown / 100, 0, ',', ' ').' ₽',
                'price' => $priceDown,
                'profit' => $calc($priceDown, $adsPerUnit),
                'delta' => $calc($priceDown, $adsPerUnit) - $baseProfit,
            ],
        ];
    }
}
