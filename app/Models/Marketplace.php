<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Marketplace extends Model
{
    /** @use HasFactory<MarketplaceFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'brand_color',
        'logo_path',
        'is_active',
        'capabilities',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'capabilities' => 'array',
        ];
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(MarketplaceAccount::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(MarketplaceCategory::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function supports(string $capability): bool
    {
        return (bool) ($this->capabilities[$capability] ?? false);
    }
}
