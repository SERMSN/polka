@php
    use App\Support\Money\Money;

    $positiveTotal = max(1, collect($summary['structure'])->sum(fn (array $row): int => max(0, (int) $row['amount'])));
@endphp

<x-filament-panels::page>
    <div class="ue-kpis">
        <div class="ue-kpi">
            <div class="ue-kpi-label">Выручка · {{ $marketplaceLabel }}</div>
            <div class="ue-kpi-value">{{ Money::formatCompact($summary['revenue']) }}</div>
            <div class="ue-kpi-hint">за {{ $periodLabel }}</div>
        </div>
        <div class="ue-kpi">
            <div class="ue-kpi-label">Расходы</div>
            <div class="ue-kpi-value">{{ Money::formatCompact($summary['expenses']) }}</div>
            <div class="ue-kpi-hint">себестоимость, комиссии, реклама</div>
        </div>
        <div @class(['ue-kpi', 'ue-kpi--accent'])>
            <div class="ue-kpi-label">Чистая прибыль</div>
            <div @class(['ue-kpi-value', 'is-negative' => $summary['profit'] < 0])>{{ Money::formatCompact($summary['profit']) }}</div>
            <div class="ue-kpi-hint">{{ number_format((float) $summary['margin'], 1, ',', ' ') }}% маржи</div>
        </div>
        <div class="ue-kpi">
            <div class="ue-kpi-label">Маржа</div>
            <div class="ue-kpi-value">{{ number_format((float) $summary['margin'], 1, ',', ' ') }}%</div>
            <div class="ue-kpi-hint">от выручки</div>
        </div>
        <div class="ue-kpi">
            <div class="ue-kpi-label">ДРР</div>
            <div @class(['ue-kpi-value', 'is-warning' => $summary['drr'] > 25, 'is-good' => $summary['drr'] <= 25])>
                {{ number_format((float) $summary['drr'], 1, ',', ' ') }}%
            </div>
            <div class="ue-kpi-hint">реклама / выручка</div>
        </div>
    </div>

    <div class="ue-grid">
        <div class="ue-card">
            <div class="ue-card-head">
                <div>
                    <div class="ue-card-title">Из чего состоит цена</div>
                    <div class="ue-card-sub">{{ $periodLabel }} · {{ $summary['products'] }} товаров · {{ number_format((int) $summary['units'], 0, ',', ' ') }} продаж</div>
                </div>
                <div class="ue-card-sum">{{ Money::format((int) $summary['revenue']) }}</div>
            </div>

            <div class="ue-bar">
                @foreach ($summary['structure'] as $row)
                    <div
                        style="width: {{ max(0, (int) $row['amount']) / $positiveTotal * 100 }}%; background: {{ $row['color'] }}"
                        title="{{ $row['label'] }} · {{ Money::format((int) $row['amount']) }}"
                    ></div>
                @endforeach
            </div>

            <div class="ue-legend">
                @foreach ($summary['structure'] as $row)
                    <div class="ue-legend-row">
                        <span class="nm"><i style="background: {{ $row['color'] }}"></i>{{ $row['label'] }}</span>
                        <span class="pc">{{ number_format((float) $row['percent'], 0, ',', ' ') }}%</span>
                        <span @class(['vl', 'is-negative' => $row['amount'] < 0])>{{ Money::format((int) $row['amount']) }}</span>
                    </div>
                @endforeach
            </div>

            <div class="ue-foot">
                <span>Прибыль за период</span>
                <b @class(['is-negative' => $summary['profit'] < 0])>{{ Money::format((int) $summary['profit']) }}</b>
            </div>
        </div>

        <aside class="ue-card ue-potential">
            <div class="ue-card-head">
                <div>
                    <div class="ue-card-title">Потенциал</div>
                    <div class="ue-card-sub">сколько можно добавить к прибыли</div>
                </div>
            </div>

            @forelse ($potential as $row)
                <div class="ue-potential-row">
                    <div>
                        <div class="ue-potential-label">{{ $row['label'] }}</div>
                        <div class="ue-potential-hint">{{ $row['hint'] }}</div>
                    </div>
                    <div class="ue-potential-delta">+{{ Money::format((int) $row['delta'], false) }}</div>
                </div>
            @empty
                <div class="ue-potential-empty">Всё уже хорошо: заметных точек роста по текущей структуре нет.</div>
            @endforelse

            <div class="ue-potential-foot">Оценка по текущей структуре расходов</div>
        </aside>
    </div>

    <p class="ue-note">
        Период и канал переключаются в шапке. Нажмите «Расчёт», чтобы разобрать товар по статьям.
    </p>

    {{ $this->table }}
</x-filament-panels::page>
