<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ImpersonationMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ImpersonationLog extends Model
{
    protected $fillable = [
        'impersonator_id',
        'target_user_id',
        'seller_id',
        'mode',
        'reason',
        'ip',
        'user_agent',
        'started_at',
        'ended_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'mode' => ImpersonationMode::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonator_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }
}
