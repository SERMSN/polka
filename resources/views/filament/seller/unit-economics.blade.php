@php
    use App\Support\Money\Money;
@endphp

<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Выручка · {{ $marketplaceLabel }}</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ Money::formatCompact($summary['revenue']) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Расходы</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ Money::formatCompact($summary['expenses']) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Чистая прибыль</div>
            <div class="mt-1 text-2xl font-semibold {{ $summary['profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                {{ Money::formatCompact($summary['profit']) }}
            </div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Маржа</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format((float) $summary['margin'], 1, ',', ' ') }}%</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">ДРР</div>
            <div class="mt-1 text-2xl font-semibold {{ $summary['drr'] > 25 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                {{ number_format((float) $summary['drr'], 1, ',', ' ') }}%
            </div>
        </div>
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400">
        {{ $periodLabel }} · {{ $summary['products'] }} товаров · продаж {{ number_format((int) $summary['units'], 0, ',', ' ') }} шт.
        Период и канал переключаются в шапке.
    </p>

    {{ $this->table }}
</x-filament-panels::page>
