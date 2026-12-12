<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Data;

final readonly class RemoteOrder
{
    /**
     * @param  list<RemoteOrderItem>  $items
     */
    public function __construct(
        public string $externalId,
        public string $status,
        public int $total,
        public string $orderedAt,
        public array $items = [],
        public int $commission = 0,
        public int $logistics = 0,
        public string $deliveryType = 'fbs',
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...get_object_vars($this),
            'items' => array_map(fn (RemoteOrderItem $item): array => $item->toArray(), $this->items),
        ];
    }
}
