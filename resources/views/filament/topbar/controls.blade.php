@php
    use App\Support\Filters\PeriodFilter;

    $base = url()->current();
    $filter = PeriodFilter::fromRequest();
    $marketplace = (string) request()->query('marketplace', '');
    $marketplace = in_array($marketplace, ['ozon', 'wildberries'], true) ? $marketplace : '';

    $link = static fn (array $query): string => $base.'?'.http_build_query(array_filter($query, static fn ($value): bool => $value !== ''));

    $presets = [7 => 'Последние 7 дней', 14 => 'Последние 14 дней', 30 => '1 месяц', 90 => '1 квартал'];
    $marketplaceQuery = $marketplace !== '' ? ['marketplace' => $marketplace] : [];
@endphp

<div class="pdash-top-controls">
    <div class="pdash-seg">
        <a href="{{ $link([...$filter->query(), ...[]]) }}" class="{{ $marketplace === '' ? 'is-on' : '' }}">Все</a>
        <a href="{{ $link([...$filter->query(), 'marketplace' => 'ozon']) }}" class="{{ $marketplace === 'ozon' ? 'is-on' : '' }}"><span class="pdash-dot pdash-dot--ozon"></span>Ozon</a>
        <a href="{{ $link([...$filter->query(), 'marketplace' => 'wildberries']) }}" class="{{ $marketplace === 'wildberries' ? 'is-on' : '' }}"><span class="pdash-dot pdash-dot--wb"></span>WB</a>
    </div>

    <div
        class="relative"
        x-data="{
            open: false,
            from: '{{ $filter->from->toDateString() }}',
            to: '{{ $filter->to->toDateString() }}',
            apply() {
                const base = '{{ $base }}';
                const params = new URLSearchParams({ from: this.from, to: this.to });
                @if ($marketplace !== '')
                    params.set('marketplace', '{{ $marketplace }}');
                @endif
                window.location.href = base + '?' + params.toString();
            },
        }"
        @click.outside="open = false"
    >
        <button type="button" class="pdash-tbtn pdash-period" @click="open = !open" aria-haspopup="true" :aria-expanded="open.toString()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
            <span>{{ $filter->label }}</span>
            <svg class="ml-1 h-3 w-3 opacity-60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 9l6 6 6-6"/></svg>
        </button>

        <div
            x-show="open"
            x-transition.origin.top.right
            x-cloak
            class="absolute right-0 z-50 mt-2 w-72 overflow-hidden rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-white/10 dark:bg-gray-900"
        >
            @foreach ($presets as $days => $label)
                <a
                    href="{{ $link(['period' => (string) $days, ...$marketplaceQuery]) }}"
                    @class([
                        'flex items-center justify-between rounded-lg px-3 py-2 text-sm',
                        'bg-gray-100 font-medium text-gray-950 dark:bg-white/10 dark:text-white' => ! $filter->isCustom && $filter->days() === $days,
                        'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5' => $filter->isCustom || $filter->days() !== $days,
                    ])
                >
                    {{ $label }}
                    @if (! $filter->isCustom && $filter->days() === $days)
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 13l4 4L19 7"/></svg>
                    @endif
                </a>
            @endforeach

            <div class="mt-2 border-t border-gray-100 pt-2 dark:border-white/10">
                <div class="px-3 pb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Другой период</div>
                <div class="flex items-center gap-2 px-3">
                    <input type="date" x-model="from" class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs text-gray-900 dark:border-white/10 dark:bg-gray-950 dark:text-gray-100" aria-label="С даты">
                    <span class="text-xs text-gray-400">—</span>
                    <input type="date" x-model="to" class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs text-gray-900 dark:border-white/10 dark:bg-gray-950 dark:text-gray-100" aria-label="По дату">
                </div>
                <button
                    type="button"
                    @click="apply()"
                    class="mt-2 w-full rounded-lg bg-gray-950 px-3 py-2 text-xs font-medium text-white hover:bg-gray-800 dark:bg-white dark:text-gray-950 dark:hover:bg-gray-200"
                >Применить</button>
            </div>
        </div>
    </div>
</div>
