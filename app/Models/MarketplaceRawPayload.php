<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class MarketplaceRawPayload extends Model
{
    use BelongsToSeller;

    protected $fillable = [
        'seller_id',
        'marketplace_account_id',
        'entity_type',
        'external_id',
        'payload',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'received_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MarketplaceAccount::class, 'marketplace_account_id');
    }
}
