<div class="space-y-4 text-sm">
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="rounded-full border border-gray-200 px-2 py-0.5 dark:border-white/10">{{ $error->class }}</span>
        <span class="text-gray-500">{{ $error->last_seen_at?->format('d.m.Y H:i:s') }}</span>
        <span class="text-gray-500">повторов: {{ $error->count }}</span>
        @if ($error->url)
            <span class="text-gray-500">{{ $error->method }} {{ $error->url }}</span>
        @endif
    </div>

    <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200">
        {{ $error->message }}
    </div>

    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $error->file }}:{{ $error->line }}</div>

    @if (! empty($error->context['trace']))
        <pre class="max-h-[360px] overflow-auto rounded-xl border border-gray-200 bg-gray-50 p-3 text-xs text-gray-800 dark:border-white/10 dark:bg-gray-950 dark:text-gray-200">{{ implode("\n", $error->context['trace']) }}</pre>
    @endif
</div>
