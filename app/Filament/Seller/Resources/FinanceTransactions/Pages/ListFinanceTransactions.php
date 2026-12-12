<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\FinanceTransactions\Pages;

use App\Filament\Seller\Resources\FinanceTransactions\FinanceTransactionResource;
use Filament\Resources\Pages\ListRecords;

final class ListFinanceTransactions extends ListRecords
{
    protected static string $resource = FinanceTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
