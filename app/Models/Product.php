<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductStatus;
use App\Support\Tenancy\BelongsToSeller;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use BelongsToSeller;

    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'seller_id',
        'marketplace_account_id',
        'marketplace_id',
        'parent_product_id',
        'category_id',
        'external_product_id',
        'external_variant_id',
        'external_sku',
        'barcode',
        'name',
        'brand',
        'image_url',
        'status',
        'price',
        'old_price',
        'cost_price',
        'commission_rate',
        'logistics_cost',
        'storage_cost',
        'tax_rate',
        'currency',
        'card_quality_score',
        'attributes',
        'source_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'price' => 'integer',
            'old_price' => 'integer',
            'cost_price' => 'integer',
            'commission_rate' => 'decimal:2',
            'logistics_cost' => 'integer',
            'storage_cost' => 'integer',
            'tax_rate' => 'decimal:2',
            'card_quality_score' => 'integer',
            'attributes' => 'array',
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(MarketplaceCategory::class, 'category_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_product_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(self::class, 'parent_product_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function dailyMetrics(): HasMany
    {
        return $this->hasMany(DailyProductMetric::class);
    }

    public function availableStock(): int
    {
        if ($this->relationLoaded('stocks')) {
            return (int) $this->stocks->sum('available_quantity');
        }

        return (int) $this->stocks()->sum('available_quantity');
    }

    public function marginPercent(): ?float
    {
        if ($this->price === 0 || $this->cost_price === null) {
            return null;
        }

        $commission = (int) round($this->price * ((float) $this->commission_rate / 100));
        $profit = $this->price - $this->cost_price - $commission - $this->logistics_cost - $this->storage_cost;

        return round($profit / $this->price * 100, 1);
    }
}
