<div class="space-y-3">
    @forelse ($runs as $run)
        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
            <div class="flex items-center justify-between gap-3">
                <div class="font-semibold text-sm text-gray-950 dark:text-white">
                    {{ $run->started_at?->format('d.m.Y H:i') ?? '—' }}
                </div>
                <span @class([
                    'rounded-full px-2 py-0.5 text-xs font-semibold',
                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' => $run->status->value === 'success',
                    'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300' => $run->status->value === 'failed',
                    'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' => $run->status->value === 'partial',
                    'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' => ! in_array($run->status->value, ['success', 'failed', 'partial'], true),
                ])>
                    {{ $run->status->label() }}
                </span>
            </div>
            <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                Товары: {{ $run->stats['products'] ?? 0 }}
                · Заказы: {{ $run->stats['orders'] ?? 0 }}
                · Финансы: {{ $run->stats['finance'] ?? 0 }}
                @if (isset($run->stats['from'], $run->stats['to']))
                    · {{ $run->stats['from'] }}–{{ $run->stats['to'] }}
                @endif
                @if ($run->finished_at)
                    · {{ $run->started_at?->diffForHumans($run->finished_at, true) }}
                @endif
            </div>
            @if ($run->error_message)
                <div class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $run->error_message }}</div>
            @endif
        </div>
    @empty
        <div class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">Синхронизаций ещё не было.</div>
    @endforelse
</div>
