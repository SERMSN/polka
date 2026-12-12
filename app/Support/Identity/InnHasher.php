<?php

declare(strict_types=1);

namespace App\Support\Identity;

final readonly class InnHasher
{
    public function __construct(
        private string $key,
    ) {}

    public function hash(string $inn): string
    {
        return hash_hmac('sha256', Inn::fromString($inn)->value, $this->key);
    }

    public function last4(string $inn): string
    {
        return Inn::fromString($inn)->last4();
    }
}
