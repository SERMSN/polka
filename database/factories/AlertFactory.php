<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AlertSeverity;
use App\Enums\AlertType;
use App\Models\Alert;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
final class AlertFactory extends Factory
{
    protected $model = Alert::class;

    public function definition(): array
    {
        return [
            'seller_id' => Seller::factory(),
            'type' => AlertType::StockLow,
            'severity' => AlertSeverity::Warning,
            'title' => 'Товар заканчивается',
            'description' => 'При текущем темпе продаж остатка хватит на 6 дней.',
            'is_read' => false,
        ];
    }
}
