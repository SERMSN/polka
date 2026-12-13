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
                @php($gradientId = 'pdashSpark'.$loop->index)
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
        <section class="pdash-panel" x-data="{ mode: 'revenue' }">
            <div class="pdash-panel-head">
                <div>
                    <div class="pdash-panel-title">Выручка и чистая прибыль</div>
                    <div class="pdash-panel-sub">по дням, {{ $periodLabel }}</div>
                </div>
                <div class="pdash-chart-tabs">
                    <button type="button" x-on:click="mode = 'revenue'" x-bind:class="mode === 'revenue' && 'on'">Выручка</button>
                    <button type="button" x-on:click="mode = 'profit'" x-bind:class="mode === 'profit' && 'on'">Прибыль</button>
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
                    <div class="pdash-panel-title">Требует внимания <span class="pdash-danger">{{ count($alerts) }}</span></div>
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
                <div class="pdash-empty">Новых сигналов нет — всё под контролем.</div>
            @endforelse
        </section>
    </div>

    <div class="pdash-row3">
        <section class="pdash-panel">
            <div class="pdash-panel-head">
                <div>
                    <div class="pdash-panel-title">Топ товаров по выручке</div>
                    <div class="pdash-panel-sub">{{ $periodLabel }} · {{ count($topProducts) }} из 1 248 SKU</div>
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
                            @php($product = $row['product'])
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

    <div class="pdash-syncbar">
        <span class="pdash-syncbar-text">
            <i class="mk-dot mk-dot--green"></i><span class="ok">Синхронизировано</span>
            · {{ $accountsCount }} {{ trans_choice('магазин|магазина|магазинов', $accountsCount) }} · Ozon и WB · {{ $updatedAt }}
        </span>
        <span class="pdash-syncbar-right">
            @if (in_array('ozon', $marketplaceCodes, true))
                <span class="pfoot-badge pfoot-badge--ozon" title="Ozon">O</span>
            @endif
            @if (in_array('wildberries', $marketplaceCodes, true))
                <span class="pfoot-badge pfoot-badge--wb" title="Wildberries">W</span>
            @endif
            <span class="pfoot-badge pfoot-badge--count" title="Магазинов">{{ $accountsCount }}</span>
            <a href="{{ url()->current() }}">Обновить</a>
        </span>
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
