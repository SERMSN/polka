<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Support\Tenancy\BelongsToSeller;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use BelongsToSeller;

    use HasFactory;

    protected $fillable = [
        'seller_id',
        'marketplace_account_id',
        'marketplace_id',
        'external_order_id',
        'order_number',
        'status',
        'delivery_type',
        'ordered_at',
        'shipped_at',
        'delivered_at',
        'cancelled_at',
        'currency',
        'total_amount',
        'discount_amount',
        'commission_amount',
        'logistics_amount',
        'buyer_region',
        'is_return',
        'return_reason',
        'source_updated_at',
        'raw_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'delivery_type' => DeliveryType::class,
            'ordered_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'total_amount' => 'integer',
            'discount_amount' => 'integer',
            'commission_amount' => 'integer',
            'logistics_amount' => 'integer',
            'is_return' => 'boolean',
            'source_updated_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MarketplaceAccount::class, 'marketplace_account_id');
    }

    public function marketplace(): BelongsTo
    {
        return $this->belongsTo(Marketplace::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
