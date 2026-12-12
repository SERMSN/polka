<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LegalForm;
use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Support\Identity\Inn;
use App\Support\Identity\InnHasher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Seller>
 */
final class SellerFactory extends Factory
{
    protected $model = Seller::class;

    public function definition(): array
    {
        $inn = Inn::generate($this->faker->boolean(35));
        $hasher = app(InnHasher::class);

        return [
            'public_id' => (string) Str::uuid7(),
            'name' => $this->faker->company(),
            'legal_form' => $this->faker->randomElement(LegalForm::cases()),
            'legal_name' => $this->faker->company(),
            'inn' => $inn->value,
            'inn_hash' => $hasher->hash($inn->value),
            'inn_last4' => $inn->last4(),
            'tax_system' => $this->faker->randomElement(['usn_6', 'usn_15', 'osno']),
            'status' => SellerStatus::Trial,
            'trial_ends_at' => now()->addDays(14),
            'is_demo' => false,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => SellerStatus::Active,
            'trial_ends_at' => null,
        ]);
    }
}
