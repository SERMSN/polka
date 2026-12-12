<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Data;

final readonly class ConnectionResult
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public bool $ok,
        public string $message,
        public array $meta = [],
    ) {}
}
