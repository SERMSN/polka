@php
    $tenant = filament()->getTenant();
    $isAccountsPage = $tenant && str_contains(request()->route()?->getName() ?? '', 'marketplace-accounts');
    $accounts = $isAccountsPage ? $tenant->accounts()->with('marketplace')->orderBy('id')->get() : collect();
@endphp

@if ($accounts->isNotEmpty())
    <div class="accounts-cards">
        @foreach ($accounts as $account)
            @php($code = $account->marketplace?->code)
            <div @class([
                'account-card',
                'account-card--ozon' => $code === 'ozon',
                'account-card--wb' => $code === 'wildberries',
            ])>
                <div class="account-card-top">
                    <span class="mk-line"><i class="mk-dot mk-dot--{{ $code === 'ozon' ? 'ozon' : ($code === 'wildberries' ? 'wb' : 'gray') }}"></i>{{ $account->marketplace?->name }}</span>
                    <span @class([
                        'account-chip',
                        'account-chip--ok' => $account->status === 'connected',
                        'account-chip--wait' => $account->status !== 'connected',
                    ])>{{ $account->status === 'connected' ? 'Подключён' : 'Ожидает' }}</span>
                </div>
                <div class="account-card-name">{{ $account->name }}</div>
                <div class="account-card-id">{{ $account->external_client_id }}</div>
                <div class="account-card-foot">
                    <span>Синхронизация: {{ $account->last_success_at?->format('d.m H:i') ?? '—' }}</span>
                    <span>{{ $account->environment === 'fake' ? 'Тест' : 'Боевой' }}</span>
                </div>
            </div>
        @endforeach
    </div>
@endif
