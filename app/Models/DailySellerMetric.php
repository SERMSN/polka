<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class DailySellerMetric extends Model
{
    use BelongsToSeller;
    use HasFactory;

    protected $fillable = [
        'seller_id', 'date', 'revenue', 'orders_count', 'units_sold', 'units_returned',
        'avg_order_value', 'commission_amount', 'logistics_amount', 'storage_amount',
        'ads_spend', 'tax_amount', 'net_profit', 'buyout_rate', 'drr', 'margin',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'buyout_rate' => 'decimal:2',
            'drr' => 'decimal:2',
            'margin' => 'decimal:2',
        ];
    }
}
