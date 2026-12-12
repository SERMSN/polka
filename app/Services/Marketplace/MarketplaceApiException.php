<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use RuntimeException;

final class MarketplaceApiException extends RuntimeException
{
    public function __construct(
        public readonly string $category,
        public readonly ?int $status = null,
        public readonly bool $retryable = false,
        ?string $message = null,
    ) {
        parent::__construct($message ?? 'Ошибка Marketplace API', $status ?? 0);
    }
}
