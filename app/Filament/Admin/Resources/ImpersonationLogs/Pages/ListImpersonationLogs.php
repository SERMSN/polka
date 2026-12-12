<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ImpersonationLogs\Pages;

use App\Filament\Admin\Resources\ImpersonationLogs\ImpersonationLogResource;
use Filament\Resources\Pages\ListRecords;

final class ListImpersonationLogs extends ListRecords
{
    protected static string $resource = ImpersonationLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
