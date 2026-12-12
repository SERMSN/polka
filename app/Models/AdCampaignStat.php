<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AdCampaignStat extends Model
{
    use BelongsToSeller;

    protected $fillable = [
        'seller_id',
        'ad_campaign_id',
        'date',
        'impressions',
        'clicks',
        'spend',
        'revenue',
        'orders_count',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'impressions' => 'integer',
            'clicks' => 'integer',
            'spend' => 'integer',
            'revenue' => 'integer',
            'orders_count' => 'integer',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AdCampaign::class, 'ad_campaign_id');
    }
}
