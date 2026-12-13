<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\MarketplaceAccounts\Tables;

use App\Filament\Seller\Pages\WebhookEventsPage;
use App\Filament\Seller\Resources\Reconciliations\MarketplaceReconciliationResource;
use App\Filament\Seller\Resources\SyncRuns\SyncRunResource;
use App\Jobs\ProcessMarketplaceWebhookEventJob;
use App\Models\MarketplaceAccount;
use App\Support\Ui\MarketplaceDot;
use App\Services\Marketplace\MarketplaceClientFactory;
use App\Services\Marketplace\ReconcileMarketplaceAccount;
use App\Services\Marketplace\SyncMarketplaceAccount;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

final class MarketplaceAccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('marketplace'))
            ->columns([
                TextColumn::make('name')
                    ->label('Магазин')
                    ->searchable()
                    ->description(fn (MarketplaceAccount $record) => MarketplaceDot::html(
                        $record->marketplace?->code,
                        ($record->marketplace?->name ?? '—').' · '.$record->external_client_id,
                    )),
                TextColumn::make('marketplace.name')
                    ->label('Маркетплейс')
                    ->badge()
                    ->color(fn (MarketplaceAccount $record): string => $record->marketplace?->code === 'ozon' ? 'info' : 'danger')
                    ->visibleFrom('sm'),
                TextColumn::make('environment')
                    ->label('Среда')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'fake' ? 'Тестовая' : 'Боевая')
                    ->color(fn (string $state): string => $state === 'fake' ? 'warning' : 'success')
                    ->visibleFrom('lg'),
                TextColumn::make('sync_status')
                    ->label('Синхронизация')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'running' => 'Выполняется',
                        'success' => 'Успешно',
                        'failed' => 'Ошибка',
                        default => 'Ожидает',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'success' => 'success',
                        'failed' => 'danger',
                        'running' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'connected' => 'Подключён',
                        'pending' => 'Ожидает',
                        'error' => 'Ошибка',
                        default => $state,
                    })
                    ->color(fn (string $state): string => $state === 'connected' ? 'success' : 'warning')
                    ->visibleFrom('xl'),
                TextColumn::make('last_sync_at')
                    ->label('Последний sync')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—')
                    ->visibleFrom('xl'),
                TextColumn::make('last_success_at')
                    ->label('Успешный sync')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_error')
                    ->label('Ошибка')
                    ->limit(60)
                    ->color('danger')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id')
            ->paginated(false)
            ->actions([
                ActionGroup::make([

                    Action::make('testConnection')
                        ->label('Проверить')
                        ->visible(fn (MarketplaceAccount $record): bool => in_array($record->marketplace?->code, ['ozon', 'wildberries'], true) && $record->environment === 'fake')
                        ->icon('heroicon-o-signal')
                        ->action(function (MarketplaceAccount $record, MarketplaceClientFactory $clients): void {
                            try {
                                $result = $clients->for($record)->testConnection($record);

                                $record->forceFill([
                                    'last_checked_at' => now(),
                                    'last_error' => $result->ok ? null : $result->message,
                                ])->save();

                                Notification::make()
                                    ->title($result->ok ? 'Подключение работает' : 'Ошибка подключения')
                                    ->body($result->message)
                                    ->{$result->ok ? 'success' : 'danger'}()
                                    ->send();
                            } catch (Throwable $exception) {
                                $record->forceFill(['last_checked_at' => now(), 'last_error' => $exception->getMessage()])->save();

                                Notification::make()
                                    ->title('Ошибка подключения')
                                    ->body($exception->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),

                    Action::make('sync')
                        ->label('Синхронизировать')
                        ->visible(fn (MarketplaceAccount $record): bool => in_array($record->marketplace?->code, ['ozon', 'wildberries'], true) && $record->environment === 'fake')
                        ->icon('heroicon-o-arrow-path')
                        ->action(function (MarketplaceAccount $record, SyncMarketplaceAccount $sync): void {
                            try {
                                $run = $sync->run($record);

                                Notification::make()
                                    ->title('Синхронизация завершена')
                                    ->body(sprintf(
                                        'Товары: %d · Заказы: %d · Финансы: %d',
                                        $run->stats['products'] ?? 0,
                                        $run->stats['orders'] ?? 0,
                                        $run->stats['finance'] ?? 0,
                                    ))
                                    ->success()
                                    ->send();
                            } catch (Throwable $exception) {
                                Notification::make()
                                    ->title('Синхронизация не выполнена')
                                    ->body($exception->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),

                    Action::make('reconcile')
                        ->label('Сверить')
                        ->icon('heroicon-o-scale')
                        ->visible(fn (MarketplaceAccount $record): bool => in_array($record->marketplace?->code, ['ozon', 'wildberries'], true))
                        ->action(function (MarketplaceAccount $record, ReconcileMarketplaceAccount $reconcile): void {
                            try {
                                $to = CarbonImmutable::now();
                                $result = $reconcile->run($record, $to->subDays(90), $to);

                                Notification::make()
                                    ->title($result->status === 'success' ? 'Сверка прошла' : 'Есть расхождения')
                                    ->body(sprintf(
                                        'Товары %d/%d · Заказы %d/%d · Финансы %d/%d',
                                        $result->stats['products']['actual'] ?? 0,
                                        $result->stats['products']['expected'] ?? 0,
                                        $result->stats['orders']['actual'] ?? 0,
                                        $result->stats['orders']['expected'] ?? 0,
                                        $result->stats['finance']['actual'] ?? 0,
                                        $result->stats['finance']['expected'] ?? 0,
                                    ))
                                    ->{$result->status === 'success' ? 'success' : 'warning'}()
                                    ->send();
                            } catch (Throwable $exception) {
                                Notification::make()
                                    ->title('Сверка не выполнена')
                                    ->body($exception->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),

                    Action::make('reconciliations')
                        ->label('Сверки')
                        ->icon('heroicon-o-clipboard-document-list')
                        ->url(fn (MarketplaceAccount $record): string => MarketplaceReconciliationResource::getUrl('index', [
                            'account' => $record->id,
                        ])),

                    Action::make('history')
                        ->label('История')
                        ->icon('heroicon-o-clock')
                        ->url(fn (MarketplaceAccount $record): string => SyncRunResource::getUrl('index', [
                            'account' => $record->id,
                        ])),

                    Action::make('retryWebhookEvents')
                        ->label('Повторить ошибки')
                        ->icon('heroicon-o-arrow-path-rounded-square')
                        ->color('warning')
                        ->visible(fn (MarketplaceAccount $record): bool => $record->webhookEvents()
                            ->where('status', 'failed')
                            ->exists())
                        ->requiresConfirmation()
                        ->modalHeading('Повторить обработку webhook-событий')
                        ->modalDescription('События со статусом «failed» вернутся в очередь.')
                        ->action(function (MarketplaceAccount $record): void {
                            $events = $record->webhookEvents()->where('status', 'failed')->get();

                            foreach ($events as $event) {
                                $event->update(['status' => 'received', 'error_message' => null]);
                                ProcessMarketplaceWebhookEventJob::dispatch($event->id);
                            }

                            Notification::make()
                                ->title('События поставлены в очередь')
                                ->body('Всего: '.$events->count())
                                ->success()
                                ->send();
                        }),
                    Action::make('webhookEvents')
                        ->label('Webhooks')
                        ->icon('heroicon-o-bolt')
                        ->url(fn (MarketplaceAccount $record): string => WebhookEventsPage::getUrl([
                            'account' => $record->id,
                        ])),
                ])
                    ->icon('heroicon-m-ellipsis-horizontal')
                    ->color('gray')
                    ->iconButton()
                    ->dropdownPlacement('bottom-end')
                    ->tooltip('Действия с кабинетом'),
            ])
            ->toolbarActions([]);
    }
}
