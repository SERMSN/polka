<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StockMovementType;
use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class StockMovement extends Model
{
    use BelongsToSeller;

    protected $fillable = [
        'seller_id',
        'product_id',
        'warehouse_id',
        'type',
        'quantity',
        'source_document',
        'occurred_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'integer',
            'occurred_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
