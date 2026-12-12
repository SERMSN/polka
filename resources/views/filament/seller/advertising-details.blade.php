@php
    use App\Support\Money\Money;

    $spend = $stats->pluck('spend')->map(fn ($v): int => (int) $v)->all();
    $revenue = $stats->pluck('revenue')->map(fn ($v): int => (int) $v)->all();
    $totalSpend = array_sum($spend);
    $totalRevenue = array_sum($revenue);
@endphp

<div class="space-y-4 text-sm">
    <div class="text-xs text-gray-500 dark:text-gray-400">
        {{ $campaign->name }} · {{ $campaign->account?->name }} · {{ $campaign->type }}
    </div>

    @if (count($spend) > 1)
        <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
            <div class="mb-1 text-xs text-gray-500 dark:text-gray-400">Выручка</div>
            {!! \App\Support\Charts\SvgChart::sparklineArea($revenue, 520, 70) !!}
            <div class="mt-2 mb-1 text-xs text-gray-500 dark:text-gray-400">Расход</div>
            {!! \App\Support\Charts\SvgChart::sparkline($spend, 520, 50) !!}
        </div>
    @endif

    <div class="grid grid-cols-3 gap-3">
        <div class="rounded-xl border border-gray-200 p-3 text-center dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Расход</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">{{ Money::format($totalSpend) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-3 text-center dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Выручка</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">{{ Money::format($totalRevenue) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-3 text-center dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">ДРР</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">
                {{ $totalRevenue > 0 ? number_format($totalSpend / $totalRevenue * 100, 1, ',', ' ') : '—' }}%
            </div>
        </div>
    </div>
</div>
