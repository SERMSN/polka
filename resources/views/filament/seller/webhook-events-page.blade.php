<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Всего событий</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $totalEvents }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Обработано</div>
            <div class="mt-1 text-2xl font-semibold text-emerald-600 dark:text-emerald-400">{{ $processedEvents }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">С ошибкой</div>
            <div class="mt-1 text-2xl font-semibold text-red-600 dark:text-red-400">{{ $failedEvents }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Пропущено</div>
            <div class="mt-1 text-2xl font-semibold text-gray-500 dark:text-gray-400">{{ $skippedEvents }}</div>
        </div>
    </div>

    <div class="events-chips">
        <a href="{{ request()->fullUrlWithQuery(['view' => 'problems']) }}" @class(['events-chip', 'is-on' => $viewMode === 'problems'])>
            Проблемы <b>{{ $problemEvents }}</b>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['view' => 'all']) }}" @class(['events-chip', 'is-on' => $viewMode === 'all'])>
            Все <b>{{ $totalEvents }}</b>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['view' => 'processed']) }}" @class(['events-chip', 'is-on' => $viewMode === 'processed'])>
            Обработано <b>{{ $processedEvents }}</b>
        </a>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
