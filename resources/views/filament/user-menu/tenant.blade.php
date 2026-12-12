@php
    $tenant = filament()->getTenant();
    $accountsCount = $tenant instanceof \App\Models\Seller ? $tenant->accounts()->count() : 0;
@endphp

@if ($tenant instanceof \App\Models\Seller)
    <div class="px-3 pb-2 pt-1">
        <div class="text-[10px] uppercase tracking-wider text-gray-400 dark:text-gray-500">Кабинет</div>
        <div class="mt-1 flex items-center gap-2">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-gray-950 text-[11px] font-semibold text-white dark:bg-white dark:text-gray-950">
                {{ mb_substr($tenant->name, 0, 1) }}
            </span>
            <div class="min-w-0">
                <div class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $tenant->name }}</div>
                <div class="text-[11px] text-gray-500 dark:text-gray-400">
                    {{ $accountsCount }} {{ trans_choice('магазин|магазина|магазинов', $accountsCount) }}
                </div>
            </div>
        </div>
    </div>
    <div class="mx-3 mb-1 border-t border-gray-100 dark:border-white/10"></div>
@endif
