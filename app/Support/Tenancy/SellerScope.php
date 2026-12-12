<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

final class SellerScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $sellerId = app(TenantContext::class)->id();

        if ($sellerId !== null) {
            $builder->where($model->qualifyColumn('seller_id'), $sellerId);
        }
    }
}
