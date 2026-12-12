@php
    $tenant = filament()->getTenant();
    $base = $tenant ? url('/seller/'.$tenant->public_id) : url('/seller');
    $period = (int) request()->query('period', 30);
    $period = in_array($period, [7, 30, 90], true) ? $period : 30;
    $marketplace = (string) request()->query('marketplace', '');
    $periodEnd = $periodEnd ?? now();
    $monthStart = $periodEnd->copy()->subDays(29);
    $monthText = $monthStart->translatedFormat('j M').'–'.$periodEnd->translatedFormat('j M');
@endphp

<form class="pdash-top-controls" method="GET" action="{{ $base }}">
    <div class="pdash-seg">
        <a href="{{ $base }}?period={{ $period }}" class="{{ $marketplace === '' ? 'is-on' : '' }}">Все</a>
        <a href="{{ $base }}?period={{ $period }}&marketplace=ozon" class="{{ $marketplace === 'ozon' ? 'is-on' : '' }}"><span class="pdash-dot pdash-dot--ozon"></span>Ozon</a>
        <a href="{{ $base }}?period={{ $period }}&marketplace=wildberries" class="{{ $marketplace === 'wildberries' ? 'is-on' : '' }}"><span class="pdash-dot pdash-dot--wb"></span>WB</a>
    </div>

    <label class="pdash-tbtn pdash-period">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
        <select name="period" onchange="this.form.submit()" aria-label="Период">
            <option value="7" @selected($period === 7)>Последние 7 дней</option>
            <option value="30" @selected($period === 30)>{{ $monthText }}</option>
            <option value="90" @selected($period === 90)>Последние 90 дней</option>
        </select>
    </label>

    @if ($marketplace !== '')
        <input type="hidden" name="marketplace" value="{{ $marketplace }}">
    @endif

    <a class="pdash-tbtn" href="{{ $base }}/reports">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M12 3v12M8 11l4 4 4-4M4 20h16"/></svg>
        Экспорт
    </a>
</form>
