<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Jobs\ProcessMarketplaceWebhookEventJob;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceWebhookEvent;
use App\Models\Seller;
use App\Support\Ui\EventDescription;
use App\Support\Ui\MarketplaceDot;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

final class WebhookEventsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'События обмена';

    protected static ?string $navigationLabel = 'События';

    protected static ?string $slug = 'events';

    protected static \UnitEnum|string|null $navigationGroup = 'Инструменты';

    protected static ?int $navigationSort = 33;

    protected string $view = 'filament.seller.webhook-events-page';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::webhook();
    }

    public static function getNavigationBadge(): ?string
    {
        $seller = Filament::getTenant();

        if (! $seller instanceof Seller) {
            return null;
        }

        $count = MarketplaceWebhookEvent::query()
            ->where('seller_id', $seller->id)
            ->whereIn('status', ['failed', 'skipped'])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public function table(Table $table): Table
    {
        $sellerId = $this->sellerId();

        return $table
            ->query(
                MarketplaceWebhookEvent::query()
                    ->with('account.marketplace')
                    ->where('seller_id', $sellerId)
                    ->when($this->accountFilter() > 0, fn (Builder $query): Builder => $query->where('marketplace_account_id', $this->accountFilter()))
                    ->when(
                        $this->viewMode() === 'problems',
                        fn (Builder $query): Builder => $query->whereIn('status', ['failed', 'skipped']),
                    )
                    ->when(
                        $this->viewMode() === 'processed',
                        fn (Builder $query): Builder => $query->where('status', 'processed'),
                    )
            )
            ->columns([
                TextColumn::make('event_type')
                    ->label('Событие')
                    ->searchable()
                    ->getStateUsing(fn (MarketplaceWebhookEvent $event): string => EventDescription::title($event))
                    ->description(fn (MarketplaceWebhookEvent $event): string => EventDescription::description($event)),
                TextColumn::make('account.name')
                    ->label('Кабинет')
                    ->placeholder('—')
                    ->description(fn (MarketplaceWebhookEvent $event) => MarketplaceDot::html(
                        $event->account?->marketplace?->code,
                        (string) $event->account?->marketplace?->name,
                    ))
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'processed' => 'Обработано',
                        'failed' => 'Ошибка',
                        'skipped' => 'Пропущено',
                        'processing' => 'В работе',
                        default => 'Получено',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'processed' => 'success',
                        'failed' => 'danger',
                        'processing' => 'info',
                        'skipped' => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('received_at')
                    ->label('Получено')
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable(),
                TextColumn::make('processed_at')
                    ->label('Обработано')
                    ->dateTime('d.m.Y H:i:s')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('error_message')
                    ->label('Ошибка')
                    ->limit(60)
                    ->color('danger')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('received_at', 'desc')
            ->paginated([25, 50, 100])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'received' => 'Получено',
                        'processing' => 'В работе',
                        'processed' => 'Обработано',
                        'skipped' => 'Пропущено',
                        'failed' => 'Ошибка',
                    ]),
                SelectFilter::make('event_type')
                    ->label('Тип события')
                    ->options(fn (): array => MarketplaceWebhookEvent::query()
                        ->where('seller_id', $this->sellerId())
                        ->whereNotNull('event_type')
                        ->distinct()
                        ->orderBy('event_type')
                        ->pluck('event_type', 'event_type')
                        ->all()),
                SelectFilter::make('marketplace_account_id')
                    ->label('Кабинет')
                    ->options(fn (): array => MarketplaceAccount::query()
                        ->where('seller_id', $this->sellerId())
                        ->pluck('name', 'id')
                        ->all()),
            ])
            ->actions([
                ActionGroup::make([
                    Action::make('payload')
                        ->label('Технические детали')
                        ->icon('heroicon-o-code-bracket')
                        ->modalHeading('Тело события')
                        ->slideOver()
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Закрыть')
                        ->modalContent(fn (MarketplaceWebhookEvent $event) => view('filament.marketplace.webhook-payload', ['event' => $event])),
                    Action::make('retry')
                        ->label('Повторить')
                        ->icon('heroicon-o-arrow-path')
                        ->color('warning')
                        ->visible(fn (MarketplaceWebhookEvent $event): bool => $event->status === 'failed')
                        ->requiresConfirmation()
                        ->modalHeading('Повторить обработку')
                        ->modalDescription('Событие вернётся в очередь и будет обработано заново.')
                        ->action(function (MarketplaceWebhookEvent $event): void {
                            $event->update(['status' => 'received', 'error_message' => null]);
                            ProcessMarketplaceWebhookEventJob::dispatch($event->id);

                            Notification::make()
                                ->title('Событие поставлено в очередь')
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

    public function viewMode(): string
    {
        $value = (string) request()->query('view', '');

        if (in_array($value, ['problems', 'all', 'processed'], true)) {
            return $value;
        }

        return $this->failedCount() > 0 ? 'problems' : 'all';
    }

    private function failedCount(): int
    {
        return MarketplaceWebhookEvent::query()
            ->where('seller_id', $this->sellerId())
            ->whereIn('status', ['failed', 'skipped'])
            ->count();
    }

    private function sellerId(): int
    {
        $seller = Filament::getTenant();

        return $seller instanceof Seller ? $seller->id : 0;
    }

    private function accountFilter(): int
    {
        return (int) request()->integer('account');
    }

    /**
     * @return array<string, int>
     */
    protected function getViewData(): array
    {
        $sellerId = $this->sellerId();
        $query = MarketplaceWebhookEvent::query()->where('seller_id', $sellerId);

        return [
            'viewMode' => $this->viewMode(),
            'totalEvents' => (clone $query)->count(),
            'failedEvents' => (clone $query)->where('status', 'failed')->count(),
            'problemEvents' => (clone $query)->whereIn('status', ['failed', 'skipped'])->count(),
            'processedEvents' => (clone $query)->where('status', 'processed')->count(),
            'skippedEvents' => (clone $query)->where('status', 'skipped')->count(),
        ];
    }
}
