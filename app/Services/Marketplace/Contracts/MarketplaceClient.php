<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Contracts;

use App\Models\MarketplaceAccount;
use App\Services\Marketplace\Data\ConnectionResult;
use App\Services\Marketplace\Data\MarketplaceSnapshot;
use Carbon\CarbonImmutable;

interface MarketplaceClient
{
    public function code(): string;

    public function testConnection(MarketplaceAccount $account): ConnectionResult;

    public function snapshot(MarketplaceAccount $account, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): MarketplaceSnapshot;
}
