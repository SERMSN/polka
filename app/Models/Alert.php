<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AlertSeverity;
use App\Enums\AlertType;
use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class Alert extends Model
{
    use BelongsToSeller;

    protected $fillable = [
        'seller_id',
        'type',
        'severity',
        'title',
        'description',
        'entity_type',
        'entity_id',
        'action_url',
        'is_read',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => AlertType::class,
            'severity' => AlertSeverity::class,
            'is_read' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }
}
