<div class="space-y-4 text-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-sm font-semibold text-gray-950 dark:text-white">{{ $product->name }}</div>
            <div class="text-xs text-gray-500 dark:text-gray-400">SKU {{ $product->external_sku }} · {{ $product->marketplace?->name }}</div>
        </div>
        <span @class([
            'rounded-full px-3 py-1 text-xs font-semibold',
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' => $quality['status'] === 'good',
            'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' => $quality['status'] === 'average',
            'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300' => $quality['status'] === 'bad',
        ])>
            {{ $quality['rating'] }}% · {{ $quality['statusLabel'] }}
        </span>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Заполненность</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">{{ $quality['percent'] }}%</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Качество от маркетплейса</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">{{ $quality['score'] > 0 ? $quality['score'].' / 100' : 'нет оценки' }}</div>
        </div>
    </div>

    <div class="divide-y divide-gray-100 rounded-xl border border-gray-200 dark:divide-white/10 dark:border-white/10">
        @foreach ($quality['checks'] as $check)
            <div class="flex items-center justify-between gap-4 px-3 py-2">
                <div class="flex items-center gap-2">
                    @if ($check['ok'])
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">✓</span>
                    @else
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300">✕</span>
                    @endif
                    <span class="text-gray-700 dark:text-gray-200">{{ $check['label'] }}</span>
                </div>
                <span class="text-xs {{ $check['ok'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }}">
                    {{ $check['ok'] ? 'заполнено' : 'не заполнено' }}
                </span>
            </div>
        @endforeach
    </div>

    @if ($quality['hints'] !== [])
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 dark:border-amber-500/30 dark:bg-amber-500/10">
            <div class="text-xs font-semibold uppercase tracking-wide text-amber-800 dark:text-amber-200">Что улучшить</div>
            <ul class="mt-2 space-y-1 text-xs text-amber-900 dark:text-amber-100">
                @foreach ($quality['hints'] as $hint)
                    <li>• {{ $hint }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
