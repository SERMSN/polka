<?php

declare(strict_types=1);

namespace App\Filament\Seller\Widgets;

use App\Models\Seller;
use App\Services\Analytics\DashboardMetricsService;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

final class NeedsAttentionWidget extends Widget
{
    protected static ?bool $isLazyLoaded = false;

    protected string $view = 'filament.widgets.needs-attention';

    protected int|string|array $columnSpan = 1;

    protected static ?int $sort = 3;

    protected function getViewData(): array
    {
        $tenant = Filament::getTenant();
        $seller = $tenant instanceof Seller ? $tenant : null;
        $alerts = $seller ? app(DashboardMetricsService::class)->attention($seller, 3) : [];

        return [
            'alerts' => $alerts,
        ];
    }
}
