<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\Reconciliations\Pages;

use App\Filament\Seller\Resources\Reconciliations\MarketplaceReconciliationResource;
use Filament\Resources\Pages\ListRecords;

final class ListReconciliations extends ListRecords
{
    protected static string $resource = MarketplaceReconciliationResource::class;

    public function mount(): void
    {
        parent::mount();

        $accountId = request()->integer('account');

        if ($accountId > 0) {
            $this->tableFilters = [
                ...($this->tableFilters ?? []),
                'marketplace_account_id' => ['value' => (string) $accountId],
            ];
        }
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
