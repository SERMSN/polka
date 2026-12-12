<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Data;

final readonly class RemoteProduct
{
    public function __construct(
        public string $externalId,
        public string $offerId,
        public string $sku,
        public string $name,
        public int $price,
        public int $stock,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
