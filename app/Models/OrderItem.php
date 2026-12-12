<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class OrderItem extends Model
{
    use BelongsToSeller;

    protected $fillable = [
        'seller_id',
        'order_id',
        'product_id',
        'external_sku',
        'quantity',
        'unit_price',
        'total_price',
        'discount_amount',
        'commission_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'total_price' => 'integer',
            'discount_amount' => 'integer',
            'commission_amount' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
