@php
    $statusStyles = [
        'processed' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
        'failed' => 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300',
        'skipped' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300',
    ];
@endphp

<div class="space-y-3">
    @forelse ($events as $event)
        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
            <div class="flex items-center justify-between gap-3">
                <div class="text-sm font-semibold text-gray-950 dark:text-white">
                    {{ $event->event_type ?? 'unknown' }}
                    @if ($event->external_event_id)
                        <span class="ml-1 text-xs font-normal text-gray-400 dark:text-gray-500">#{{ $event->external_event_id }}</span>
                    @endif
                </div>
                <span @class([
                    'rounded-full px-2 py-0.5 text-xs font-semibold',
                    $statusStyles[$event->status] ?? 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
                ])>
                    {{ $event->status }}
                </span>
            </div>
            <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                {{ $event->received_at?->format('d.m.Y H:i:s') }}
                @if ($event->processed_at)
                    · обработано {{ $event->processed_at->format('d.m.Y H:i:s') }}
                @endif
            </div>
            @if ($event->status === 'processed' && $event->error_message)
                <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $event->error_message }}</div>
            @elseif ($event->error_message)
                <div class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $event->error_message }}</div>
            @endif
        </div>
    @empty
        <div class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">Webhook-событий ещё не было.</div>
    @endforelse
</div>
