<?php

declare(strict_types=1);

namespace App\Actions\Sellers;

use App\Enums\BillingCycle;
use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Enums\SellerStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Seller;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Identity\Inn;
use App\Support\Identity\InnHasher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class RegisterSellerAction
{
    public function __construct(
        private InnHasher $innHasher,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Seller
    {
        return DB::transaction(function () use ($data): Seller {
            $inn = Inn::fromString((string) $data['inn']);
            $innHash = $this->innHasher->hash($inn->value);

            if (Seller::query()->where('inn_hash', $innHash)->exists()) {
                throw ValidationException::withMessages([
                    'inn' => 'Кабинет с таким ИНН уже существует. Запросите доступ у владельца.',
                ]);
            }

            $plan = Plan::query()->where('code', 'start')->firstOrFail();

            $seller = Seller::query()->create([
                'public_id' => (string) Str::uuid7(),
                'name' => $data['name'],
                'legal_form' => $data['legal_form'],
                'legal_name' => $data['legal_name'] ?? null,
                'inn' => $inn->value,
                'inn_hash' => $innHash,
                'inn_last4' => $inn->last4(),
                'status' => SellerStatus::Trial,
                'plan_id' => $plan->id,
                'trial_ends_at' => now()->addDays(14),
                'is_demo' => false,
            ]);

            $user = User::query()->create([
                'name' => $data['name'],
                'email' => mb_strtolower((string) $data['email']),
                'password' => $data['password'],
                'last_seller_id' => $seller->id,
            ]);

            $seller->users()->attach($user->id, [
                'role' => SellerRole::Owner->value,
                'status' => MemberStatus::Active->value,
                'last_accessed_at' => now(),
            ]);

            Subscription::query()->create([
                'seller_id' => $seller->id,
                'plan_id' => $plan->id,
                'status' => SubscriptionStatus::Trialing,
                'billing_cycle' => BillingCycle::Monthly,
                'price' => 0,
                'currency' => 'RUB',
                'starts_at' => now(),
                'trial_ends_at' => now()->addDays(14),
            ]);

            Auth::login($user);

            return $seller;
        });
    }
}
