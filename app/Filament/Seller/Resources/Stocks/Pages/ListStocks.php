<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\Stocks\Pages;

use App\Filament\Seller\Resources\Stocks\StockResource;
use Filament\Resources\Pages\ListRecords;

final class ListStocks extends ListRecords
{
    protected static string $resource = StockResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
