@php
    use App\Support\Money\Money;

    $rows = [
        ['Цена продажи', $economics['price'], ''],
        ['Себестоимость', -$economics['cost'], ''],
        ['Комиссия маркетплейса', -$economics['commission'], number_format((float) $product->commission_rate, 2, ',', ' ').'%'],
        ['Логистика', -$economics['logistics'], ''],
        ['Хранение', -$economics['storage'], ''],
        ['Реклама на единицу', -$economics['ads'], 'из метрик за период'],
        ['Налог', -$economics['tax'], number_format((float) $product->tax_rate, 2, ',', ' ').'%'],
    ];
@endphp

<div class="space-y-4 text-sm">
    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $product->external_sku }} · {{ $product->name }}</div>

    <div class="divide-y divide-gray-100 rounded-xl border border-gray-200 dark:divide-white/10 dark:border-white/10">
        @foreach ($rows as [$label, $value, $hint])
            <div class="flex items-center justify-between gap-4 px-3 py-2">
                <div class="text-gray-600 dark:text-gray-300">
                    {{ $label }}
                    @if ($hint !== '')
                        <span class="text-xs text-gray-400 dark:text-gray-500">{{ $hint }}</span>
                    @endif
                </div>
                <div class="font-medium {{ $value < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-950 dark:text-white' }}">
                    {{ $value < 0 ? '−' : '' }}{{ Money::format(abs($value)) }}
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-3 gap-3">
        <div class="rounded-xl border border-gray-200 p-3 text-center dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Прибыль</div>
            <div class="mt-1 font-semibold {{ $economics['profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                {{ Money::format($economics['profit']) }}
            </div>
        </div>
        <div class="rounded-xl border border-gray-200 p-3 text-center dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Маржа</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">{{ number_format($economics['margin'], 1, ',', ' ') }}%</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-3 text-center dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">ROI</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">{{ number_format($economics['roi'], 1, ',', ' ') }}%</div>
        </div>
    </div>

    <div class="rounded-xl border border-gray-200 p-3 text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
        Безубыточная цена: <span class="font-semibold text-gray-950 dark:text-white">{{ Money::format($economics['break_even_price']) }}</span>
    </div>
</div>
