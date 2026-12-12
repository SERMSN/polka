<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Расход · {{ $periodLabel }}</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ \App\Support\Money\Money::format($totalSpend) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Выручка с рекламы</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ \App\Support\Money\Money::format($totalRevenue) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">ДРР</div>
            <div class="mt-1 text-2xl font-semibold {{ $totalDrr > 25 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $totalDrr }}%</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Активных кампаний</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $activeCampaigns }}</div>
        </div>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
