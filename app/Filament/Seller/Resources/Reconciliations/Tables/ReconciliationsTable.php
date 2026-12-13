<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\Reconciliations\Tables;

use App\Models\MarketplaceAccount;
use App\Models\MarketplaceReconciliation;
use App\Support\Ui\Timeline;
use App\Services\Marketplace\ReconcileMarketplaceAccount;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

final class ReconciliationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['account.marketplace']))
            ->columns([
                TextColumn::make('account.name')
                    ->label('Кабинет')
                    ->searchable()
                    ->description(fn (MarketplaceReconciliation $record): ?string => $record->account?->external_client_id),
                TextColumn::make('period')
                    ->label('Период')
                    ->getStateUsing(fn (MarketplaceReconciliation $record): string => sprintf(
                        '%s — %s',
                        $record->period_from?->format('d.m.Y') ?? '—',
                        $record->period_to?->format('d.m.Y') ?? '—',
                    )),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'success' => 'Сходится',
                        'partial' => 'Расхождения',
                        'failed' => 'Ошибка',
                        'running' => 'Выполняется',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'success' => 'success',
                        'partial' => 'warning',
                        'failed' => 'danger',
                        'running' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('summary')
                    ->label('Сверено')
                    ->tooltip('Товары / Заказы / Финансы: факт / ожидалось')
                    ->alignCenter()
                    ->getStateUsing(fn (MarketplaceReconciliation $record): string => sprintf(
                        '%d/%d · %d/%d · %d/%d',
                        (int) ($record->stats['products']['actual'] ?? 0),
                        (int) ($record->stats['products']['expected'] ?? 0),
                        (int) ($record->stats['orders']['actual'] ?? 0),
                        (int) ($record->stats['orders']['expected'] ?? 0),
                        (int) ($record->stats['finance']['actual'] ?? 0),
                        (int) ($record->stats['finance']['expected'] ?? 0),
                    )),
                TextColumn::make('discrepancies_count')
                    ->label('Расхождения')
                    ->alignEnd()
                    ->badge()
                    ->color(fn (int $state): string => $state === 0 ? 'success' : 'warning')
                    ->getStateUsing(fn (MarketplaceReconciliation $record): int => self::discrepanciesCount($record)),
                TextColumn::make('finished_at')
                    ->label('Ход')
                    ->html()
                    ->getStateUsing(fn (MarketplaceReconciliation $record) => Timeline::html(
                        $record->started_at,
                        $record->finished_at,
                        match ($record->status) {
                            'failed' => 'failed',
                            'partial' => 'partial',
                            'running' => 'running',
                            default => 'success',
                        },
                        $record->finished_at !== null && $record->started_at !== null
                            ? $record->started_at->diffInSeconds($record->finished_at).' с'
                            : null,
                    )),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'success' => 'Сходится',
                        'partial' => 'Расхождения',
                        'failed' => 'Ошибка',
                        'running' => 'Выполняется',
                    ]),
                SelectFilter::make('marketplace_account_id')
                    ->label('Кабинет')
                    ->options(fn (): array => MarketplaceAccount::query()->pluck('name', 'id')->all()),
            ])
            ->actions([
                ActionGroup::make([
                    Action::make('details')
                        ->label('Расхождения')
                        ->icon('heroicon-o-list-bullet')
                        ->modalHeading('Детали сверки')
                        ->modalSubmitAction(false)
                        ->modalContent(fn (MarketplaceReconciliation $record) => view('filament.marketplace.reconciliation-details', ['reconciliation' => $record])),
                    Action::make('rerun')
                        ->label('Сверить заново')
                        ->icon('heroicon-o-arrow-path')
                        ->color('warning')
                        ->visible(fn (MarketplaceReconciliation $record): bool => $record->account !== null)
                        ->requiresConfirmation()
                        ->modalHeading('Повторить сверку')
                        ->modalDescription('Будет создана новая сверка за тот же период.')
                        ->action(function (MarketplaceReconciliation $record, ReconcileMarketplaceAccount $reconcile): void {
                            try {
                                $result = $reconcile->run(
                                    $record->account,
                                    CarbonImmutable::parse($record->period_from),
                                    CarbonImmutable::parse($record->period_to),
                                );

                                Notification::make()
                                    ->title($result->status === 'success' ? 'Сверка прошла' : 'Есть расхождения')
                                    ->body(sprintf('Кабинет: %s', $record->account?->name))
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
                ])
                    ->icon('heroicon-m-ellipsis-horizontal')
                    ->color('gray')
                    ->iconButton()
                    ->dropdownPlacement('bottom-end')
                    ->tooltip('Действия'),
            ]);
    }

    private static function discrepanciesCount(MarketplaceReconciliation $record): int
    {
        $discrepancies = $record->discrepancies ?? [];

        $count = 0;

        foreach (['products', 'orders', 'finance'] as $domain) {
            $count += count($discrepancies[$domain]['missing'] ?? []);
            $count += count($discrepancies[$domain]['extra'] ?? []);
        }

        return $count;
    }
}
