@php
    $tenant = filament()->getTenant();
    $periods = [7 => '7 дней', 30 => '30 дней', 90 => '90 дней'];
    $cards = [
        ['type' => 'orders', 'title' => 'Заказы', 'count' => $ordersCount, 'hint' => 'Номер, статус, дата, сумма, комиссия'],
        ['type' => 'products', 'title' => 'Товары', 'count' => $productsCount, 'hint' => 'SKU, название, цена, себестоимость'],
        ['type' => 'finance', 'title' => 'Финансы', 'count' => $financeCount, 'hint' => 'Операции, даты и суммы'],
    ];
@endphp

<x-filament-panels::page>
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($periods as $value => $label)
            <a
                href="{{ url()->current() }}?period={{ $value }}"
                @class([
                    'rounded-lg border px-3 py-1.5 text-sm',
                    'border-primary-600 bg-primary-600 text-white' => $period === $value,
                    'border-gray-200 text-gray-700 dark:border-white/10 dark:text-gray-300' => $period !== $value,
                ])
            >{{ $label }}</a>
        @endforeach
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($cards as $card)
            <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
                <div>
                    <div class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $card['title'] }}</div>
                    <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $card['count'] }}</div>
                    <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $card['hint'] }}</div>
                </div>

                <a
                    href="{{ route('seller.reports.export', ['seller' => $tenant, 'type' => $card['type'], 'period' => $period]) }}"
                    class="mt-4 inline-flex items-center justify-center rounded-lg bg-gray-950 px-3 py-2 text-sm font-medium text-white hover:bg-gray-800 dark:bg-white dark:text-gray-950"
                >
                    Скачать CSV
                </a>
            </div>
        @endforeach
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400">
        Файлы выгружаются в CSV с разделителем «;» и BOM — Excel открывает их без настройки кодировки.
    </p>
</x-filament-panels::page>
