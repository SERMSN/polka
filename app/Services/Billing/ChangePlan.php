<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Enums\BillingCycle;
use App\Enums\SellerStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Seller;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ChangePlan
{
    public function change(Seller $seller, Plan $plan, BillingCycle $cycle): Subscription
    {
        return DB::transaction(function () use ($seller, $plan, $cycle): Subscription {
            $price = $cycle === BillingCycle::Yearly ? (int) $plan->price_yearly : (int) $plan->price_monthly;
            $periodStart = CarbonImmutable::today();
            $periodEnd = $cycle === BillingCycle::Yearly ? $periodStart->addYear() : $periodStart->addMonth();

            $seller->subscriptions()
                ->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::Trialing->value])
                ->update([
                    'status' => SubscriptionStatus::Cancelled->value,
                    'cancelled_at' => now(),
                ]);

            $subscription = Subscription::query()->create([
                'seller_id' => $seller->id,
                'plan_id' => $plan->id,
                'status' => SubscriptionStatus::Active,
                'billing_cycle' => $cycle,
                'price' => $price,
                'currency' => 'RUB',
                'starts_at' => now(),
                'ends_at' => $periodEnd->endOfDay(),
                'trial_ends_at' => null,
            ]);

            $seller->update([
                'plan_id' => $plan->id,
                'status' => SellerStatus::Active,
                'trial_ends_at' => null,
            ]);

            Payment::query()->create([
                'seller_id' => $seller->id,
                'subscription_id' => $subscription->id,
                'amount' => $price,
                'currency' => 'RUB',
                'status' => 'pending',
                'provider' => 'stub',
                'external_id' => (string) Str::uuid(),
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'meta' => ['note' => 'Эквайринг не подключён: тариф активирован в тестовом режиме.'],
            ]);

            return $subscription;
        });
    }
}
