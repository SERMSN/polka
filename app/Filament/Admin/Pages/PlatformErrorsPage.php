<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Models\PlatformError;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final class PlatformErrorsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Ошибки';

    protected static ?string $navigationLabel = 'Ошибки';

    protected static ?string $slug = 'errors';

    protected static \UnitEnum|string|null $navigationGroup = 'Система';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bug-ant';

    protected string $view = 'filament.admin.platform-errors';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'support']) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = PlatformError::query()->whereNull('resolved_at')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(PlatformError::query()->with(['user', 'seller']))
            ->columns([
                TextColumn::make('class')
                    ->label('Класс')
                    ->formatStateUsing(fn (string $state): string => Str::afterLast($state, '\\'))
                    ->searchable()
                    ->description(fn (PlatformError $error): string => Str::limit($error->message, 80)),
                TextColumn::make('count')
                    ->label('Повторов')
                    ->alignCenter()
                    ->badge()
                    ->color(fn (int $state): string => $state > 10 ? 'danger' : 'gray'),
                TextColumn::make('last_seen_at')
                    ->label('Последний раз')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('url')
                    ->label('URL')
                    ->limit(45)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.email')
                    ->label('Пользователь')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('resolved_at')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === null ? 'Открыта' : 'Решена')
                    ->color(fn (?string $state): string => $state === null ? 'danger' : 'success'),
            ])
            ->defaultSort('last_seen_at', 'desc')
            ->paginated([25, 50, 100])
            ->filters([
                TernaryFilter::make('resolved_at')
                    ->label('Статус')
                    ->placeholder('Все')
                    ->trueLabel('Решённые')
                    ->falseLabel('Открытые')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('resolved_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('resolved_at'),
                    ),
                SelectFilter::make('class')
                    ->label('Класс')
                    ->options(fn (): array => PlatformError::query()
                        ->distinct()
                        ->orderBy('class')
                        ->pluck('class', 'class')
                        ->all()),
            ])
            ->actions([
                Action::make('details')
                    ->label('Подробнее')
                    ->icon('heroicon-o-magnifying-glass')
                    ->modalHeading('Ошибка')
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalContent(fn (PlatformError $error) => view('filament.admin.platform-error-details', ['error' => $error])),
                Action::make('resolve')
                    ->label('Решена')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (PlatformError $error): bool => $error->resolved_at === null)
                    ->requiresConfirmation()
                    ->action(fn (PlatformError $error) => $error->update(['resolved_at' => now()])),
            ]);
    }

    /**
     * @return array<string, int>
     */
    protected function getViewData(): array
    {
        return [
            'openErrors' => PlatformError::query()->whereNull('resolved_at')->count(),
            'errorsToday' => PlatformError::query()->where('last_seen_at', '>=', now()->subDay())->count(),
            'totalErrors' => PlatformError::query()->count(),
        ];
    }
}
