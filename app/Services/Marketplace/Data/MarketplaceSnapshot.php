<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Data;

final readonly class MarketplaceSnapshot
{
    /**
     * @param  list<RemoteProduct>  $products
     * @param  list<RemoteOrder>  $orders
     * @param  list<RemoteFinanceTransaction>  $finance
     */
    public function __construct(
        public array $products,
        public array $orders,
        public array $finance,
    ) {}
}
