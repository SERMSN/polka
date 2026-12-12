<div class="space-y-3">
    @forelse ($reconciliations as $reconciliation)
        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
            <div class="flex items-center justify-between gap-3">
                <div class="font-semibold text-sm text-gray-950 dark:text-white">
                    {{ $reconciliation->period_from->format('d.m.Y') }}–{{ $reconciliation->period_to->format('d.m.Y') }}
                </div>
                <span @class([
                    'rounded-full px-2 py-0.5 text-xs font-semibold',
                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' => $reconciliation->status === 'success',
                    'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' => $reconciliation->status === 'partial',
                    'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300' => $reconciliation->status === 'failed',
                    'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' => ! in_array($reconciliation->status, ['success', 'partial', 'failed'], true),
                ])>
                    {{ $reconciliation->status }}
                </span>
            </div>
            @if ($reconciliation->stats)
                <div class="mt-2 grid grid-cols-3 gap-2 text-xs text-gray-500 dark:text-gray-400">
                    @foreach (['products' => 'Товары', 'orders' => 'Заказы', 'finance' => 'Финансы'] as $key => $label)
                        <div>
                            <div class="font-semibold text-gray-700 dark:text-gray-200">{{ $label }}</div>
                            {{ $reconciliation->stats[$key]['actual'] ?? 0 }} / {{ $reconciliation->stats[$key]['expected'] ?? 0 }}
                        </div>
                    @endforeach
                </div>
            @endif
            @if ($reconciliation->stats)
                @php($hasDetails = collect($reconciliation->stats)->contains(fn (array $row): bool => ($row['missing'] ?? []) !== [] || ($row['extra'] ?? []) !== []))
                @if ($hasDetails)
                    <details class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                        <summary class="cursor-pointer font-medium text-gray-700 dark:text-gray-200">Показать расхождения</summary>
                        @foreach (['products' => 'Товары', 'orders' => 'Заказы', 'finance' => 'Финансы'] as $key => $label)
                            @php($row = $reconciliation->stats[$key] ?? [])
                            @if (($row['missing'] ?? []) !== [] || ($row['extra'] ?? []) !== [])
                                <div class="mt-2">
                                    <span class="font-semibold">{{ $label }}:</span>
                                    @if (($row['missing'] ?? []) !== [])
                                        <span class="text-red-600 dark:text-red-400">нет в БД: {{ implode(', ', array_slice($row['missing'], 0, 10)) }}</span>
                                    @endif
                                    @if (($row['extra'] ?? []) !== [])
                                        <span class="text-amber-600 dark:text-amber-400">лишние: {{ implode(', ', array_slice($row['extra'], 0, 10)) }}</span>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </details>
                @endif
            @endif

            @if ($reconciliation->error_message)
                <div class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $reconciliation->error_message }}</div>
            @endif
        </div>
    @empty
        <div class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">Сверок ещё не было.</div>
    @endforelse
</div>
