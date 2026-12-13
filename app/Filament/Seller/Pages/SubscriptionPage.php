<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Enums\BillingCycle;
use App\Enums\SellerRole;
use App\Models\Plan;
use App\Models\Seller;
use App\Services\Billing\ChangePlan;
use App\Services\Billing\PlanLimits;
use App\Support\Money\Money;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

final class SubscriptionPage extends Page
{
    protected static ?string $title = 'Подписка';

    protected static ?string $navigationLabel = 'Подписка';

    protected static ?string $slug = 'subscription';

    protected static \UnitEnum|string|null $navigationGroup = null;

    protected static ?int $navigationSort = 65;

    protected string $view = 'filament.seller.subscription';

    public function changePlan(int $planId, string $cycle = 'monthly'): void
    {
        $seller = Filament::getTenant();

        if (! $seller instanceof Seller) {
            abort(403);
        }

        $user = auth()->user();
        $canManage = $user !== null && $seller->users()
            ->whereKey($user->id)
            ->wherePivotIn('role', [SellerRole::Owner->value, SellerRole::Admin->value])
            ->exists();

        if (! $canManage) {
            Notification::make()
                ->title('Недостаточно прав')
                ->body('Менять тариф может только владелец или администратор кабинета.')
                ->danger()
                ->send();

            return;
        }

        $plan = Plan::query()->where('is_active', true)->findOrFail($planId);
        $billingCycle = BillingCycle::tryFrom($cycle) ?? BillingCycle::Monthly;

        $limits = app(PlanLimits::class);
        $usage = $limits->usage($seller);

        foreach (['skus', 'accounts', 'users'] as $key) {
            $limit = $plan->limit($key);

            if ($limit > 0 && ($usage[$key] ?? 0) > $limit) {
                Notification::make()
                    ->title('Тариф не подходит по лимитам')
                    ->body(sprintf(
                        'На тарифе «%s» лимит: %s %s. Сейчас используется %s.',
                        $plan->name,
                        number_format($limit, 0, ',', ' '),
                        PlanLimits::LABELS[$key],
                        number_format($usage[$key], 0, ',', ' '),
                    ))
                    ->danger()
                    ->send();

                return;
            }
        }

        app(ChangePlan::class)->change($seller, $plan, $billingCycle);

        Notification::make()
            ->title('Тариф изменён на «'.$plan->name.'»')
            ->body('Эквайринг ещё не подключён — тариф активирован в тестовом режиме.')
            ->success()
            ->send();

        $this->redirect(self::getUrl());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $seller = Filament::getTenant();

        if (! $seller instanceof Seller) {
            return [];
        }

        $limits = app(PlanLimits::class);
        $plan = $limits->plan($seller);

        return [
            'plan' => $plan,
            'subscription' => $seller->subscription,
            'limits' => $limits->limits($seller),
            'usage' => $limits->usage($seller),
            'percents' => collect(PlanLimits::KEYS)
                ->mapWithKeys(fn (string $key): array => [$key => $limits->percent($seller, $key)])
                ->all(),
            'trialDays' => $limits->onTrial($seller) ? $limits->trialDaysLeft($seller) : null,
            'plans' => Plan::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'nextPlan' => Plan::query()
                ->where('is_active', true)
                ->when($plan !== null, fn ($query) => $query->where('sort_order', '>', $plan->sort_order))
                ->orderBy('sort_order')
                ->first(),
            'nextPlanGains' => $plan !== null
                ? (function () use ($plan): array {
                    $next = Plan::query()
                        ->where('is_active', true)
                        ->where('sort_order', '>', $plan->sort_order)
                        ->orderBy('sort_order')
                        ->first();

                    if ($next === null) {
                        return [];
                    }

                    return [
                        'skus' => max(0, $next->limit('skus') - $plan->limit('skus')),
                        'accounts' => max(0, $next->limit('accounts') - $plan->limit('accounts')),
                        'users' => max(0, $next->limit('users') - $plan->limit('users')),
                        'exports' => max(0, $next->limit('exports_per_month') - $plan->limit('exports_per_month')),
                    ];
                })()
                : [],
            'formatMoney' => Money::format(...),
        ];
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return 'heroicon-o-credit-card';
    }
}
