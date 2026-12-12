<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Stock extends Model
{
    use BelongsToSeller;
    use HasFactory;

    protected $fillable = [
        'seller_id',
        'product_id',
        'warehouse_id',
        'quantity',
        'reserved_quantity',
        'in_transit_quantity',
        'available_quantity',
        'avg_daily_sales',
        'days_of_stock',
        'source_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reserved_quantity' => 'integer',
            'in_transit_quantity' => 'integer',
            'available_quantity' => 'integer',
            'avg_daily_sales' => 'decimal:3',
            'days_of_stock' => 'decimal:2',
            'source_updated_at' => 'datetime',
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
