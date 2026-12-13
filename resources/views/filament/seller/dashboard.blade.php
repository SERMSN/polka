<div class="pdash">
    @include('filament.seller.dashboard-title', ['accountsCount' => $accountsCount, 'updatedAt' => $updatedAt])

    @if ($trialDaysLeft !== null && $trialDaysLeft <= 7)
        <div @class(['pdash-trial', 'pdash-trial--expired' => $trialDaysLeft <= 0])>
            <div>
                @if ($trialDaysLeft > 0)
                    <strong>Пробный период заканчивается через {{ $trialDaysLeft }} {{ trans_choice('день|дня|дней', $trialDaysLeft) }}.</strong>
                    <span>После окончания данные сохранятся, но синхронизация приостановится.</span>
                @else
                    <strong>Пробный период закончился.</strong>
                    <span>Выберите тариф, чтобы вернуть синхронизацию и отчёты.</span>
                @endif
            </div>
            <a href="{{ \App\Filament\Seller\Pages\SubscriptionPage::getUrl() }}">Выбрать тариф →</a>
        </div>
    @endif

    <div class="pdash-kpis">
        @foreach ($kpis as $kpi)
            <div @class(['pdash-kpi', 'pdash-kpi--accent' => $loop->last])>
                <div class="pdash-kpi-label">{{ $kpi['label'] }}</div>
                <div class="pdash-kpi-value">{{ $kpi['value'] }}@if ($kpi['unit'])<small>&nbsp;{{ $kpi['unit'] }}</small>@endif</div>
                <div class="pdash-kpi-bottom">
                    <span class="pdash-delta pdash-delta--{{ $kpi['class'] }}">{{ $kpi['delta'] }}</span>
                    <span class="pdash-kpi-note">к прошлому периоду</span>
                </div>
                @php $gradientId = 'pdashSpark'.$loop->index; @endphp
                <svg class="pdash-spark" viewBox="0 0 220 48" preserveAspectRatio="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="{{ $gradientId }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="{{ $kpi['color'] }}" stop-opacity=".13" />
                            <stop offset="100%" stop-color="{{ $kpi['color'] }}" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    <path d="{{ $kpi['spark_area'] }}" fill="url(#{{ $gradientId }})" />
                    <path d="{{ $kpi['spark'] }}" fill="none" stroke="{{ $kpi['color'] }}" stroke-width="1" stroke-linecap="round" opacity=".85" />
                </svg>
            </div>
        @endforeach
    </div>

    <div class="pdash-row2">
        <section class="pdash-panel" x-data="{ mode: 'revenue', compare: false }">
            <div class="pdash-panel-head">
                <div>
                    <div class="pdash-panel-title">Выручка и чистая прибыль</div>
                    <div class="pdash-panel-sub">по дням, {{ $periodLabel }}</div>
                </div>
                <div class="pdash-chart-tools">
                    <button type="button" class="pdash-compare" x-on:click="compare = ! compare" x-bind:class="compare && 'is-on'">
                        Прошлый период
                    </button>
                    <div class="pdash-chart-tabs">
                        <button type="button" x-on:click="mode = 'revenue'" x-bind:class="mode === 'revenue' && 'on'">Выручка</button>
                        <button type="button" x-on:click="mode = 'profit'" x-bind:class="mode === 'profit' && 'on'">Прибыль</button>
                    </div>
                </div>
            </div>
            <div class="pdash-chart" data-chart-points="{{ json_encode($chart['points'], JSON_THROW_ON_ERROR) }}" data-chart-initial="{{ $chart['index'] }}">
                <svg viewBox="0 0 872 268" preserveAspectRatio="none" role="img" aria-label="График выручки и чистой прибыли">
                    <defs>
                        <linearGradient id="pdashRevenueFill" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#4f46e5" stop-opacity=".16" />
                            <stop offset="100%" stop-color="#4f46e5" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    @foreach ($chart['grid'] as $grid)
                        <line x1="44" x2="850" y1="{{ $grid['y'] }}" y2="{{ $grid['y'] }}" stroke="var(--pdash-grid)" stroke-width="1" />
                        <text x="0" y="{{ $grid['y'] + 3.5 }}" font-size="10" fill="var(--pdash-axis)" font-family="Inter">{{ $grid['label'] }}</text>
                    @endforeach
                    <path d="{{ $chart['previousPath'] }}" fill="none" stroke="var(--pdash-axis)" stroke-width="1.5" stroke-dasharray="4 4" x-bind:opacity="compare ? 0.75 : 0" />
                    <path d="{{ $chart['areaPath'] }}" fill="url(#pdashRevenueFill)" x-bind:opacity="mode === 'revenue' ? 1 : 0.15" />
                    <path d="{{ $chart['revenuePath'] }}" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" x-bind:opacity="mode === 'revenue' ? 1 : 0.3" />
                    <path d="{{ $chart['profitPath'] }}" fill="none" stroke="#0e9f6a" stroke-width="2" stroke-linecap="round" stroke-dasharray="5 4" x-bind:opacity="mode === 'profit' ? 1 : 0.4" />
                    <line class="pdash-chart-guide" x1="44" x2="44" y1="14" y2="248" stroke="var(--pdash-axis)" stroke-width="1" stroke-dasharray="3 4" opacity="0" />
                    <circle class="pdash-chart-dot pdash-chart-dot--revenue" cx="0" cy="0" r="3.6" fill="#4f46e5" stroke="var(--polka-card)" stroke-width="2" opacity="0" />
                    <circle class="pdash-chart-dot pdash-chart-dot--profit" cx="0" cy="0" r="3.6" fill="#0e9f6a" stroke="var(--polka-card)" stroke-width="2" opacity="0" />
                </svg>
                <div class="pdash-tooltip" data-chart-tooltip style="left: {{ min(596, max(260, $chart['tooltip']['left'])) }}px; top: 30px">
                    <div class="pdash-tooltip-date" data-chart-date>{{ $chart['tooltip']['label'] }}</div>
                    <div class="pdash-tooltip-row"><i style="background:#4f46e5"></i>Выручка <b data-chart-revenue>{{ $chart['tooltip']['revenue'] }}</b></div>
                    <div class="pdash-tooltip-row"><i style="background:#0e9f6a"></i>Прибыль <b data-chart-profit>{{ $chart['tooltip']['profit'] }}</b></div>
                </div>
                <div class="pdash-chart-x">
                    @foreach ($chart['xLabels'] as $label)
                        <span>{{ $label }}</span>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="pdash-panel pdash-alerts">
            <div class="pdash-panel-head">
                <div>
                    <div class="pdash-panel-title">
                        @if (count($alerts) > 0)
                            Требует внимания <span class="pdash-danger">{{ count($alerts) }}</span>
                        @else
                            Всё под контролем
                        @endif
                    </div>
                    <div class="pdash-panel-sub">автоматические проверки</div>
                </div>
                <a class="pdash-link" href="{{ url('/seller/'.($seller?->public_id).'/stocks') }}">Все →</a>
            </div>

            @forelse ($alerts as $alert)
                <div class="pdash-alert">
                    <div class="pdash-alert-icon pdash-alert-icon--{{ $alert->severity->value }}">
                        @switch($alert->type->value)
                            @case('stock_low')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M12 3l9 16H3L12 3z"/><path d="M12 9v5M12 17h.01"/></svg>
                                @break
                            @case('ad_drr')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="3.6"/></svg>
                                @break
                            @case('sync_error')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M12 3l9 16H3L12 3z"/><path d="M12 9v5M12 17h.01"/></svg>
                                @break
                            @default
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M4 5h16v11H9l-5 4V5z"/></svg>
                        @endswitch
                    </div>
                    <div class="pdash-alert-body">
                        <div class="pdash-alert-title">{{ $alert->title }}</div>
                        <div class="pdash-alert-text">{{ $alert->description }}</div>
                        <a class="pdash-alert-action pdash-alert-action--{{ $alert->severity->value }}" href="{{ $alert->action_url ?? '#' }}">Открыть →</a>
                    </div>
                </div>
            @empty
                <div class="pdash-empty pdash-empty--ok">
                    <div class="pdash-empty-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
                    </div>
                    <div class="pdash-empty-title">Новых сигналов нет</div>
                    <div class="pdash-empty-text">Остатки, реклама и отзывы в норме — можно заниматься ростом.</div>
                    <div class="pdash-empty-links">
                        <a href="{{ url('/seller/'.($seller?->public_id).'/stocks') }}">Остатки</a>
                        <a href="{{ url('/seller/'.($seller?->public_id).'/reviews') }}">Отзывы</a>
                        <a href="{{ url('/seller/'.($seller?->public_id).'/advertising') }}">Реклама</a>
                    </div>
                </div>
            @endforelse
        </section>
    </div>

    <div class="pdash-widgets">
        <section class="pdash-panel pdash-widget">
            <div class="pdash-widget-head">
                <span class="pdash-panel-title">Каналы</span>
                <span class="pdash-panel-sub">доля выручки</span>
            </div>
            @php
                $channelTotal = collect($channels)->sum('revenue');
                $channelColors = ['ozon' => '#005bff', 'wildberries' => '#cb11ab'];
                $channelStops = [];
                $channelAcc = 0.0;

                foreach ($channels as $channel) {
                    $from = $channelAcc;
                    $channelAcc += (float) $channel['percent'];
                    $channelStops[] = ($channelColors[$channel['code']] ?? '#a8adb5').' '.$from.'% '.$channelAcc.'%';
                }
            @endphp
            <div class="pdash-widget-body">
                <div class="pdash-donut-sm" style="background: conic-gradient({{ implode(', ', $channelStops) }})">
                    <span>{{ $formatCompact($channelTotal) }}</span>
                </div>
                <div class="pdash-channel-list">
                    @forelse ($channels as $channel)
                        <div class="pdash-channel-row">
                            <i class="mk-dot mk-dot--{{ $channel['code'] === 'ozon' ? 'ozon' : ($channel['code'] === 'wildberries' ? 'wb' : 'gray') }}"></i>
                            <span class="nm">{{ $channel['name'] }}</span>
                            <span class="pc">{{ number_format((float) $channel['percent'], 1, ',', ' ') }}%</span>
                            <span class="vl">{{ $formatCompact($channel['revenue']) }}</span>
                        </div>
                    @empty
                        <div class="pdash-empty">Нет данных за период.</div>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="pdash-panel pdash-widget">
            <div class="pdash-widget-head">
                <span class="pdash-panel-title">Реклама</span>
                <span class="pdash-panel-sub">ДРР и расход</span>
            </div>
            @php $drrTone = $summary['drr'] > 25 ? 'red' : ($summary['drr'] > 15 ? 'amber' : 'green'); @endphp
            <div class="pdash-widget-body">
                <div class="pdash-gauge pdash-gauge--{{ $drrTone }}" style="--p: {{ min(100, (float) $summary['drr'] / 25 * 100) }}">
                    <span>{{ number_format((float) $summary['drr'], 1, ',', ' ') }}%</span>
                </div>
                <div class="pdash-widget-lines">
                    <div class="pdash-widget-line"><span>Расход</span><b>{{ $formatMoney((int) $summary['ads']) }}</b></div>
                    <div class="pdash-widget-line"><span>Порог</span><b>25%</b></div>
                    <div class="pdash-widget-hint">дуга — запас до порога 25%</div>
                </div>
            </div>
        </section>

        <section class="pdash-panel pdash-widget">
            <div class="pdash-widget-head">
                <span class="pdash-panel-title">Остатки</span>
                <span class="pdash-panel-sub">склады и дефицит</span>
            </div>
            <div class="pdash-stock-list">
                <div class="pdash-widget-line"><span><i class="mk-dot mk-dot--red"></i>Дефицит</span><b>{{ number_format((int) $stockSummary['deficit'], 0, ',', ' ') }} SKU</b></div>
                <div class="pdash-widget-line"><span><i class="mk-dot mk-dot--amber"></i>В пути</span><b>{{ number_format((int) $stockSummary['transit'], 0, ',', ' ') }} шт.</b></div>
                <div class="pdash-widget-line"><span><i class="mk-dot mk-dot--green"></i>Доступно</span><b>{{ number_format((int) $stockSummary['available'], 0, ',', ' ') }} шт.</b></div>
                <div class="pdash-widget-line"><span>Средний запас</span><b>{{ number_format((float) $stockSummary['average_days'], 0, ',', ' ') }} дн.</b></div>
            </div>
        </section>
    </div>

    <div class="pdash-insights">
        <section class="pdash-panel pdash-goal" x-data="{ editing: false }">
            <div class="pdash-widget-head">
                <span class="pdash-panel-title">Цель месяца</span>
                <span class="pdash-panel-sub">{{ $goal['month'] }}</span>
            </div>
            <div class="pdash-goal-body">
                @if ($goal['target'] > 0)
                    <div class="pdash-goal-value">
                        {{ $formatMoney($goal['revenue']) }}<span> из {{ $formatMoney($goal['target']) }}</span>
                    </div>
                    <div class="pdash-goal-bar"><i style="width: {{ min(100, max(2, (float) $goal['percent'])) }}%"></i></div>
                    <div class="pdash-goal-meta">
                        {{ number_format((float) $goal['percent'], 1, ',', ' ') }}% · осталось
                        {{ $formatMoney(max(0, (int) $goal['target'] - (int) $goal['revenue'])) }}
                    </div>
                @else
                    <div class="pdash-goal-empty">Цель не задана. Поставьте сумму на месяц — покажем, сколько осталось.</div>
                @endif

                <div class="pdash-goal-actions">
                    <button type="button" class="pdash-goal-edit" x-on:click="editing = ! editing">Изменить</button>
                    @if (session('goal_saved'))
                        <span class="pdash-goal-saved">Сохранено</span>
                    @endif
                </div>

                <form method="POST" action="{{ route('seller.goal', $seller) }}" class="pdash-goal-form" x-show="editing" x-cloak>
                    @csrf
                    <input type="number" name="goal" min="1000" step="1000" placeholder="Сумма, ₽" value="{{ (int) $goal['target'] > 0 ? (int) round($goal['target'] / 100) : '' }}">
                    <button type="submit">Сохранить</button>
                </form>
            </div>
        </section>

        <section class="pdash-panel pdash-abc">
            <div class="pdash-widget-head">
                <span class="pdash-panel-title">ABC-анализ</span>
                <span class="pdash-panel-sub">вклад SKU в выручку</span>
            </div>
            <div class="pdash-abc-body">
                <div class="pdash-abc-bar">
                    <i class="pdash-abc-a" style="width: {{ (float) ($abc['a']['share'] ?? 0) }}%"></i>
                    <i class="pdash-abc-b" style="width: {{ (float) ($abc['b']['share'] ?? 0) }}%"></i>
                    <i class="pdash-abc-c" style="width: {{ (float) ($abc['c']['share'] ?? 0) }}%"></i>
                </div>
                <div class="pdash-abc-legend">
                    <div class="pdash-abc-row"><span><i class="pdash-abc-dot pdash-abc-a"></i>Группа A</span><b>{{ $abc['a']['count'] ?? 0 }} SKU</b><span class="pc">{{ number_format((float) ($abc['a']['share'] ?? 0), 1, ',', ' ') }}%</span></div>
                    <div class="pdash-abc-row"><span><i class="pdash-abc-dot pdash-abc-b"></i>Группа B</span><b>{{ $abc['b']['count'] ?? 0 }} SKU</b><span class="pc">{{ number_format((float) ($abc['b']['share'] ?? 0), 1, ',', ' ') }}%</span></div>
                    <div class="pdash-abc-row"><span><i class="pdash-abc-dot pdash-abc-c"></i>Группа C</span><b>{{ $abc['c']['count'] ?? 0 }} SKU</b><span class="pc">{{ number_format((float) ($abc['c']['share'] ?? 0), 1, ',', ' ') }}%</span></div>
                </div>
                <div class="pdash-abc-note">A — {{ $abc['a']['count'] ?? 0 }} SKU дают {{ number_format((float) ($abc['a']['share'] ?? 0), 0, ',', ' ') }}% выручки</div>

                @if (! empty($abc['top']))
                    <div class="pdash-abc-top">
                        <div class="pdash-abc-top-title">Топ A по выручке</div>
                        @foreach ($abc['top'] as $topProduct)
                            <div class="pdash-abc-top-row">
                                <span class="nm">{{ $topProduct['name'] }}</span>
                                <b>{{ number_format((float) $topProduct['share'], 1, ',', ' ') }}%</b>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="pdash-panel pdash-feed">
            <div class="pdash-widget-head">
                <span class="pdash-panel-title">Что изменилось</span>
                <span class="pdash-panel-sub">к прошлому периоду</span>
            </div>
            <div class="pdash-feed-list">
                @foreach ($feed as $item)
                    <div class="pdash-feed-item">
                        <i class="mk-dot mk-dot--{{ $item['tone'] }}"></i>
                        <div class="pdash-feed-body">
                            <div class="pdash-feed-title">{{ $item['title'] }}</div>
                            <div class="pdash-feed-hint">{{ $item['hint'] }}</div>
                        </div>
                        <b class="pdash-feed-delta pdash-feed-delta--{{ $item['tone'] }}">{{ $item['delta'] }}</b>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="pdash-row3">
        <section class="pdash-panel">
            <div class="pdash-panel-head">
                <div>
                    <div class="pdash-panel-title">Топ товаров по выручке</div>
                    <div class="pdash-panel-sub">{{ $periodLabel }} · {{ count($topProducts) }} товаров по выручке</div>
                </div>
                <a class="pdash-link" href="{{ url('/seller/'.($seller?->public_id).'/products') }}">Все товары →</a>
            </div>
            <div class="pdash-table-wrap">
                <table class="pdash-table">
                    <thead>
                        <tr><th>Товар</th><th>Продажи</th><th>Выручка</th><th>Маржа</th><th>ДРР</th><th>Остаток</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($topProducts as $row)
                            @php $product = $row['product']; @endphp
                            <tr>
                                <td>
                                    <div class="pdash-product">
                                        <div class="pdash-thumb pdash-thumb--{{ $loop->index % 4 }}">
                                            @switch($loop->index % 4)
                                                @case(0)
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M6 8h12l-1.2 10.2a2 2 0 01-2 1.8H9.2a2 2 0 01-2-1.8L6 8z"/><path d="M9 8V6a3 3 0 016 0v2"/></svg>
                                                    @break
                                                @case(1)
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><rect x="5" y="3" width="14" height="18" rx="3"/><path d="M9 8h6"/></svg>
                                                    @break
                                                @case(2)
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M4 9l8-5 8 5v10a2 2 0 01-2 2H6a2 2 0 01-2-2V9z"/><path d="M9 21v-6h6v6"/></svg>
                                                    @break
                                                @default
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M4 12h16M12 4v16"/></svg>
                                            @endswitch
                                        </div>
                                        <div>
                                            <div class="pdash-product-name">{{ $product?->name ?? 'Товар удалён' }}</div>
                                            <div class="pdash-product-sku"><i class="mk-dot mk-dot--{{ match ($product?->marketplace?->code) { 'ozon' => 'ozon', 'wildberries' => 'wb', default => 'gray' } }}"></i>{{ $product?->marketplace?->name }} · {{ $product?->external_sku }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="pdash-num">{{ number_format($row['units'], 0, ',', ' ') }}</td>
                                <td class="pdash-num pdash-strong">{{ $formatMoney($row['revenue']) }}</td>
                                <td class="pdash-num pdash-margin">{{ $row['margin'] !== null ? number_format($row['margin'], 1, ',', ' ').'%' : '—' }}</td>
                                <td class="pdash-num">{{ number_format($row['drr'], 1, ',', ' ') }}%</td>
                                <td>
                                    <div class="pdash-stock">
                                        <span class="pdash-stock-days pdash-stock-days--{{ $row['stock_tone'] }}">{{ $row['stock_days'] !== null ? number_format($row['stock_days'], 0, ',', ' ').' дн.' : '—' }}</span>
                                        <div class="pdash-stock-bar"><i style="width: {{ $row['stock_width'] }}%; background: var(--pdash-{{ $row['stock_tone'] }})"></i></div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="pdash-empty">Пока нет продаж за выбранный период.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="pdash-panel">
            <div class="pdash-panel-head">
                <div>
                    <div class="pdash-panel-title">Структура выручки</div>
                    <div class="pdash-panel-sub">по категориям, {{ $periodLabel }}</div>
                </div>
            </div>
            <div class="pdash-donut-wrap">
                <svg width="112" height="112" viewBox="0 0 112 112" aria-label="Структура выручки по категориям">
                    <circle cx="56" cy="56" r="48" fill="none" stroke="var(--pdash-donut-track)" stroke-width="15" />
                    @foreach ($donutSegments as $segment)
                        <circle cx="56" cy="56" r="48" fill="none" stroke="{{ $segment['color'] }}" stroke-width="15" stroke-dasharray="{{ $segment['dasharray'] }}" stroke-dashoffset="{{ $segment['dashoffset'] }}" transform="rotate(-90 56 56)" />
                    @endforeach
                </svg>
                <div class="pdash-legend-list">
                    @foreach ($structure as $item)
                        <div class="pdash-legend-item"><i style="background: {{ $item['color'] }}"></i>{{ $item['label'] }}<span>{{ number_format($item['percent'], 0, ',', ' ') }}%</span></div>
                    @endforeach
                </div>
            </div>
            <div class="pdash-donut-foot">
                <span>Маржа по категориям</span>
                <a class="pdash-link" href="{{ url('/seller/'.($seller?->public_id).'/reports') }}">Отчёт →</a>
            </div>
        </section>
    </div>

    <div class="pdash-row4">
        <section class="pdash-panel">
            <div class="pdash-panel-head">
                <div>
                    <div class="pdash-panel-title">Магазины</div>
                    <div class="pdash-panel-sub">{{ $periodLabel }} · выручка и прибыль по кабинетам</div>
                </div>
                <a class="pdash-link" href="{{ url('/seller/'.($seller?->public_id).'/marketplace-accounts') }}">Настройки →</a>
            </div>
            <div class="pdash-table-wrap">
                <table class="pdash-table pdash-stores-table">
                    <thead>
                        <tr><th>Магазин</th><th>Выручка</th><th>Прибыль</th><th>Маржа</th><th>Доля</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($accountBreakdown as $account)
                            <tr>
                                <td>
                                    <div class="pdash-store-name">
                                        <i class="mk-dot mk-dot--{{ $account['code'] === 'ozon' ? 'ozon' : ($account['code'] === 'wildberries' ? 'wb' : 'gray') }}"></i>
                                        {{ $account['name'] }}
                                    </div>
                                </td>
                                <td class="pdash-num">{{ $formatMoney((int) $account['revenue']) }}</td>
                                <td class="pdash-num {{ $account['profit'] >= 0 ? 'pdash-positive' : 'pdash-negative' }}">{{ $formatMoney((int) $account['profit']) }}</td>
                                <td class="pdash-num">{{ number_format((float) $account['margin'], 1, ',', ' ') }}%</td>
                                <td>
                                    <div class="pdash-store-share">
                                        <span>{{ number_format((float) $account['share'], 1, ',', ' ') }}%</span>
                                        <i><b style="width: {{ max(2, (float) $account['share']) }}%"></b></i>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="pdash-empty">Пока нет данных по кабинетам.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>


@once
    <script data-chart-interactive>
        (() => {
            const boot = () => {
                document.querySelectorAll('[data-chart-points]').forEach((chart) => {
                    if (chart.dataset.chartBound === '1') {
                        return;
                    }

                    chart.dataset.chartBound = '1';

                    const points = JSON.parse(chart.dataset.chartPoints || '[]');
                    const svg = chart.querySelector('svg');
                    const tooltip = chart.querySelector('[data-chart-tooltip]');

                    if (!points.length || !svg || !tooltip) {
                        return;
                    }

                    const guide = chart.querySelector('.pdash-chart-guide');
                    const revenueDot = chart.querySelector('.pdash-chart-dot--revenue');
                    const profitDot = chart.querySelector('.pdash-chart-dot--profit');
                    const date = chart.querySelector('[data-chart-date]');
                    const revenue = chart.querySelector('[data-chart-revenue]');
                    const profit = chart.querySelector('[data-chart-profit]');
                    const initial = Math.min(Number(chart.dataset.chartInitial || 0), points.length - 1);

                    const placeTooltip = (point) => {
                        const svgRect = svg.getBoundingClientRect();
                        const chartRect = chart.getBoundingClientRect();
                        const x = svgRect.left - chartRect.left + (point.x / 872) * svgRect.width;
                        const maxLeft = Math.max(8, chartRect.width - (tooltip.offsetWidth || 190) - 8);

                        tooltip.style.left = `${Math.min(maxLeft, Math.max(8, x + 12))}px`;
                        tooltip.style.top = '30px';
                    };

                    const activate = (point) => {
                        tooltip.style.opacity = '1';
                        date.textContent = point.label;
                        revenue.textContent = point.revenue;
                        profit.textContent = point.profit;

                        if (guide) {
                            guide.setAttribute('x1', point.x);
                            guide.setAttribute('x2', point.x);
                            guide.style.opacity = '1';
                        }

                        if (revenueDot) {
                            revenueDot.setAttribute('cx', point.x);
                            revenueDot.setAttribute('cy', point.revenueY);
                            revenueDot.style.opacity = '1';
                        }

                        if (profitDot) {
                            profitDot.setAttribute('cx', point.x);
                            profitDot.setAttribute('cy', point.profitY);
                            profitDot.style.opacity = '1';
                        }

                        placeTooltip(point);
                    };

                    const hideMarkers = () => {
                        tooltip.style.opacity = '0';
                        if (guide) guide.style.opacity = '0';
                        if (revenueDot) revenueDot.style.opacity = '0';
                        if (profitDot) profitDot.style.opacity = '0';
                    };

                    hideMarkers();

                    svg.addEventListener('pointermove', (event) => {
                        const rect = svg.getBoundingClientRect();
                        const x = ((event.clientX - rect.left) / rect.width) * 872;
                        let nearest = 0;

                        points.forEach((point, index) => {
                            if (Math.abs(point.x - x) < Math.abs(points[nearest].x - x)) {
                                nearest = index;
                            }
                        });

                        activate(points[nearest]);
                    });

                    svg.addEventListener('pointerleave', hideMarkers);
                });
            };

            document.addEventListener('DOMContentLoaded', boot);
            document.addEventListener('livewire:navigated', boot);
            boot();
        })();
    </script>
@endonce
