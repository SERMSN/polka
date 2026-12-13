<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Открытых ошибок</div>
            <div class="mt-1 text-2xl font-semibold text-red-600 dark:text-red-400">{{ $openErrors }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">За последние 24 часа</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $errorsToday }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Всего записей</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $totalErrors }}</div>
        </div>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
