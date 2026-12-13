<?php

declare(strict_types=1);

namespace App\Filament\Admin\Actions;

use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use STS\FilamentImpersonate\Facades\Impersonation;

final class ImpersonateUserAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'impersonate';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Войти как')
            ->icon('heroicon-o-arrow-right-on-rectangle')
            ->requiresConfirmation()
            ->modalHeading('Войти в кабинет селлера')
            ->modalDescription('Режим только для чтения. Все действия будут записаны в журнал имперсонации.')
            ->schema([
                Textarea::make('reason')
                    ->label('Причина')
                    ->required()
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->visible(fn (User $record): bool => auth()->user()?->canImpersonate() === true && $record->canBeImpersonated())
            ->action(function (User $record, array $data): ?RedirectResponse {
                /** @var User|null $admin */
                $admin = auth()->user();

                if (! $admin?->canImpersonate() || ! $record->canBeImpersonated()) {
                    abort(403);
                }

                $seller = $record->lastSeller ?? $record->sellers()->first();

                if (! $seller) {
                    Notification::make()->title('У пользователя нет активного кабинета')->danger()->send();

                    return null;
                }

                session()->put('impersonation_reason', (string) $data['reason']);
                // Возвращаем админа туда, откуда он вошёл, когда нажмёт «Выйти».
                session()->put('impersonate.back_to', UserResource::getUrl('index'));

                if (! Impersonation::enter($admin, $record, 'web')) {
                    Notification::make()->title('Не удалось войти в кабинет')->danger()->send();

                    return null;
                }

                return redirect('/seller/'.$seller->public_id);
            });
    }
}
