<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Enums\SellerStatus;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasDefaultTenant;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Traits\HasRoles;

final class User extends Authenticatable implements FilamentUser, HasDefaultTenant, HasTenants
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'last_seller_id',
        'is_demo',
        'locale',
        'timezone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_demo' => 'boolean',
        ];
    }

    public function sellers(): BelongsToMany
    {
        return $this->belongsToMany(Seller::class)
            ->using(SellerUser::class)
            ->withPivot(['role', 'status', 'last_accessed_at'])
            ->withTimestamps();
    }

    public function lastSeller(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'last_seller_id');
    }

    public function getTenants(Panel $panel): Collection
    {
        return $this->sellers()
            ->wherePivot('status', MemberStatus::Active->value)
            ->whereIn('sellers.status', [
                SellerStatus::Trial->value,
                SellerStatus::Active->value,
            ])
            ->get();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $tenant instanceof Seller
            && $this->sellers()
                ->whereKey($tenant->getKey())
                ->wherePivot('status', MemberStatus::Active->value)
                ->whereIn('sellers.status', [
                    SellerStatus::Trial->value,
                    SellerStatus::Active->value,
                ])
                ->exists();
    }

    public function getDefaultTenant(Panel $panel): ?Model
    {
        return $this->getTenants($panel)
            ->firstWhere('id', $this->last_seller_id)
            ?? $this->getTenants($panel)->first();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(['super_admin', 'support', 'finance', 'analyst']),
            'seller' => $this->getTenants($panel)->isNotEmpty(),
            default => false,
        };
    }

    public function canImpersonate(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function canBeImpersonated(): bool
    {
        return ! $this->hasAnyRole(['super_admin', 'support', 'finance', 'analyst'])
            && $this->sellers()->wherePivot('status', MemberStatus::Active->value)->exists();
    }

    public function sellerRole(Seller $seller): ?SellerRole
    {
        $role = $this->sellers()
            ->whereKey($seller->getKey())
            ->first()
            ?->pivot
            ?->role;

        if ($role instanceof SellerRole) {
            return $role;
        }

        return $role ? SellerRole::tryFrom((string) $role) : null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }
}
