<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\MarketplaceAccounts\Pages;

use App\Filament\Seller\Resources\MarketplaceAccounts\MarketplaceAccountResource;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Seller;
use App\Services\Billing\PlanLimits;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Str;

final class ListMarketplaceAccounts extends ListRecords
{
    protected static string $resource = MarketplaceAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('connectOzonFake')
                ->label('Подключить Ozon (fake)')
                ->icon('heroicon-o-plus')
                ->modalHeading('Подключить тестовый Ozon')
                ->modalDescription('Fake-кабинет: данные приходят из детерминированного клиента, реальные запросы не выполняются.')
                ->schema([
                    TextInput::make('name')
                        ->label('Название магазина')
                        ->default('Ozon · Fake')
                        ->required()
                        ->maxLength(120),
                    TextInput::make('external_client_id')
                        ->label('Client-Id')
                        ->default(fn (): string => 'fake-ozon-'.Str::lower(Str::random(8)))
                        ->required()
                        ->maxLength(120),
                    TextInput::make('api_key')
                        ->label('Api-Key')
                        ->default('fake-api-key')
                        ->password()
                        ->required()
                        ->maxLength(120),
                ])
                ->action(function (array $data): void {
                    $tenant = Filament::getTenant();
                    $seller = $tenant instanceof Seller ? $tenant : null;

                    if (! $seller) {
                        Notification::make()->title('Кабинет не найден')->danger()->send();

                        return;
                    }

                    $limits = app(PlanLimits::class);

                    if (! $limits->canAdd($seller, 'accounts')) {
                        Notification::make()
                            ->title('Достигнут лимит магазинов')
                            ->body(sprintf(
                                'На тарифе «%s» доступно %d. Смените тариф в разделе «Подписка».',
                                $limits->plan($seller)?->name ?? 'текущем',
                                $limits->limits($seller)['accounts'],
                            ))
                            ->danger()
                            ->send();

                        return;
                    }

                    $ozon = Marketplace::query()->where('code', 'ozon')->firstOrFail();

                    $account = MarketplaceAccount::query()->create([
                        'seller_id' => $seller->id,
                        'marketplace_id' => $ozon->id,
                        'name' => (string) $data['name'],
                        'external_client_id' => (string) $data['external_client_id'],
                        'credentials' => [
                            'client_id' => (string) $data['external_client_id'],
                            'api_key' => (string) $data['api_key'],
                        ],
                        'credential_last4' => substr((string) $data['api_key'], -4),
                        'environment' => 'fake',
                        'capabilities' => ['products' => true, 'orders' => true, 'finance' => true],
                        'status' => 'connected',
                        'sync_status' => 'idle',
                    ]);

                    Notification::make()
                        ->title('Fake-кабинет подключён')
                        ->body($account->name)
                        ->success()
                        ->send();
                }),
            Action::make('connectWbFake')
                ->label('Подключить WB (fake)')
                ->icon('heroicon-o-plus')
                ->color('gray')
                ->modalHeading('Подключить тестовый Wildberries')
                ->modalDescription('Fake-кабинет WB: те же DTO и синхронизация, реальные запросы не выполняются.')
                ->schema([
                    TextInput::make('name')
                        ->label('Название магазина')
                        ->default('WB · Fake')
                        ->required()
                        ->maxLength(120),
                    TextInput::make('external_client_id')
                        ->label('Client-Id')
                        ->default(fn (): string => 'fake-wb-'.Str::lower(Str::random(8)))
                        ->required()
                        ->maxLength(120),
                    TextInput::make('api_key')
                        ->label('Api-Key')
                        ->default('fake-api-key')
                        ->password()
                        ->required()
                        ->maxLength(120),
                ])
                ->action(function (array $data): void {
                    $tenant = Filament::getTenant();
                    $seller = $tenant instanceof Seller ? $tenant : null;

                    if (! $seller) {
                        Notification::make()->title('Кабинет не найден')->danger()->send();

                        return;
                    }

                    $limits = app(PlanLimits::class);

                    if (! $limits->canAdd($seller, 'accounts')) {
                        Notification::make()
                            ->title('Достигнут лимит магазинов')
                            ->body(sprintf(
                                'На тарифе «%s» доступно %d. Смените тариф в разделе «Подписка».',
                                $limits->plan($seller)?->name ?? 'текущем',
                                $limits->limits($seller)['accounts'],
                            ))
                            ->danger()
                            ->send();

                        return;
                    }

                    $wildberries = Marketplace::query()->where('code', 'wildberries')->firstOrFail();

                    $account = MarketplaceAccount::query()->create([
                        'seller_id' => $seller->id,
                        'marketplace_id' => $wildberries->id,
                        'name' => (string) $data['name'],
                        'external_client_id' => (string) $data['external_client_id'],
                        'credentials' => [
                            'client_id' => (string) $data['external_client_id'],
                            'api_key' => (string) $data['api_key'],
                        ],
                        'credential_last4' => substr((string) $data['api_key'], -4),
                        'environment' => 'fake',
                        'capabilities' => ['products' => true, 'orders' => true, 'finance' => true],
                        'status' => 'connected',
                        'sync_status' => 'idle',
                    ]);

                    Notification::make()
                        ->title('Fake-кабинет WB подключён')
                        ->body($account->name)
                        ->success()
                        ->send();
                }),
        ];
    }
}
