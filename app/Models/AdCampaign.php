<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class AdCampaign extends Model
{
    use BelongsToSeller;

    protected $fillable = [
        'seller_id',
        'marketplace_account_id',
        'external_id',
        'name',
        'type',
        'status',
        'daily_budget',
    ];

    protected function casts(): array
    {
        return [
            'daily_budget' => 'integer',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MarketplaceAccount::class, 'marketplace_account_id');
    }

    public function stats(): HasMany
    {
        return $this->hasMany(AdCampaignStat::class);
    }
}
