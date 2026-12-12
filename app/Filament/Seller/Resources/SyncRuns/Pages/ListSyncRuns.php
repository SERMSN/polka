<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\SyncRuns\Pages;

use App\Filament\Seller\Resources\SyncRuns\SyncRunResource;
use Filament\Resources\Pages\ListRecords;

final class ListSyncRuns extends ListRecords
{
    protected static string $resource = SyncRunResource::class;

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
