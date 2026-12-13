<button
    type="button"
    class="pdash-collapse-btn"
    x-cloak
    x-show="$store.sidebar.isOpen"
    x-on:click="$store.sidebar.close()"
    aria-label="Свернуть меню"
>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M11 17l-5-5 5-5M18 17l-5-5 5-5"/></svg>
</button>
<button
    type="button"
    class="pdash-collapse-btn"
    x-cloak
    x-show="! $store.sidebar.isOpen"
    x-on:click="$store.sidebar.open()"
    aria-label="Развернуть меню"
>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M13 17l5-5-5-5M6 17l5-5-5-5"/></svg>
</button>

@php
    $route = request()->route()?->getName() ?? '';

    $current = match (true) {
        str_contains($route, 'product-cards') => 'Карточки',
        str_contains($route, 'unit-economics') => 'Юнит-экономика',
        str_contains($route, 'advertising') => 'Реклама',
        str_contains($route, 'marketplace-accounts') => 'Настройки',
        str_contains($route, 'sync-runs') => 'Синхронизации',
        str_contains($route, 'reconciliations') => 'Сверки',
        str_contains($route, 'webhooks') => 'Webhooks',
        str_contains($route, 'subscription') => 'Подписка',
        str_contains($route, 'alerts') => 'Алерты',
        str_contains($route, 'reviews') => 'Отзывы',
        str_contains($route, 'prices') => 'Цены',
        str_contains($route, 'reports') => 'Отчёты',
        str_contains($route, 'stocks') => 'Остатки',
        str_contains($route, 'products') => 'Товары',
        str_contains($route, 'finance') => 'Финансы',
        str_contains($route, 'orders') => 'Заказы',
        default => 'Обзор',
    };
@endphp

<div class="pdash-crumbs">
    <span>Кабинет</span>
    <i>/</i>
    <b>{{ $current }}</b>
</div>
