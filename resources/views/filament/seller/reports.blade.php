@php
    use Carbon\CarbonImmutable;

    $tenant = filament()->getTenant();
    $cards = [
        [
            'type' => 'orders',
            'title' => 'Заказы',
            'count' => $ordersCount,
            'hint' => 'Номер, статус, дата, сумма, комиссия',
            'icon' => '<path d="M6 2h12a2 2 0 0 1 2 2v18l-4-2-4 2-4-2-4 2V4a2 2 0 0 1 2-2z"/><path d="M8 7h8M8 11h8M8 15h5"/>',
        ],
        [
            'type' => 'products',
            'title' => 'Товары',
            'count' => $productsCount,
            'hint' => 'SKU, название, цена, себестоимость',
            'icon' => '<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/>',
        ],
        [
            'type' => 'finance',
            'title' => 'Финансы',
            'count' => $financeCount,
            'hint' => 'Операции, даты и суммы',
            'icon' => '<rect x="3" y="6" width="18" height="14" rx="3"/><path d="M3 10h18M16 15h2"/>',
        ],
    ];
@endphp

<x-filament-panels::page>
    <p class="report-period">Период: <b>{{ $periodLabel }}</b> — меняется в шапке.</p>

    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($cards as $card)
            @php($last = $lastExports[$card['type']] ?? null)
            <div class="report-card">
                <div class="report-card-top">
                    <div class="report-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">{!! $card['icon'] !!}</svg>
                    </div>
                    <div>
                        <div class="report-title">{{ $card['title'] }}</div>
                        <div class="report-count">{{ number_format($card['count'], 0, ',', ' ') }}</div>
                    </div>
                </div>

                <div class="report-hint">{{ $card['hint'] }}</div>

                <div class="report-last">
                    @if ($last)
                        Последняя выгрузка: {{ CarbonImmutable::parse($last)->format('d.m.Y H:i') }}
                    @else
                        Ещё не выгружали
                    @endif
                </div>

                <div class="report-actions">
                    <a
                        href="{{ route('seller.reports.export', ['seller' => $tenant, 'type' => $card['type'], 'from' => $from, 'to' => $to, 'format' => 'csv']) }}"
                        class="report-btn report-btn--ghost"
                    >CSV</a>
                    <a
                        href="{{ route('seller.reports.export', ['seller' => $tenant, 'type' => $card['type'], 'from' => $from, 'to' => $to, 'format' => 'xlsx']) }}"
                        class="report-btn report-btn--primary"
                    >XLSX</a>
                </div>
            </div>
        @endforeach
    </div>

    <p class="report-note">
        CSV — с разделителем «;» и BOM, открывается в Excel без настройки кодировки. XLSX — готовый лист с шапкой.
    </p>
</x-filament-panels::page>
