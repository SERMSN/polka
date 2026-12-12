<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Data;

final readonly class RemoteOrderItem
{
    public function __construct(
        public string $sku,
        public int $quantity,
        public int $price,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
