<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Карточек</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($cardsCount, 0, ',', ' ') }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Средний рейтинг</div>
            <div class="mt-1 text-2xl font-semibold {{ $averageRating >= 80 ? 'text-emerald-600 dark:text-emerald-400' : ($averageRating >= 55 ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400') }}">
                {{ $averageRating }}%
            </div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Проблемных карточек</div>
            <div class="mt-1 text-2xl font-semibold text-red-600 dark:text-red-400">{{ number_format($badCards, 0, ',', ' ') }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Без фото / без бренда</div>
            <div class="mt-1 text-2xl font-semibold text-amber-600 dark:text-amber-400">
                {{ number_format($withoutPhoto, 0, ',', ' ') }} / {{ number_format($withoutBrand, 0, ',', ' ') }}
            </div>
        </div>
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400">
        Рейтинг карточки = заполненность полей (65%) + оценка качества от маркетплейса (35%). Нажмите «Разбор», чтобы увидеть, чего не хватает.
    </p>

    {{ $this->table }}
</x-filament-panels::page>
