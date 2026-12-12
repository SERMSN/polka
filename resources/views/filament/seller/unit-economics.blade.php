<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Средняя маржа</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($averageMargin, 1, ',', ' ') }}%</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Маржа ниже 15%</div>
            <div class="mt-1 text-2xl font-semibold text-amber-600 dark:text-amber-400">{{ $belowThreshold }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Средняя прибыль с единицы</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ \App\Support\Money\Money::format($averageProfit) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Товаров в расчёте</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $productsCount }}</div>
        </div>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
