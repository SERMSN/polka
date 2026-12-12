@php
    $stats = $run->stats ?? [];
@endphp

<div class="space-y-4 text-sm">
    <div class="grid grid-cols-2 gap-3">
        <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Кабинет</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">{{ $run->account?->name ?? '—' }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Тип / статус</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">
                {{ $run->type?->label() ?? '—' }} · {{ $run->status?->label() ?? '—' }}
            </div>
        </div>
        <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Запуск</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">{{ $run->started_at?->format('d.m.Y H:i:s') ?? '—' }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
            <div class="text-xs text-gray-500 dark:text-gray-400">Завершение</div>
            <div class="mt-1 font-semibold text-gray-950 dark:text-white">{{ $run->finished_at?->format('d.m.Y H:i:s') ?? '—' }}</div>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-3">
        @foreach (['products' => 'Товары', 'orders' => 'Заказы', 'finance' => 'Финансы'] as $key => $label)
            <div class="rounded-xl border border-gray-200 p-3 text-center dark:border-white/10">
                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</div>
                <div class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ (int) ($stats[$key] ?? 0) }}</div>
            </div>
        @endforeach
    </div>

    @if ($run->error_message)
        <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
            {{ $run->error_message }}
        </div>
    @endif
</div>
