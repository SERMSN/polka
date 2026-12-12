<div class="space-y-3">
    @forelse ($events as $event)
        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
            <div class="flex items-center justify-between gap-3">
                <div class="font-semibold text-sm text-gray-950 dark:text-white">{{ $event->event_type ?? 'unknown' }}</div>
                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">
                    {{ $event->status }}
                </span>
            </div>
            <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                {{ $event->received_at?->format('d.m.Y H:i:s') }}
                @if ($event->processed_at)
                    · обработано {{ $event->processed_at->format('d.m.Y H:i:s') }}
                @endif
            </div>
            @if ($event->error_message)
                <div class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $event->error_message }}</div>
            @endif
        </div>
    @empty
        <div class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">Webhook-событий ещё не было.</div>
    @endforelse
</div>
