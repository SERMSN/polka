<?php

declare(strict_types=1);

namespace App\Support\Ui;

use App\Enums\FinanceTransactionType;
use App\Models\FinanceTransaction;
use App\Models\Marketplace;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Stock;
use App\Support\Filters\PeriodFilter;
use App\Support\Money\Money;

final class SectionInsights
{
    private const COLORS = [
        'ozon' => '#005bff',
        'wildberries' => '#cb11ab',
        'sale' => '#12b886',
        'commission' => '#e6b34a',
        'logistics' => '#2fa8d8',
        'storage' => '#a8adb5',
        'refund' => '#e0665f',
        'penalty' => '#b3384a',
        'payout' => '#4f46e5',
        'adjustment' => '#c9cdd4',
        'gray' => '#a8adb5',
    ];

    /**
     * @return array{cards: list<array{label: string, value: string, tone: ?string, hint: ?string}>, donut: array{title: string, total: string, segments: list<array{label: string, value: string, percent: float, color: string}>}}|null
     */
    public function for(string $section, Seller $seller, PeriodFilter $filter): ?array
    {
        return match ($section) {
            'products' => $this->products($seller),
            'prices' => $this->prices($seller),
            'stocks' => $this->stocks($seller),
            'finance' => $this->finance($seller, $filter),
            default => null,
        };
    }

    private function products(Seller $seller): array
    {
        $query = Product::query()->where('seller_id', $seller->id);

        $total = (clone $query)->count();
        $withoutPhoto = (clone $query)->whereNull('image_url')->count();
        $channels = $this->channelCounts((clone $query));

        return [
            'cards' => [
                ['label' => 'SKU', 'value' => $this->number($total), 'tone' => null, 'hint' => 'в каталоге'],
                ['label' => 'Без фото', 'value' => $this->number($withoutPhoto), 'tone' => $withoutPhoto > 0 ? 'amber' : 'green', 'hint' => 'нужны изображения'],
                ['label' => 'Ozon', 'value' => $this->number($channels['ozon'] ?? 0), 'tone' => null, 'hint' => 'SKU на канале'],
                ['label' => 'Wildberries', 'value' => $this->number($channels['wildberries'] ?? 0), 'tone' => null, 'hint' => 'SKU на канале'],
            ],
            'donut' => [
                'title' => 'Товары по каналам',
                'total' => $this->number($total).' SKU',
                'segments' => $this->segmentsFromCounts($channels, ['ozon' => 'Ozon', 'wildberries' => 'WB']),
            ],
        ];
    }

    private function prices(Seller $seller): array
    {
        $query = Product::query()->where('seller_id', $seller->id)->where('price', '>', 0);

        $total = (clone $query)->count();
        $average = $total > 0 ? (int) round((float) (clone $query)->avg('price')) : 0;
        $min = (int) (clone $query)->min('price');
        $max = (int) (clone $query)->max('price');
        $channels = $this->channelCounts((clone $query));

        return [
            'cards' => [
                ['label' => 'Средняя цена', 'value' => Money::format($average), 'tone' => null, 'hint' => $this->number($total).' SKU с ценой'],
                ['label' => 'Минимум', 'value' => Money::format($min), 'tone' => null, 'hint' => 'нижняя граница'],
                ['label' => 'Максимум', 'value' => Money::format($max), 'tone' => null, 'hint' => 'верхняя граница'],
                ['label' => 'Каналы', 'value' => $this->number(count($channels)), 'tone' => null, 'hint' => 'с ценами'],
            ],
            'donut' => [
                'title' => 'Цены по каналам',
                'total' => $this->number($total).' SKU',
                'segments' => $this->segmentsFromCounts($channels, ['ozon' => 'Ozon', 'wildberries' => 'WB']),
            ],
        ];
    }

    private function stocks(Seller $seller): array
    {
        $query = Stock::query()->where('seller_id', $seller->id);

        $available = (int) (clone $query)->sum('available_quantity');
        $transit = (int) (clone $query)->sum('in_transit_quantity');
        $deficit = (clone $query)->where('days_of_stock', '<', 7)->count();
        $averageDays = (float) (clone $query)->avg('days_of_stock');

        $byChannel = [];

        Stock::query()
            ->where('seller_id', $seller->id)
            ->with('product.marketplace')
            ->get(['product_id', 'available_quantity'])
            ->each(function (Stock $stock) use (&$byChannel): void {
                $code = $stock->product?->marketplace?->code;

                if ($code === null) {
                    return;
                }

                $byChannel[$code] = ($byChannel[$code] ?? 0) + (int) $stock->available_quantity;
            });

        return [
            'cards' => [
                ['label' => 'На складах', 'value' => $this->number($available).' шт.', 'tone' => null, 'hint' => 'доступно к продаже'],
                ['label' => 'В пути', 'value' => $this->number($transit).' шт.', 'tone' => null, 'hint' => 'ожидается'],
                ['label' => 'Дефицит', 'value' => $this->number($deficit), 'tone' => $deficit > 0 ? 'red' : 'green', 'hint' => 'меньше 7 дней'],
                ['label' => 'Средний запас', 'value' => $this->number((int) round($averageDays)).' дн.', 'tone' => null, 'hint' => 'по всем складам'],
            ],
            'donut' => [
                'title' => 'Остатки по каналам',
                'total' => $this->number($available).' шт.',
                'segments' => $this->segmentsFromCounts($byChannel, ['ozon' => 'Ozon', 'wildberries' => 'WB']),
            ],
        ];
    }

    private function finance(Seller $seller, PeriodFilter $filter): array
    {
        $query = FinanceTransaction::query()
            ->where('seller_id', $seller->id)
            ->whereBetween('occurred_at', [$filter->from, $filter->to->endOfDay()]);

        $income = (int) (clone $query)->where('amount', '>', 0)->sum('amount');
        $expense = abs((int) (clone $query)->where('amount', '<', 0)->sum('amount'));
        $payouts = abs((int) (clone $query)->where('type', FinanceTransactionType::Payout->value)->sum('amount'));
        $operations = (clone $query)->count();

        $byType = (clone $query)
            ->selectRaw('type, SUM(ABS(amount)) as total')
            ->groupBy('type')
            ->pluck('total', 'type')
            ->map(fn ($value): int => (int) $value)
            ->all();

        $segments = [];

        foreach (FinanceTransactionType::cases() as $type) {
            $value = $byType[$type->value] ?? 0;

            if ($value <= 0) {
                continue;
            }

            $segments[] = [
                'label' => $type->label(),
                'value' => Money::format($value),
                'raw' => $value,
                'color' => self::COLORS[$type->value] ?? '#a8adb5',
            ];
        }

        return [
            'cards' => [
                ['label' => 'Поступления', 'value' => Money::format($income), 'tone' => 'green', 'hint' => 'за период'],
                ['label' => 'Списания', 'value' => Money::format($expense), 'tone' => 'red', 'hint' => 'комиссии, логистика'],
                ['label' => 'Выплаты', 'value' => Money::format($payouts), 'tone' => null, 'hint' => 'выведено'],
                ['label' => 'Операций', 'value' => $this->number($operations), 'tone' => null, 'hint' => 'за период'],
            ],
            'donut' => [
                'title' => 'Структура операций',
                'total' => Money::format($income),
                'segments' => $this->normalizeSegments($segments),
            ],
        ];
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Product>  $query
     * @return array<string, int>
     */
    private function channelCounts(\Illuminate\Database\Eloquent\Builder $query): array
    {
        $codes = Marketplace::query()->pluck('code', 'id');

        $rows = $query
            ->selectRaw('marketplace_id, COUNT(*) as aggregate')
            ->groupBy('marketplace_id')
            ->pluck('aggregate', 'marketplace_id');

        $result = [];

        foreach ($rows as $marketplaceId => $value) {
            $code = $codes[$marketplaceId] ?? null;

            if ($code === null) {
                continue;
            }

            $result[$code] = ($result[$code] ?? 0) + (int) $value;
        }

        return $result;
    }

    /**
     * @param  array<string, int>  $values
     * @param  array<string, string>  $labels
     * @return list<array{label: string, value: string, percent: float, color: string}>
     */
    private function segmentsFromCounts(array $values, array $labels): array
    {
        $segments = [];

        foreach ($labels as $code => $label) {
            $value = $values[$code] ?? 0;

            if ($value <= 0) {
                continue;
            }

            $segments[] = [
                'label' => $label,
                'value' => $this->number($value),
                'raw' => $value,
                'color' => self::COLORS[$code] ?? '#a8adb5',
            ];
        }

        return $this->normalizeSegments($segments);
    }

    /**
     * @param  list<array{label: string, value: string, raw: int, color: string}>  $segments
     * @return list<array{label: string, value: string, percent: float, color: string}>
     */
    private function normalizeSegments(array $segments): array
    {
        $total = array_sum(array_column($segments, 'raw'));

        if ($total <= 0) {
            return [];
        }

        return array_map(static fn (array $segment): array => [
            'label' => $segment['label'],
            'value' => $segment['value'],
            'percent' => round($segment['raw'] / $total * 100, 1),
            'color' => $segment['color'],
        ], $segments);
    }

    private function number(int $value): string
    {
        return number_format($value, 0, ',', ' ');
    }
}
