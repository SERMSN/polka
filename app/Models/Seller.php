<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LegalForm;
use App\Enums\SellerStatus;
use Database\Factories\SellerFactory;
use Filament\Models\Contracts\HasCurrentTenantLabel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

final class Seller extends Model implements HasCurrentTenantLabel
{
    /** @use HasFactory<SellerFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'public_id',
        'name',
        'legal_form',
        'legal_name',
        'inn',
        'inn_hash',
        'inn_last4',
        'ogrnip',
        'tax_system',
        'currency',
        'timezone',
        'status',
        'plan_id',
        'trial_ends_at',
        'onboarding_completed_at',
        'settings',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'legal_form' => LegalForm::class,
            'status' => SellerStatus::class,
            'inn' => 'encrypted',
            'trial_ends_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
            'settings' => 'array',
            'is_demo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        self::creating(function (Seller $seller): void {
            if (blank($seller->public_id)) {
                $seller->public_id = (string) Str::uuid7();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function getCurrentTenantLabel(): string
    {
        return $this->accounts()->count().' магазина';
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(SellerUser::class)
            ->withPivot(['role', 'status', 'last_accessed_at'])
            ->withTimestamps();
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function adCampaigns(): HasMany
    {
        return $this->hasMany(AdCampaign::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(MarketplaceAccount::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function syncRuns(): HasMany
    {
        return $this->hasMany(SyncRun::class);
    }

    public function reconciliations(): HasMany
    {
        return $this->hasMany(MarketplaceReconciliation::class);
    }

    public function dailySellerMetrics(): HasMany
    {
        return $this->hasMany(DailySellerMetric::class);
    }

    public function financeTransactions(): HasMany
    {
        return $this->hasMany(FinanceTransaction::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [SellerStatus::Trial, SellerStatus::Active], true);
    }

    public function innMasked(): string
    {
        return $this->inn_last4 ? '••••••••'.$this->inn_last4 : '—';
    }
}
