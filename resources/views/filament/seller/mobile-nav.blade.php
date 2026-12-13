@php
    $tenant = filament()->getTenant();
    $base = $tenant ? url('/seller/'.$tenant->public_id) : null;
    $path = request()->path();
@endphp

@if ($base)
    <nav class="pdash-mobilenav" aria-label="Быстрая навигация">
        <a href="{{ $base }}" @class(['pdash-mobilenav-item', 'is-on' => $path === 'seller/'.$tenant->public_id])>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>
            <span>Обзор</span>
        </a>
        <a href="{{ $base.'/products' }}" @class(['pdash-mobilenav-item', 'is-on' => str_contains($path, '/products')])>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/></svg>
            <span>Товары</span>
        </a>
        <a href="{{ $base.'/alerts' }}" @class(['pdash-mobilenav-item', 'is-on' => str_contains($path, '/alerts')])>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 10-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
            <span>Алерты</span>
        </a>
        <button type="button" class="pdash-mobilenav-item" x-on:click="$store.sidebar.open()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            <span>Ещё</span>
        </button>
    </nav>
@endif
