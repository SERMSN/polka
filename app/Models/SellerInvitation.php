<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SellerRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class SellerInvitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'seller_id',
        'email',
        'role',
        'token_hash',
        'expires_at',
        'accepted_at',
        'invited_by_id',
    ];

    protected function casts(): array
    {
        return [
            'role' => SellerRole::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_id');
    }
}
