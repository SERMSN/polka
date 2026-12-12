<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Ozon\Transport;

interface OzonTransport
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function post(string $path, array $payload): array;
}
