<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Sellers\Pages;

use App\Filament\Admin\Resources\Sellers\SellerResource;
use Filament\Resources\Pages\ListRecords;

final class ListSellers extends ListRecords
{
    protected static string $resource = SellerResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
