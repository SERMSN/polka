<div class="space-y-3 text-sm">
    <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
        <span class="rounded-full border border-gray-200 px-2 py-0.5 dark:border-white/10">{{ $event->event_type }}</span>
        @if ($event->external_event_id)
            <span class="rounded-full border border-gray-200 px-2 py-0.5 dark:border-white/10">#{{ $event->external_event_id }}</span>
        @endif
        <span>{{ $event->received_at?->format('d.m.Y H:i:s') }}</span>
    </div>

    <pre class="max-h-[420px] overflow-auto rounded-xl border border-gray-200 bg-gray-50 p-3 text-xs text-gray-800 dark:border-white/10 dark:bg-gray-950 dark:text-gray-200">{{ json_encode($event->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>

    @if ($event->error_message)
        <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
            {{ $event->error_message }}
        </div>
    @endif
</div>
