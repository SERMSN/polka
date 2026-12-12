<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\Seller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToSeller
{
    protected static function bootBelongsToSeller(): void
    {
        static::addGlobalScope(new SellerScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('seller_id') !== null) {
                return;
            }

            $sellerId = app(TenantContext::class)->id();

            if ($sellerId !== null) {
                $model->setAttribute('seller_id', $sellerId);
            }
        });
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }
}
