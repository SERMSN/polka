@php
    use App\Support\Money\Money;
@endphp

<x-filament-panels::page>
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


    @php
        $positiveTotal = max(1, collect($summary['structure'])->sum(fn (array $row): int => max(0, (int) $row['amount'])));
    @endphp

    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
        <div class="flex items-baseline justify-between">
            <div class="text-sm font-semibold text-gray-950 dark:text-white">Из чего состоит цена <span class="font-normal text-gray-400">· {{ $periodLabel }}</span></div>
            <div class="text-sm font-semibold text-gray-950 dark:text-white">{{ Money::format((int) $summary['revenue']) }}</div>
        </div>

        <div class="mt-3 w-full sm:w-1/2">
            <div class="flex h-8 w-full overflow-hidden rounded-lg">
                @foreach ($summary['structure'] as $row)
                    <div
                        style="width: {{ max(0, (int) $row['amount']) / $positiveTotal * 100 }}%; background: {{ $row['color'] }}"
                        title="{{ $row['label'] }} · {{ Money::format((int) $row['amount']) }}"
                    ></div>
                @endforeach
            </div>
        </div>

        <div class="mt-4 grid gap-x-10 gap-y-2 sm:grid-cols-2">
            @foreach (array_chunk($summary['structure'], (int) ceil(count($summary['structure']) / 2)) as $column)
                <div class="space-y-2">
                    @foreach ($column as $row)
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="flex items-center gap-2 text-gray-600 dark:text-gray-300">
                                <i class="h-2.5 w-2.5 rounded-[3px]" style="background: {{ $row['color'] }}"></i>
                                {{ $row['label'] }}
                            </span>
                            <span class="flex items-center gap-4 tabular-nums">
                                <span class="w-8 text-right text-gray-400">{{ number_format((float) $row['percent'], 0, ',', ' ') }}%</span>
                                <span class="w-24 text-right font-medium {{ $row['amount'] < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-950 dark:text-white' }}">
                                    {{ Money::format((int) $row['amount']) }}
                                </span>
                            </span>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-3 text-sm dark:border-white/10">
            <span class="text-gray-500 dark:text-gray-400">Прибыль за период</span>
            <span class="text-base font-semibold {{ $summary['profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                {{ Money::format((int) $summary['profit']) }}
            </span>
        </div>
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400">
        {{ $periodLabel }} · {{ $summary['products'] }} товаров · продаж {{ number_format((int) $summary['units'], 0, ',', ' ') }} шт.
        Период и канал переключаются в шапке.
    </p>

    {{ $this->table }}
</x-filament-panels::page>
