<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

final class SellerUser extends Pivot
{
    protected $table = 'seller_user';

    protected $fillable = [
        'seller_id',
        'user_id',
        'role',
        'status',
        'invited_by_id',
        'last_accessed_at',
    ];

    protected function casts(): array
    {
        return [
            'role' => SellerRole::class,
            'status' => MemberStatus::class,
            'last_accessed_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
