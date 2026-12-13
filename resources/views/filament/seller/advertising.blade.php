<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Расход · {{ $periodLabel }}</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ \App\Support\Money\Money::format($totalSpend) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Выручка с рекламы</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ \App\Support\Money\Money::format($totalRevenue) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">ДРР</div>
            <div class="mt-1 text-2xl font-semibold {{ $totalDrr > 25 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $totalDrr }}%</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Активных кампаний</div>
            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $activeCampaigns }}</div>
        </div>
    </div>


    @if (! empty($topCampaigns))
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ($topCampaigns as $campaign)
                @php($tone = $campaign['drr'] > 25 ? 'red' : ($campaign['drr'] > 15 ? 'amber' : 'green'))
                <div class="adv-card">
                    <div class="drr-ring drr-ring--{{ $tone }}" style="--drr: {{ min(100, max(2, (float) $campaign['drr'])) }};">
                        <span>{{ number_format((float) $campaign['drr'], 1, ',', ' ') }}%</span>
                    </div>
                    <div class="adv-card-body">
                        <div class="adv-card-title">{{ $campaign['name'] }}</div>
                        <div class="adv-card-sub">{{ $campaign['account'] ?: 'Все каналы' }}</div>
                        <div class="adv-card-spend">Расход · {{ \App\Support\Money\Money::format((int) $campaign['spend']) }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{ $this->table }}
</x-filament-panels::page>
