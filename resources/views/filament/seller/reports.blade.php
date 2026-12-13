@php
    $tenant = filament()->getTenant();
    $cards = [
        ['type' => 'orders', 'title' => 'Заказы', 'count' => $ordersCount, 'hint' => 'Номер, статус, дата, сумма, комиссия'],
        ['type' => 'products', 'title' => 'Товары', 'count' => $productsCount, 'hint' => 'SKU, название, цена, себестоимость'],
        ['type' => 'finance', 'title' => 'Финансы', 'count' => $financeCount, 'hint' => 'Операции, даты и суммы'],
    ];
@endphp

<x-filament-panels::page>
    <p class="text-xs text-gray-500 dark:text-gray-400">Период: <span class="font-medium text-gray-700 dark:text-gray-200">{{ $periodLabel }}</span> — меняется в шапке.</p>

    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($cards as $card)
            <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
                <div>
                    <div class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $card['title'] }}</div>
                    <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $card['count'] }}</div>
                    <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $card['hint'] }}</div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2">
                    <a
                        href="{{ route('seller.reports.export', ['seller' => $tenant, 'type' => $card['type'], 'from' => $from, 'to' => $to, 'format' => 'csv']) }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50 dark:border-white/10 dark:text-gray-100 dark:hover:bg-white/5"
                    >
                        CSV
                    </a>
                    <a
                        href="{{ route('seller.reports.export', ['seller' => $tenant, 'type' => $card['type'], 'from' => $from, 'to' => $to, 'format' => 'xlsx']) }}"
                        class="inline-flex items-center justify-center rounded-lg bg-gray-950 px-3 py-2 text-sm font-medium text-white hover:bg-gray-800 dark:bg-white dark:text-gray-950"
                    >
                        XLSX
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400">
        CSV — с разделителем «;» и BOM, открывается в Excel без настройки кодировки. XLSX — готовый лист с шапкой.
    </p>
</x-filament-panels::page>
