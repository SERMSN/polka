@php
    $stats = $reconciliation->stats ?? [];
    $discrepancies = $reconciliation->discrepancies ?? [];
    $domains = ['products' => 'Товары', 'orders' => 'Заказы', 'finance' => 'Финансы'];
@endphp

<div class="space-y-4 text-sm">
    <div class="grid grid-cols-2 gap-3">
        <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Кабинет</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">{{ $reconciliation->account?->name ?? '—' }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Период</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">
                {{ $reconciliation->period_from?->format('d.m.Y') }} — {{ $reconciliation->period_to?->format('d.m.Y') }}
            </div>
        </div>
    </div>

    @foreach ($domains as $key => $label)
        @php
            $row = $stats[$key] ?? [];
            $missing = $discrepancies[$key]['missing'] ?? [];
            $extra = $discrepancies[$key]['extra'] ?? [];
        @endphp
        <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
            <div class="flex items-center justify-between">
                <div class="font-semibold text-gray-950 dark:text-white">{{ $label }}</div>
                <div class="text-xs text-gray-500 dark:text-gray-400">
                    {{ (int) ($row['actual'] ?? 0) }} из {{ (int) ($row['expected'] ?? 0) }}
                </div>
            </div>

            @if (isset($row['expected_total'], $row['actual_total']))
                <div class="mt-1 text-xs {{ $row['expected_total'] === $row['actual_total'] ? 'text-gray-500 dark:text-gray-400' : 'text-amber-600 dark:text-amber-400' }}">
                    Сумма: факт {{ number_format($row['actual_total'] / 100, 2, ',', ' ') }} ₽ ·
                    ожидалось {{ number_format($row['expected_total'] / 100, 2, ',', ' ') }} ₽
                </div>
            @endif

            @if ($missing === [] && $extra === [])
                <div class="mt-2 text-xs text-emerald-600 dark:text-emerald-400">Расхождений нет.</div>
            @else
                @if ($missing !== [])
                    <div class="mt-2 text-xs text-amber-600 dark:text-amber-400">Нет в базе: {{ implode(', ', $missing) }}</div>
                @endif
                @if ($extra !== [])
                    <div class="mt-1 text-xs text-amber-600 dark:text-amber-400">Лишние в базе: {{ implode(', ', $extra) }}</div>
                @endif
            @endif
        </div>
    @endforeach

    @if ($reconciliation->error_message)
        <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
            {{ $reconciliation->error_message }}
        </div>
    @endif
</div>
