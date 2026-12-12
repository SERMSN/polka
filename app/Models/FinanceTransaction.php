<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FinanceTransactionType;
use App\Support\Tenancy\BelongsToSeller;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class FinanceTransaction extends Model
{
    /** @use HasFactory<FinanceTransactionFactory> */
    use BelongsToSeller;

    use HasFactory;

    protected $fillable = [
        'seller_id',
        'marketplace_account_id',
        'external_id',
        'type',
        'amount',
        'currency',
        'occurred_at',
        'period_start',
        'period_end',
        'document_number',
        'description',
        'raw_payload',
    ];

    protected function casts(): array
    {
        return [
            'type' => FinanceTransactionType::class,
            'amount' => 'integer',
            'occurred_at' => 'datetime',
            'period_start' => 'date',
            'period_end' => 'date',
            'raw_payload' => 'array',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MarketplaceAccount::class, 'marketplace_account_id');
    }
}
