<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSeller;
use Database\Factories\MarketplaceAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class MarketplaceAccount extends Model
{
    /** @use HasFactory<MarketplaceAccountFactory> */
    use BelongsToSeller;

    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'seller_id',
        'marketplace_id',
        'name',
        'external_client_id',
        'credentials',
        'credential_last4',
        'status',
        'environment',
        'capabilities',
        'sync_cursors',
        'last_error',
        'last_checked_at',
        'last_sync_at',
        'last_success_at',
        'sync_status',
        'settings',
    ];

    protected $hidden = [
        'credentials',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'settings' => 'array',
            'capabilities' => 'array',
            'sync_cursors' => 'array',
            'last_checked_at' => 'datetime',
            'last_sync_at' => 'datetime',
            'last_success_at' => 'datetime',
        ];
    }

    public function marketplace(): BelongsTo
    {
        return $this->belongsTo(Marketplace::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function financeTransactions(): HasMany
    {
        return $this->hasMany(FinanceTransaction::class);
    }

    public function syncRuns(): HasMany
    {
        return $this->hasMany(SyncRun::class);
    }

    public function reconciliations(): HasMany
    {
        return $this->hasMany(MarketplaceReconciliation::class);
    }

    public function webhookEvents(): HasMany
    {
        return $this->hasMany(MarketplaceWebhookEvent::class);
    }
}
