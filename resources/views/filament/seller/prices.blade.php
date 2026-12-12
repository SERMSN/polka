<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Товаров с историей</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $productsCount }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Средняя цена</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ \App\Support\Money\Money::format($averagePrice) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Обновлено сегодня</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $updatedToday }}</div>
        </div>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
