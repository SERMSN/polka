<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Ozon\Transport;

use RuntimeException;

final class FakeOzonTransport implements OzonTransport
{
    /** @var list<array{path: string, payload: array<string, mixed>}> */
    public array $calls = [];

    /** @param array<string, array<string, mixed>> $responses */
    public function __construct(
        private readonly array $responses = [],
    ) {}

    public function post(string $path, array $payload): array
    {
        $this->calls[] = ['path' => $path, 'payload' => $payload];

        if (isset($this->responses[$path])) {
            return $this->responses[$path];
        }

        return match ($path) {
            '/v1/seller/info' => [
                'result' => [
                    'name' => 'Fake Ozon',
                    'client_id' => 'fake-client',
                ],
            ],
            '/v3/product/list' => [
                'result' => [
                    'items' => [[
                        'product_id' => 'fake-product-1',
                        'offer_id' => 'fake-offer-1',
                        'sku' => 'FAKE-SKU-1',
                        'name' => 'Fake product',
                        'price' => '1075.00',
                        'stock' => 10,
                    ]],
                    'last_id' => '',
                ],
            ],
            '/v4/posting/fbs/list' => [
                'result' => [[
                    'posting_number' => 'FAKE-POSTING-1',
                    'status' => 'delivered',
                    'created_at' => '2026-12-01T10:00:00+03:00',
                    'products' => [[
                        'sku' => 'FAKE-SKU-1',
                        'quantity' => 1,
                        'price' => '1075.00',
                    ]],
                ]],
            ],
            '/v3/posting/fbo/list' => [
                'result' => [],
            ],
            '/v3/finance/transaction/list' => [
                'result' => [
                    'operations' => [[
                        'operation_id' => 'FAKE-TX-1',
                        'operation_type' => 'OperationAgentDeliveredToCustomer',
                        'amount' => '1075.00',
                        'operation_date' => '2026-12-01T10:00:00+03:00',
                        'posting_number' => 'FAKE-POSTING-1',
                    ]],
                ],
            ],
            default => throw new RuntimeException('Fake Ozon transport: неизвестный путь '.$path),
        };
    }
}
