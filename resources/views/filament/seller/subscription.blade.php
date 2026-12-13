@php
    use App\Models\Plan;
    use App\Services\Billing\PlanLimits;
@endphp

<x-filament-panels::page>
    @if ($trialDays !== null)
        <div @class([
            'rounded-xl border p-4 text-sm',
            'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200' => $trialDays > 0,
            'border-red-200 bg-red-50 text-red-900 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200' => $trialDays <= 0,
        ])>
            @if ($trialDays > 0)
                Пробный период: осталось <strong>{{ $trialDays }} {{ trans_choice('день|дня|дней', $trialDays) }}</strong>. После окончания данные сохранятся, но синхронизация приостановится.
            @else
                Пробный период закончился. Выберите тариф, чтобы продолжить синхронизацию.
            @endif
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Текущий тариф</div>
            <div class="mt-1 flex items-center gap-3">
                <div class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $plan?->name ?? 'Нет тарифа' }}</div>
                @if ($subscription)
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs font-semibold',
                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' => $subscription->status->value === 'active',
                        'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300' => $subscription->status->value === 'trialing',
                        'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' => $subscription->status->value === 'past_due',
                        'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' => in_array($subscription->status->value, ['cancelled', 'expired'], true),
                    ])>{{ $subscription->status->label() }}</span>
                @endif
            </div>
            @if ($plan)
                <div class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                    {{ $formatMoney($subscription?->price ?? $plan->price_monthly) }} / {{ $subscription?->billing_cycle?->label() ?? 'мес' }}
                    @if ($subscription?->ends_at)
                        · оплачен до {{ $subscription->ends_at->format('d.m.Y') }}
                    @endif
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Использование лимитов</div>
            <div class="mt-3 space-y-3">
                @foreach (\App\Services\Billing\PlanLimits::KEYS as $key)
                    @php($limit = $limits[$key] ?? 0)
                    @php($used = $usage[$key] ?? 0)
                    <div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-600 dark:text-gray-300">{{ PlanLimits::LABELS[$key] }}</span>
                            <span class="font-medium text-gray-950 dark:text-white">
                                {{ number_format($used, 0, ',', ' ') }}@if ($limit > 0) / {{ number_format($limit, 0, ',', ' ') }}@else / ∞ @endif
                            </span>
                        </div>
                        <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                            <div @class([
                                'h-full rounded-full',
                                'bg-emerald-500' => ($percents[$key] ?? 0) < 80,
                                'bg-amber-500' => ($percents[$key] ?? 0) >= 80 && ($percents[$key] ?? 0) < 100,
                                'bg-red-500' => ($percents[$key] ?? 0) >= 100,
                            ]) style="width: {{ max(2, $percents[$key] ?? 0) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>


    @if ($nextPlan)
        <div class="sub-next">
            <div class="sub-next-head">
                <div>
                    <div class="sub-next-title">Что даст тариф «{{ $nextPlan->name }}»</div>
                    <div class="sub-next-sub">Следующая ступень после «{{ $plan?->name ?? 'текущего' }}»</div>
                </div>
                <div class="sub-next-price">{{ $formatMoney($nextPlan->price_monthly) }} <span>/ мес</span></div>
            </div>
            <div class="sub-next-gains">
                @if (($nextPlanGains['skus'] ?? 0) > 0)
                    <span class="sub-gain">+{{ number_format($nextPlanGains['skus'], 0, ',', ' ') }} SKU</span>
                @endif
                @if (($nextPlanGains['accounts'] ?? 0) > 0)
                    <span class="sub-gain">+{{ $nextPlanGains['accounts'] }} {{ trans_choice('магазин|магазина|магазинов', $nextPlanGains['accounts']) }}</span>
                @endif
                @if (($nextPlanGains['users'] ?? 0) > 0)
                    <span class="sub-gain">+{{ $nextPlanGains['users'] }} {{ trans_choice('пользователь|пользователя|пользователей', $nextPlanGains['users']) }}</span>
                @endif
                @if (($nextPlanGains['exports'] ?? 0) > 0)
                    <span class="sub-gain">+{{ $nextPlanGains['exports'] }} выгрузок</span>
                @endif
            </div>
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        @foreach ($plans as $item)
            <div @class([
                'flex flex-col justify-between rounded-xl border p-5',
                'border-primary-500 ring-1 ring-primary-500' => $plan?->id === $item->id,
                'border-gray-200 dark:border-white/10' => $plan?->id !== $item->id,
                'bg-white dark:bg-gray-900' => true,
            ])>
                <div>
                    <div class="flex items-center justify-between">
                        <div class="text-lg font-semibold text-gray-950 dark:text-white">{{ $item->name }}</div>
                        @if ($plan?->id === $item->id)
                            <span class="rounded-full bg-primary-50 px-2 py-0.5 text-xs font-semibold text-primary-700 dark:bg-primary-500/10 dark:text-primary-300">Текущий</span>
                        @endif
                    </div>
                    <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $item->description }}</div>

                    <div class="mt-3 text-xl font-semibold text-gray-950 dark:text-white">
                        {{ $formatMoney($item->price_monthly) }} <span class="text-sm font-normal text-gray-500">/ мес</span>
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">или {{ $formatMoney($item->price_yearly) }} при оплате за год</div>

                    <ul class="mt-4 space-y-1.5 text-sm text-gray-600 dark:text-gray-300">
                        <li>{{ number_format($item->limit('skus'), 0, ',', ' ') }} SKU</li>
                        <li>{{ $item->limit('accounts') }} {{ trans_choice('магазин|магазина|магазинов', $item->limit('accounts')) }}</li>
                        <li>{{ $item->limit('users') }} {{ trans_choice('пользователь|пользователя|пользователей', $item->limit('users')) }}</li>
                        <li>{{ $item->limit('exports_per_month') }} выгрузок в месяц</li>
                    </ul>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        wire:click="changePlan({{ $item->id }}, 'monthly')"
                        wire:confirm="Сменить тариф на «{{ $item->name }}» с оплатой за месяц?"
                        class="rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50 dark:border-white/10 dark:text-gray-100 dark:hover:bg-white/5"
                    >Месяц</button>
                    <button
                        type="button"
                        wire:click="changePlan({{ $item->id }}, 'yearly')"
                        wire:confirm="Сменить тариф на «{{ $item->name }}» с оплатой за год?"
                        class="rounded-lg bg-gray-950 px-3 py-2 text-sm font-medium text-white hover:bg-gray-800 dark:bg-white dark:text-gray-950"
                    >Год · −20%</button>
                </div>
            </div>
        @endforeach
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400">
        Эквайринг пока не подключён: смена тарифа активируется сразу и создаёт счёт со статусом «ожидает оплаты».
        После подключения провайдера здесь появится оплата картой.
    </p>
</x-filament-panels::page>
