@php
    use App\Support\Charts\SvgChart;
    use App\Support\Money\Money;
    use App\Support\Ui\ProductThumb;

    $units = max(1, (int) $monthly['units']);

    $monthSteps = array_map(fn (array $step): array => [
        'label' => $step['label'],
        'value' => (int) $step['value'],
        'kind' => $step['kind'],
        'display' => Money::formatCompact((int) abs($step['value'])),
    ], $monthly['waterfall']);

    $unitSteps = array_map(fn (array $step): array => [
        'label' => $step['label'],
        'value' => (int) round($step['value'] / $units),
        'kind' => $step['kind'],
        'display' => Money::format((int) abs(round($step['value'] / $units))),
    ], $monthly['waterfall']);

    $donut = SvgChart::donutSegments($monthly['structure'], 48);
    $marketplace = $product->marketplace?->name ?? '—';

    $commissionRow = collect($monthly['structure'])->firstWhere('label', 'Комиссия');
    $commissionRate = $commissionRow !== null ? round((float) $commissionRow['percent'] / 100, 4) : 0.0;
    $basePrice = max(1, (int) $product->price);
    $baseDrr = round((float) $monthly['drr'], 1);
    $baseAds = (int) round($basePrice * $baseDrr / 100);
    $baseProfit = (int) $monthly['profit_per_unit'];
@endphp

<div class="space-y-5 text-sm" x-data="{ mode: 'month' }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            {!! ProductThumb::html($product) !!}
            <div>
            <div class="text-xs uppercase tracking-wider text-gray-400 dark:text-gray-500">Юнит-экономика · {{ $periodLabel }}</div>
            <div class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $product->name }}</div>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded-full border border-gray-200 px-2 py-0.5 text-gray-600 dark:border-white/10 dark:text-gray-300">{{ $marketplace }}</span>
                <span class="rounded-full border border-gray-200 px-2 py-0.5 text-gray-600 dark:border-white/10 dark:text-gray-300">SKU {{ $product->external_sku }}</span>
                <span class="rounded-full border border-gray-200 px-2 py-0.5 text-gray-600 dark:border-white/10 dark:text-gray-300">{{ number_format((int) $monthly['units'], 0, ',', ' ') }} продаж</span>
                <span class="rounded-full border border-gray-200 px-2 py-0.5 text-gray-600 dark:border-white/10 dark:text-gray-300">цена {{ Money::format((int) $product->price) }}</span>
            </div>
            </div>
        </div>

        <div class="inline-flex rounded-lg border border-gray-200 p-0.5 dark:border-white/10">
            <button
                type="button"
                @click="mode = 'month'"
                :class="mode === 'month' ? 'bg-gray-950 text-white dark:bg-white dark:text-gray-950' : 'text-gray-600 dark:text-gray-300'"
                class="rounded-md px-3 py-1.5 text-xs font-medium"
            >За период</button>
            <button
                type="button"
                @click="mode = 'unit'"
                :class="mode === 'unit' ? 'bg-gray-950 text-white dark:bg-white dark:text-gray-950' : 'text-gray-600 dark:text-gray-300'"
                class="rounded-md px-3 py-1.5 text-xs font-medium"
            >На единицу</button>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="font-semibold text-gray-950 dark:text-white">Из чего складывается прибыль</div>
                        <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $periodLabel }} · все расходы маркетплейса и налоги</div>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400">
                        <span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full" style="background: var(--polka-indigo)"></i>Доход</span>
                        <span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full" style="background: var(--polka-waterfall)"></i>Расход</span>
                        <span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full" style="background: var(--polka-green)"></i>Прибыль</span>
                    </div>
                </div>

                <div class="mt-2" x-show="mode === 'month'">
                    {!! SvgChart::waterfall($monthSteps, 720, 260) !!}
                </div>
                <div class="mt-2" x-show="mode === 'unit'" style="display: none">
                    {!! SvgChart::waterfall($unitSteps, 720, 260) !!}
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-white/10 dark:bg-gray-900">
                    <div class="text-xs text-gray-500 dark:text-gray-400">Прибыль на единицу</div>
                    <div class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ Money::format((int) $monthly['profit_per_unit']) }}</div>
                    <div class="text-xs text-gray-400">{{ number_format((float) $monthly['margin'], 1, ',', ' ') }}% от цены</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-white/10 dark:bg-gray-900">
                    <div class="text-xs text-gray-500 dark:text-gray-400">Чистая прибыль {{ $periodLabel }}</div>
                    <div class="mt-1 text-lg font-semibold {{ $monthly['profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ Money::format((int) $monthly['profit']) }}
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-white/10 dark:bg-gray-900">
                    <div class="text-xs text-gray-500 dark:text-gray-400">Точка безубыточности</div>
                    <div class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ number_format((int) $monthly['break_even_units'], 0, ',', ' ') }} шт</div>
                    <div class="text-xs text-gray-400">запас {{ number_format((int) $monthly['break_even_reserve'], 0, ',', ' ') }} шт</div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-white/10 dark:bg-gray-900">
                    <div class="text-xs text-gray-500 dark:text-gray-400">ДРР</div>
                    <div class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ number_format((float) $monthly['drr'], 1, ',', ' ') }}%</div>
                    <div class="text-xs text-gray-400">порог 10%</div>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900"
                 x-data="{
                    priceDelta: 0,
                    drr: {{ $baseDrr }},
                    basePrice: {{ $basePrice }},
                    baseProfit: {{ $baseProfit }},
                    baseAds: {{ $baseAds }},
                    commissionRate: {{ $commissionRate }},
                    get newPrice() { return this.basePrice * (1 + this.priceDelta / 100) },
                    get newAds() { return this.newPrice * this.drr / 100 },
                    get profit() { return this.baseProfit + (this.newPrice - this.basePrice) * (1 - this.commissionRate) - (this.newAds - this.baseAds) },
                    get margin() { return this.newPrice > 0 ? this.profit / this.newPrice * 100 : 0 },
                    fmt(v) { return new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 0 }).format(Math.round(v / 100)) + ' ₽' },
                    fmtPct(v) { return new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 1 }).format(v) + '%' }
                 }">
                <div class="flex items-center justify-between">
                    <div class="font-semibold text-gray-950 dark:text-white">Что если</div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">оценка без налогов</div>
                </div>

                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <label class="block">
                        <span class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                            Цена
                            <b class="text-gray-950 dark:text-white" x-text="(priceDelta > 0 ? '+' : '') + priceDelta + '%'"></b>
                        </span>
                        <input class="ue-range mt-1" type="range" min="-15" max="15" step="1" x-model.number="priceDelta">
                    </label>
                    <label class="block">
                        <span class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                            ДРР
                            <b class="text-gray-950 dark:text-white" x-text="fmtPct(drr)"></b>
                        </span>
                        <input class="ue-range mt-1" type="range" min="0" max="30" step="0.5" x-model.number="drr">
                    </label>
                </div>

                <div class="mt-3 grid grid-cols-3 gap-2 rounded-lg bg-gray-50 p-3 text-center dark:bg-white/5">
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Прибыль/шт</div>
                        <div class="mt-0.5 text-sm font-semibold text-gray-950 dark:text-white" x-text="fmt(profit)"></div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Маржа</div>
                        <div class="mt-0.5 text-sm font-semibold text-gray-950 dark:text-white" x-text="fmtPct(margin)"></div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Цена</div>
                        <div class="mt-0.5 text-sm font-semibold text-gray-950 dark:text-white" x-text="fmt(newPrice)"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <div class="font-semibold text-gray-950 dark:text-white">Структура цены</div>
                <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">доля каждой статьи в выручке</div>

                <div class="mt-3 flex items-center gap-4">
                    <svg width="104" height="104" viewBox="0 0 112 112" aria-label="Структура цены">
                        <circle cx="56" cy="56" r="48" fill="none" stroke="var(--polka-line)" stroke-width="14" />
                        @foreach ($donut as $segment)
                            <circle cx="56" cy="56" r="48" fill="none" stroke="{{ $segment['color'] }}" stroke-width="14"
                                    stroke-dasharray="{{ $segment['dasharray'] }}" stroke-dashoffset="{{ $segment['dashoffset'] }}"
                                    transform="rotate(-90 56 56)" />
                        @endforeach
                    </svg>

                    <div class="flex-1 space-y-1.5">
                        @foreach ($monthly['structure'] as $row)
                            <div class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-1.5 text-gray-600 dark:text-gray-300">
                                    <i class="h-2 w-2 rounded-full" style="background: {{ $row['color'] }}"></i>{{ $row['label'] }}
                                </span>
                                <span class="font-medium text-gray-950 dark:text-white">{{ number_format((float) $row['percent'], 0, ',', ' ') }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <div class="font-semibold text-gray-950 dark:text-white">Что будет, если</div>
                <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">прибыль на единицу при разных решениях</div>

                <div class="mt-3 space-y-2">
                    @foreach ($monthly['scenarios'] as $scenario)
                        <div @class([
                            'rounded-lg border px-3 py-2',
                            'border-emerald-200 bg-emerald-50 dark:border-emerald-500/30 dark:bg-emerald-500/10' => $scenario['delta'] > 0,
                            'border-gray-200 dark:border-white/10' => $scenario['delta'] === 0,
                            'border-red-200 bg-red-50 dark:border-red-500/30 dark:bg-red-500/10' => $scenario['delta'] < 0,
                        ])>
                            <div class="flex items-center justify-between">
                                <div class="text-sm font-medium text-gray-950 dark:text-white">{{ $scenario['label'] }}</div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ Money::format($scenario['profit']) }}</span>
                                    @if ($scenario['delta'] !== 0)
                                        <span class="text-xs font-medium {{ $scenario['delta'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                            {{ $scenario['delta'] > 0 ? '+' : '−' }}{{ Money::format(abs($scenario['delta']), false) }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $scenario['hint'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
