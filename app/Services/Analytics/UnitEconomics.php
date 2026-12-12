<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Models\Product;

final class UnitEconomics
{
    /**
     * Расчёт юнит-экономики товара. Все суммы — в копейках.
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

        // УСН считаем с выручки за вычетом комиссии маркетплейса.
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
}
