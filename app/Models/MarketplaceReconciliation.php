<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class MarketplaceReconciliation extends Model
{
    use BelongsToSeller;

    protected $fillable = [
        'seller_id',
        'marketplace_account_id',
        'period_from',
        'period_to',
        'status',
        'stats',
        'discrepancies',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'stats' => 'array',
            'discrepancies' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MarketplaceAccount::class, 'marketplace_account_id');
    }
}
