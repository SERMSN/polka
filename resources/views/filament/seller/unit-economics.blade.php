@php
    use App\Support\Money\Money;
@endphp

<x-filament-panels::page>
    <div class="flex flex-wrap items-center gap-2">
        <a
            href="{{ url()->current() }}?period={{ $period }}"
            @class([
                'rounded-lg border px-3 py-1.5 text-sm',
                'border-primary-600 bg-primary-600 text-white' => $marketplace === null,
                'border-gray-200 text-gray-700 dark:border-white/10 dark:text-gray-300' => $marketplace !== null,
            ])
        >Все каналы</a>
        <a
            href="{{ url()->current() }}?period={{ $period }}&marketplace=ozon"
            @class([
                'rounded-lg border px-3 py-1.5 text-sm',
                'border-primary-600 bg-primary-600 text-white' => $marketplace === 'ozon',
                'border-gray-200 text-gray-700 dark:border-white/10 dark:text-gray-300' => $marketplace !== 'ozon',
            ])
        >Ozon</a>
        <a
            href="{{ url()->current() }}?period={{ $period }}&marketplace=wildberries"
            @class([
                'rounded-lg border px-3 py-1.5 text-sm',
                'border-primary-600 bg-primary-600 text-white' => $marketplace === 'wildberries',
                'border-gray-200 text-gray-700 dark:border-white/10 dark:text-gray-300' => $marketplace !== 'wildberries',
            ])
        >Wildberries</a>

        <span class="mx-2 text-xs text-gray-400">·</span>

        @foreach ([7, 30, 90] as $value)
            <a
                href="{{ url()->current() }}?period={{ $value }}{{ $marketplace ? '&marketplace='.$marketplace : '' }}"
                @class([
                    'rounded-lg border px-3 py-1.5 text-sm',
                    'border-primary-600 bg-primary-600 text-white' => $period === $value,
                    'border-gray-200 text-gray-700 dark:border-white/10 dark:text-gray-300' => $period !== $value,
                ])
            >{{ $value }} дн.</a>
        @endforeach
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Выручка · {{ $marketplaceLabel }}</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ Money::formatCompact($summary['revenue']) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Расходы</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ Money::formatCompact($summary['expenses']) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Чистая прибыль</div>
            <div class="mt-1 text-2xl font-semibold {{ $summary['profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                {{ Money::formatCompact($summary['profit']) }}
            </div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Маржа</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format((float) $summary['margin'], 1, ',', ' ') }}%</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">ДРР</div>
            <div class="mt-1 text-2xl font-semibold {{ $summary['drr'] > 25 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                {{ number_format((float) $summary['drr'], 1, ',', ' ') }}%
            </div>
        </div>
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400">
        Сводка {{ $periodLabel }} по {{ $summary['products'] }} товарам · продаж {{ number_format((int) $summary['units'], 0, ',', ' ') }} шт.
    </p>

    {{ $this->table }}
</x-filament-panels::page>
