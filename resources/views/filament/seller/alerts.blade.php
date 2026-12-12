<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Критичные</div>
            <div class="mt-1 text-2xl font-semibold text-red-600 dark:text-red-400">{{ $criticalCount }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Предупреждения</div>
            <div class="mt-1 text-2xl font-semibold text-amber-600 dark:text-amber-400">{{ $warningCount }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Открытых</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $openCount }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Решено за 7 дней</div>
            <div class="mt-1 text-2xl font-semibold text-emerald-600 dark:text-emerald-400">{{ $resolvedCount }}</div>
        </div>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
