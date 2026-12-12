<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Models\MarketplaceAccount;
use App\Services\Marketplace\Contracts\MarketplaceClient;
use App\Services\Marketplace\Ozon\OzonFakeClient;
use App\Services\Marketplace\Ozon\OzonHttpClient;
use App\Services\Marketplace\Ozon\Transport\HttpOzonTransport;
use App\Services\Marketplace\Wb\WbFakeClient;
use RuntimeException;

final class MarketplaceClientFactory
{
    public function __construct(
        private readonly OzonFakeClient $ozonFakeClient,
        private readonly WbFakeClient $wbFakeClient,
    ) {}

    public function for(MarketplaceAccount $account): MarketplaceClient
    {
        $account->loadMissing('marketplace');

        if ($account->marketplace?->code === 'ozon' && $account->environment === 'fake') {
            return $this->ozonFakeClient;
        }

        if ($account->marketplace?->code === 'ozon' && $account->environment === 'live') {
            return new OzonHttpClient(new HttpOzonTransport($account));
        }

        if ($account->marketplace?->code === 'wildberries' && $account->environment === 'fake') {
            return $this->wbFakeClient;
        }

        throw new RuntimeException('Для этого кабинета клиент ещё не настроен.');
    }
}
