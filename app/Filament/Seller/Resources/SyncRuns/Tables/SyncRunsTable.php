<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\SyncRuns\Tables;

use App\Enums\SyncStatus;
use App\Enums\SyncType;
use App\Jobs\SyncMarketplaceAccountJob;
use App\Models\MarketplaceAccount;
use App\Models\SyncRun;
use App\Support\Ui\Timeline;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class SyncRunsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['account.marketplace']))
            ->columns([
                TextColumn::make('account.name')
                    ->label('Кабинет')
                    ->searchable()
                    ->description(fn (SyncRun $run): ?string => $run->account?->external_client_id),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (SyncStatus $state): string => $state->label())
                    ->color(fn (SyncStatus $state): string => $state->color()),
                TextColumn::make('type')
                    ->label('Тип')
                    ->badge()
                    ->formatStateUsing(fn (SyncType $state): string => $state->label())
                    ->color(fn (SyncType $state): string => $state->color())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('started_at')
                    ->label('Запуск')
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable(),
                TextColumn::make('duration')
                    ->label('Ход')
                    ->html()
                    ->getStateUsing(fn (SyncRun $run) => Timeline::html(
                        $run->started_at,
                        $run->finished_at,
                        match ($run->status) {
                            SyncStatus::Failed => 'failed',
                            SyncStatus::Running => 'running',
                            default => 'success',
                        },
                        $run->finished_at !== null && $run->started_at !== null
                            ? $run->started_at->diffInSeconds($run->finished_at).' с'
                            : null,
                    )),
                TextColumn::make('stats_summary')
                    ->label('Сводка')
                    ->tooltip('Товары / Заказы / Финансы')
                    ->alignCenter()
                    ->getStateUsing(fn (SyncRun $run): string => sprintf(
                        '%d / %d / %d',
                        (int) ($run->stats['products'] ?? 0),
                        (int) ($run->stats['orders'] ?? 0),
                        (int) ($run->stats['finance'] ?? 0),
                    )),
                TextColumn::make('error_message')
                    ->label('Ошибка')
                    ->limit(60)
                    ->color('danger')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('started_at', 'desc')
            ->paginated([25, 50, 100])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(collect(SyncStatus::cases())
                        ->mapWithKeys(fn (SyncStatus $status): array => [$status->value => $status->label()])
                        ->all()),
                SelectFilter::make('type')
                    ->label('Тип')
                    ->options(collect(SyncType::cases())
                        ->mapWithKeys(fn (SyncType $type): array => [$type->value => $type->label()])
                        ->all()),
                SelectFilter::make('marketplace_account_id')
                    ->label('Кабинет')
                    ->options(fn (): array => MarketplaceAccount::query()->pluck('name', 'id')->all()),
            ])
            ->actions([
                ActionGroup::make([
                    Action::make('details')
                        ->label('Детали')
                        ->icon('heroicon-o-eye')
                        ->modalHeading('Детали синхронизации')
                        ->modalSubmitAction(false)
                        ->modalContent(fn (SyncRun $run) => view('filament.marketplace.sync-run-details', ['run' => $run])),
                    Action::make('retry')
                        ->label('Повторить')
                        ->icon('heroicon-o-arrow-path')
                        ->color('warning')
                        ->visible(fn (SyncRun $run): bool => $run->status === SyncStatus::Failed)
                        ->requiresConfirmation()
                        ->modalHeading('Повторить синхронизацию')
                        ->modalDescription('Для кабинета будет запущена новая синхронизация в очереди.')
                        ->action(function (SyncRun $run): void {
                            SyncMarketplaceAccountJob::dispatch($run->marketplace_account_id);

                            Notification::make()
                                ->title('Синхронизация поставлена в очередь')
                                ->body((string) $run->account?->name)
                                ->success()
                                ->send();
                        }),
                ])
                    ->icon('heroicon-m-ellipsis-horizontal')
                    ->color('gray')
                    ->iconButton()
                    ->dropdownPlacement('bottom-end')
                    ->tooltip('Действия'),
            ]);
    }
}
