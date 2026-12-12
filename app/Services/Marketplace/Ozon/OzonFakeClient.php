<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Ozon;

use App\Models\MarketplaceAccount;
use App\Services\Marketplace\Contracts\MarketplaceClient;
use App\Services\Marketplace\Data\ConnectionResult;
use App\Services\Marketplace\Data\MarketplaceSnapshot;
use App\Services\Marketplace\Data\RemoteFinanceTransaction;
use App\Services\Marketplace\Data\RemoteOrder;
use App\Services\Marketplace\Data\RemoteOrderItem;
use App\Services\Marketplace\Data\RemoteProduct;
use Carbon\CarbonImmutable;

final class OzonFakeClient implements MarketplaceClient
{
    public function code(): string
    {
        return 'ozon';
    }

    public function testConnection(MarketplaceAccount $account): ConnectionResult
    {
        $credentials = $account->credentials ?? [];

        if (blank($credentials['client_id'] ?? null) || blank($credentials['api_key'] ?? null)) {
            return new ConnectionResult(false, 'Не заполнены Client-Id или Api-Key.');
        }

        return new ConnectionResult(true, 'Fake Ozon: подключение успешно.', [
            'client_id' => $account->external_client_id,
            'environment' => $account->environment,
            'capabilities' => ['products', 'orders', 'finance'],
        ]);
    }

    public function snapshot(MarketplaceAccount $account, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): MarketplaceSnapshot
    {
        $suffix = $account->external_client_id;
        $today = CarbonImmutable::today();

        $products = [
            new RemoteProduct('FAKE-OZON-'.$suffix.'-01', 'fake-01', 'OZ-FAKE-01', 'Термокружка 500 мл, чёрная', 107_500, 34),
            new RemoteProduct('FAKE-OZON-'.$suffix.'-02', 'fake-02', 'OZ-FAKE-02', 'Органайзер для кухни, 4 секции', 89_900, 15),
            new RemoteProduct('FAKE-OZON-'.$suffix.'-03', 'fake-03', 'OZ-FAKE-03', 'Светильник настенный', 129_900, 39),
            new RemoteProduct('FAKE-OZON-'.$suffix.'-04', 'fake-04', 'OZ-FAKE-04', 'Набор полотенец, 3 шт.', 64_900, 14),
        ];

        $orders = [
            new RemoteOrder('FAKE-ORDER-'.$suffix.'-01', 'delivered', 107_500, $today->subDays(2)->toIso8601String(), [
                new RemoteOrderItem('OZ-FAKE-01', 1, 107_500),
            ], 21_500, 9_800),
            new RemoteOrder('FAKE-ORDER-'.$suffix.'-02', 'shipped', 89_900, $today->subDay()->toIso8601String(), [
                new RemoteOrderItem('OZ-FAKE-02', 1, 89_900),
            ], 17_980, 8_200),
            new RemoteOrder('FAKE-ORDER-'.$suffix.'-03', 'cancelled', 129_900, $today->toIso8601String(), [
                new RemoteOrderItem('OZ-FAKE-03', 1, 129_900),
            ], 0, 0),
        ];

        $finance = [
            new RemoteFinanceTransaction('FAKE-TX-'.$suffix.'-01', 'sale', 107_500, $today->subDays(2)->toIso8601String()),
            new RemoteFinanceTransaction('FAKE-TX-'.$suffix.'-02', 'commission', -21_500, $today->subDays(2)->toIso8601String()),
            new RemoteFinanceTransaction('FAKE-TX-'.$suffix.'-03', 'logistics', -9_800, $today->subDay()->toIso8601String()),
        ];

        return new MarketplaceSnapshot($products, $orders, $finance);
    }
}
