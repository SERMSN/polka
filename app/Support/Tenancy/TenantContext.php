<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\Seller;
use Closure;

final class TenantContext
{
    private ?Seller $seller = null;

    public function set(?Seller $seller): void
    {
        $this->seller = $seller;
    }

    public function get(): ?Seller
    {
        return $this->seller;
    }

    public function id(): ?int
    {
        return $this->seller?->getKey();
    }

    public function run(Seller $seller, Closure $callback): mixed
    {
        $previous = $this->seller;
        $this->seller = $seller;

        try {
            return $callback();
        } finally {
            $this->seller = $previous;
        }
    }
}
