<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FinanceTransactionType;
use App\Models\FinanceTransaction;
use App\Models\MarketplaceAccount;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceTransaction>
 */
final class FinanceTransactionFactory extends Factory
{
    protected $model = FinanceTransaction::class;

    public function definition(): array
    {
        return [
            'seller_id' => Seller::factory(),
            'marketplace_account_id' => MarketplaceAccount::factory(),
            'external_id' => (string) $this->faker->unique()->numberBetween(100000000, 999999999),
            'type' => FinanceTransactionType::Sale,
            'amount' => $this->faker->numberBetween(500, 5000) * 100,
            'occurred_at' => now()->subDays($this->faker->numberBetween(0, 30)),
            'document_number' => 'DOC-'.$this->faker->numerify('######'),
            'description' => 'Операция маркетплейса',
        ];
    }
}
