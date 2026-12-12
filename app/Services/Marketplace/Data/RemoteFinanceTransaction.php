<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Data;

final readonly class RemoteFinanceTransaction
{
    public function __construct(
        public string $externalId,
        public string $type,
        public int $amount,
        public string $occurredAt,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
