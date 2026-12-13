<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Enums\MemberStatus;
use App\Models\MarketplaceAccount;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Seller;

final class PlanLimits
{
    public const KEYS = ['skus', 'accounts', 'users'];

    public const LABELS = [
        'skus' => 'SKU',
        'accounts' => 'магазины',
        'users' => 'пользователи',
    ];

    public function plan(Seller $seller): ?Plan
    {
        $seller->loadMissing('subscription.plan', 'plan');

        return $seller->subscription?->plan ?? $seller->plan;
    }

    /**
     * 0 означает «без ограничений».
     *
     * @return array<string, int>
     */
    public function limits(Seller $seller): array
    {
        $plan = $this->plan($seller);

        if ($plan === null) {
            return ['skus' => 0, 'accounts' => 0, 'users' => 0];
        }

        return [
            'skus' => $plan->limit('skus', 0),
            'accounts' => $plan->limit('accounts', 0),
            'users' => $plan->limit('users', 0),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function usage(Seller $seller): array
    {
        return [
            'skus' => Product::query()->where('seller_id', $seller->id)->count(),
            'accounts' => MarketplaceAccount::query()->where('seller_id', $seller->id)->count(),
            'users' => $seller->users()
                ->wherePivot('status', MemberStatus::Active->value)
                ->count(),
        ];
    }

    public function canAdd(Seller $seller, string $key, int $increment = 1): bool
    {
        $limit = $this->limits($seller)[$key] ?? 0;

        if ($limit <= 0) {
            return true;
        }

        return ($this->usage($seller)[$key] ?? 0) + $increment <= $limit;
    }

    public function percent(Seller $seller, string $key): int
    {
        $limit = $this->limits($seller)[$key] ?? 0;

        if ($limit <= 0) {
            return 0;
        }

        return (int) min(100, round(($this->usage($seller)[$key] ?? 0) / $limit * 100));
    }

    public function trialDaysLeft(Seller $seller): ?int
    {
        if ($seller->trial_ends_at === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($seller->trial_ends_at->startOfDay(), false);
    }

    public function onTrial(Seller $seller): bool
    {
        return $seller->trial_ends_at !== null && $seller->trial_ends_at->isFuture();
    }
}
