<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Wb;

use App\Models\MarketplaceAccount;
use App\Services\Marketplace\Contracts\MarketplaceClient;
use App\Services\Marketplace\Data\ConnectionResult;
use App\Services\Marketplace\Data\MarketplaceSnapshot;
use App\Services\Marketplace\Data\RemoteFinanceTransaction;
use App\Services\Marketplace\Data\RemoteOrder;
use App\Services\Marketplace\Data\RemoteProduct;
use Carbon\CarbonImmutable;

final class WbFakeClient implements MarketplaceClient
{
    public function code(): string
    {
        return 'wildberries';
    }

    public function testConnection(MarketplaceAccount $account): ConnectionResult
    {
        $credentials = $account->credentials ?? [];

        if (blank($credentials['api_key'] ?? null)) {
            return new ConnectionResult(false, 'Не заполнен токен Wildberries.');
        }

        return new ConnectionResult(true, 'Fake WB: подключение успешно.', [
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
            new RemoteProduct('WB-FAKE-'.$suffix.'-01', 'wb-01', 'WB-FAKE-01', 'Плед-покрывало 150×200, бежевый', 149_000, 21),
            new RemoteProduct('WB-FAKE-'.$suffix.'-02', 'wb-02', 'WB-FAKE-02', 'Набор кухонных полотенец, 5 шт.', 59_900, 42),
            new RemoteProduct('WB-FAKE-'.$suffix.'-03', 'wb-03', 'WB-FAKE-03', 'Корзина для хранения, плетёная', 109_900, 8),
            new RemoteProduct('WB-FAKE-'.$suffix.'-04', 'wb-04', 'WB-FAKE-04', 'Свеча ароматическая «Кедр»', 44_900, 65),
        ];

        $orders = [
            new RemoteOrder('WB-ORDER-'.$suffix.'-01', 'delivered', 149_000, $today->subDays(3)->toIso8601String()),
            new RemoteOrder('WB-ORDER-'.$suffix.'-02', 'shipped', 59_900, $today->subDays(2)->toIso8601String()),
            new RemoteOrder('WB-ORDER-'.$suffix.'-03', 'cancelled', 44_900, $today->toIso8601String()),
        ];

        $finance = [
            new RemoteFinanceTransaction('WB-TX-'.$suffix.'-01', 'sale', 149_000, $today->subDays(3)->toIso8601String()),
            new RemoteFinanceTransaction('WB-TX-'.$suffix.'-02', 'commission', -26_820, $today->subDays(3)->toIso8601String()),
            new RemoteFinanceTransaction('WB-TX-'.$suffix.'-03', 'logistics', -11_200, $today->subDays(2)->toIso8601String()),
        ];

        return new MarketplaceSnapshot($products, $orders, $finance);
    }
}
