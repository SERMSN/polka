@php
    use App\Support\Money\Money;

    $values = $history->pluck('price')->map(fn ($price): int => (int) $price)->all();
    $last = $history->last();
@endphp

<div class="space-y-4 text-sm">
    <div class="text-xs text-gray-500 dark:text-gray-400">
        {{ $product->external_sku }} · {{ $product->name }}
    </div>

    @if (count($values) > 1)
        <div class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
            {!! \App\Support\Charts\SvgChart::sparklineArea($values, 520, 90) !!}
        </div>
    @endif

    <div class="divide-y divide-gray-100 rounded-xl border border-gray-200 dark:divide-white/10 dark:border-white/10">
        @foreach ($history->sortByDesc('recorded_at')->take(10) as $row)
            <div class="flex items-center justify-between px-3 py-2">
                <div class="text-gray-500 dark:text-gray-400">{{ $row->recorded_at?->format('d.m.Y') }}</div>
                <div class="font-medium text-gray-950 dark:text-white">{{ Money::format((int) $row->price) }}</div>
            </div>
        @endforeach
    </div>

    @if ($last)
        <div class="text-xs text-gray-500 dark:text-gray-400">
            Последнее изменение: {{ $last->recorded_at?->format('d.m.Y H:i') }} · источник: {{ $last->source }}
        </div>
    @endif
</div>
