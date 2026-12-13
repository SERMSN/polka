<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Всего отзывов</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $totalReviews }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Ждут ответа</div>
            <div class="mt-1 text-2xl font-semibold text-amber-600 dark:text-amber-400">{{ $unansweredReviews }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Средняя оценка</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($averageRating, 1, ',', ' ') }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Негатив (1–2 ★)</div>
            <div class="mt-1 text-2xl font-semibold text-red-600 dark:text-red-400">{{ $negativeReviews }}</div>
        </div>
    </div>


    <div class="rating-card">
        <div class="rating-card-head">
            <span>Распределение оценок</span>
            <span class="rating-card-sub">{{ $totalReviews }} отзывов</span>
        </div>
        <div class="rating-bar" aria-hidden="true">
            @foreach ($ratingDistribution as $rating => $row)
                <span class="rating-seg rating-seg--{{ $rating }}" style="width: {{ max(0.5, $row['percent']) }}%" title="{{ $rating }}★ — {{ $row['count'] }}"></span>
            @endforeach
        </div>
        <div class="rating-legend">
            @foreach ($ratingDistribution as $rating => $row)
                <span class="rating-leg"><b>{{ $rating }}★</b> {{ number_format($row['count'], 0, ',', ' ') }} <i>{{ number_format($row['percent'], 1, ',', ' ') }}%</i></span>
            @endforeach
        </div>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
