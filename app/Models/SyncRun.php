<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SyncStatus;
use App\Enums\SyncType;
use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class SyncRun extends Model
{
    use BelongsToSeller;

    protected $fillable = [
        'seller_id',
        'marketplace_account_id',
        'type',
        'status',
        'started_at',
        'finished_at',
        'stats',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'type' => SyncType::class,
            'status' => SyncStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'stats' => 'array',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MarketplaceAccount::class, 'marketplace_account_id');
    }
}
