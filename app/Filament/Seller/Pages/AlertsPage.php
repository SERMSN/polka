<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Enums\AlertSeverity;
use App\Enums\AlertType;
use App\Models\Alert;
use App\Models\Seller;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

final class AlertsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Алерты';

    protected static ?string $navigationLabel = 'Алерты';

    protected static ?string $slug = 'alerts';

    protected static ?int $navigationSort = 60;

    protected string $view = 'filament.seller.alerts';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::alert();
    }

    public static function getNavigationBadge(): ?string
    {
        $seller = Filament::getTenant();

        if (! $seller instanceof Seller) {
            return null;
        }

        $count = Alert::query()->where('seller_id', $seller->id)->whereNull('resolved_at')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Alert::query())
            ->columns([
                TextColumn::make('severity')
                    ->label('Важность')
                    ->formatStateUsing(fn (AlertSeverity $state): string => '● '.$state->label())
                    ->color(fn (AlertSeverity $state): string => $state->color())
                    ->weight('medium'),
                TextColumn::make('title')
                    ->label('Событие')
                    ->searchable()
                    ->description(fn (Alert $alert): ?string => $alert->description)
                    ->wrap(),
                TextColumn::make('type')
                    ->label('Тип')
                    ->badge()
                    ->formatStateUsing(fn (AlertType $state): string => $state->label())
                    ->color(fn (AlertType $state): string => $state->color())
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('resolved_at')
                    ->label('Статус')
                    ->badge()
                    ->getStateUsing(fn (Alert $alert): string => $alert->resolved_at === null ? 'Открыт' : 'Решён')
                    ->color(fn (Alert $alert): string => $alert->resolved_at === null ? 'warning' : 'success'),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50])
            ->filters([
                SelectFilter::make('severity')
                    ->label('Важность')
                    ->options(collect(AlertSeverity::cases())
                        ->mapWithKeys(fn (AlertSeverity $severity): array => [$severity->value => $severity->label()])
                        ->all()),
                SelectFilter::make('type')
                    ->label('Тип')
                    ->options(collect(AlertType::cases())
                        ->mapWithKeys(fn (AlertType $type): array => [$type->value => $type->label()])
                        ->all()),
                TernaryFilter::make('resolved_at')
                    ->label('Статус')
                    ->placeholder('Все')
                    ->trueLabel('Решённые')
                    ->falseLabel('Открытые'),
            ])
            ->actions([
                Action::make('open')
                    ->label('Открыть')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->visible(fn (Alert $alert): bool => filled($alert->action_url))
                    ->url(fn (Alert $alert): string => url('/seller/'.Filament::getTenant()?->public_id.$alert->action_url)),
                Action::make('resolve')
                    ->label('Решить')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Alert $alert): bool => $alert->resolved_at === null)
                    ->requiresConfirmation()
                    ->modalHeading('Закрыть алерт')
                    ->modalDescription('Алерт перестанет отображаться в списке открытых.')
                    ->action(function (Alert $alert): void {
                        $alert->update([
                            'resolved_at' => now(),
                            'is_read' => true,
                        ]);

                        Notification::make()
                            ->title('Алерт закрыт')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    /**
     * @return array<string, int>
     */
    protected function getViewData(): array
    {
        $seller = Filament::getTenant();
        $sellerId = $seller instanceof Seller ? $seller->id : 0;

        $open = Alert::query()->where('seller_id', $sellerId)->whereNull('resolved_at');

        return [
            'criticalCount' => (clone $open)->where('severity', AlertSeverity::Critical->value)->count(),
            'warningCount' => (clone $open)->where('severity', AlertSeverity::Warning->value)->count(),
            'openCount' => (clone $open)->count(),
            'resolvedCount' => Alert::query()
                ->where('seller_id', $sellerId)
                ->whereNotNull('resolved_at')
                ->where('resolved_at', '>=', now()->subDays(7))
                ->count(),
        ];
    }
}
