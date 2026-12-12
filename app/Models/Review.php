<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Review extends Model
{
    use BelongsToSeller;

    protected $fillable = [
        'seller_id',
        'marketplace_account_id',
        'product_id',
        'external_id',
        'author',
        'rating',
        'text',
        'sentiment',
        'published_at',
        'answered_at',
        'answer',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'published_at' => 'datetime',
            'answered_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MarketplaceAccount::class, 'marketplace_account_id');
    }

    public function isAnswered(): bool
    {
        return $this->answered_at !== null;
    }
}
