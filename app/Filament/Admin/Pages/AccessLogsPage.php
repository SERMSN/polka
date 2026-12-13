<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Models\AccessLog;
use Filament\Actions\Action;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class AccessLogsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Журнал доступа';

    protected static ?string $navigationLabel = 'Журнал доступа';

    protected static ?string $slug = 'access-logs';

    protected static \UnitEnum|string|null $navigationGroup = 'Система';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-finger-print';

    protected string $view = 'filament.admin.access-logs';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Экспорт CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(function (): string {
                    $query = array_filter([
                        'user_id' => data_get($this->tableFilters, 'user_id.value'),
                        'method' => data_get($this->tableFilters, 'method.value'),
                        'status' => data_get($this->tableFilters, 'status.value'),
                    ], static fn ($value): bool => filled($value));

                    return route('admin.access-logs.export', $query);
                }),
        ];
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'support']) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(AccessLog::query()->with(['user', 'seller']))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Время')
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable(),
                TextColumn::make('user.email')
                    ->label('Пользователь')
                    ->placeholder('гость'),
                TextColumn::make('method')
                    ->label('Метод')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('path')
                    ->label('Путь')
                    ->limit(45)
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Код')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state >= 500 => 'danger',
                        $state >= 400 => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('ip')
                    ->label('IP')
                    ->toggleable(),
                TextColumn::make('seller.name')
                    ->label('Кабинет')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('duration_ms')
                    ->label('мс')
                    ->alignEnd()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([50, 100, 200])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Пользователь')
                    ->searchable()
                    ->options(fn (): array => User::query()->orderBy('email')->limit(100)->pluck('email', 'id')->all()),
                SelectFilter::make('method')
                    ->label('Метод')
                    ->options(['GET' => 'GET', 'POST' => 'POST']),
                SelectFilter::make('status')
                    ->label('Код ответа')
                    ->options([
                        '200' => '200 OK',
                        '302' => '302 Redirect',
                        '403' => '403 Forbidden',
                        '404' => '404 Not Found',
                        '500' => '500 Error',
                    ]),
            ]);
    }
}
