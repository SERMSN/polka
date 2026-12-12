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
use App\Services\Marketplace\Ozon\Transport\OzonTransport;
use Carbon\CarbonImmutable;
use Throwable;

final class OzonHttpClient implements MarketplaceClient
{
    private const PAGE_SIZE = 100;

    private const MAX_PAGES = 50;

    public function __construct(
        private readonly OzonTransport $transport,
    ) {}

    public function code(): string
    {
        return 'ozon';
    }

    public function testConnection(MarketplaceAccount $account): ConnectionResult
    {
        try {
            $payload = $this->transport->post('/v1/seller/info', []);
            $seller = $payload['result'] ?? [];

            return new ConnectionResult(
                true,
                'Ozon: подключение успешно.',
                ['name' => $seller['name'] ?? null, 'client_id' => $account->external_client_id],
            );
        } catch (Throwable $exception) {
            return new ConnectionResult(false, 'Ozon: '.$exception->getMessage());
        }
    }

    public function snapshot(MarketplaceAccount $account, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): MarketplaceSnapshot
    {
        $to ??= CarbonImmutable::now();
        $from ??= $to->subDays(90);

        return new MarketplaceSnapshot(
            $this->products(),
            [
                ...$this->orders('/v4/posting/fbs/list', $from, $to),
                ...$this->orders('/v3/posting/fbo/list', $from, $to),
            ],
            $this->finance($from, $to),
        );
    }

    /**
     * @return list<RemoteProduct>
     */
    private function products(): array
    {
        $products = [];
        $lastId = '';

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $payload = $this->transport->post('/v3/product/list', [
                'filter' => ['visibility' => 'ALL'],
                'limit' => self::PAGE_SIZE,
                'last_id' => $lastId,
            ]);

            $result = $payload['result'] ?? [];
            $items = $result['items'] ?? [];

            if (! is_array($items) || $items === []) {
                break;
            }

            foreach ($items as $item) {
                $products[] = new RemoteProduct(
                    externalId: (string) ($item['product_id'] ?? $item['id'] ?? ''),
                    offerId: (string) ($item['offer_id'] ?? ''),
                    sku: (string) ($item['sku'] ?? $item['offer_id'] ?? ''),
                    name: (string) ($item['name'] ?? 'Товар Ozon'),
                    price: $this->kopecks($item['price'] ?? 0),
                    stock: (int) ($item['stock'] ?? 0),
                );
            }

            $next = (string) ($result['last_id'] ?? '');

            if ($next === '' || $next === $lastId || count($items) < self::PAGE_SIZE) {
                break;
            }

            $lastId = $next;
        }

        return $products;
    }

    /**
     * @return list<RemoteOrder>
     */
    private function orders(string $path, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $orders = [];

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $payload = $this->transport->post($path, [
                'filter' => [
                    'since' => $from->toIso8601String(),
                    'to' => $to->toIso8601String(),
                ],
                'limit' => self::PAGE_SIZE,
                'offset' => $page * self::PAGE_SIZE,
            ]);

            $result = $payload['result'] ?? [];
            $items = $result['postings'] ?? $result;

            if (! is_array($items) || $items === []) {
                break;
            }

            foreach ($items as $posting) {
                if (! is_array($posting)) {
                    continue;
                }

                $orderItems = [];

                foreach ($posting['products'] ?? [] as $product) {
                    $orderItems[] = new RemoteOrderItem(
                        sku: (string) ($product['sku'] ?? $product['offer_id'] ?? ''),
                        quantity: (int) ($product['quantity'] ?? 1),
                        price: $this->kopecks($product['price'] ?? 0),
                    );
                }

                $orders[] = new RemoteOrder(
                    externalId: (string) ($posting['posting_number'] ?? $posting['order_id'] ?? ''),
                    status: (string) ($posting['status'] ?? 'pending'),
                    total: array_sum(array_map(fn (RemoteOrderItem $item): int => $item->price * $item->quantity, $orderItems)),
                    orderedAt: (string) ($posting['created_at'] ?? $to->toIso8601String()),
                    items: $orderItems,
                    commission: $this->kopecks($posting['commission_amount'] ?? 0),
                    logistics: $this->kopecks($posting['logistics_amount'] ?? 0),
                    deliveryType: (string) ($posting['delivery_type'] ?? 'fbs'),
                );
            }

            if (count($items) < self::PAGE_SIZE) {
                break;
            }
        }

        return $orders;
    }

    /**
     * @return list<RemoteFinanceTransaction>
     */
    private function finance(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $transactions = [];

        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $payload = $this->transport->post('/v3/finance/transaction/list', [
                'filter' => [
                    'date' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
                ],
                'page' => $page,
                'page_size' => self::PAGE_SIZE,
            ]);

            $result = $payload['result'] ?? [];
            $operations = $result['operations'] ?? [];

            if (! is_array($operations) || $operations === []) {
                break;
            }

            foreach ($operations as $operation) {
                $transactions[] = new RemoteFinanceTransaction(
                    externalId: (string) ($operation['operation_id'] ?? ''),
                    type: (string) ($operation['operation_type'] ?? 'adjustment'),
                    amount: $this->kopecks($operation['amount'] ?? 0),
                    occurredAt: (string) ($operation['operation_date'] ?? $to->toIso8601String()),
                );
            }

            if (count($operations) < self::PAGE_SIZE) {
                break;
            }
        }

        return $transactions;
    }

    private function kopecks(mixed $value): int
    {
        return (int) round((float) $value * 100);
    }
}
