<?php

declare(strict_types=1);

namespace App\Services\Marketplace\Ozon\Transport;

use App\Models\MarketplaceAccount;
use App\Services\Marketplace\MarketplaceApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

final class HttpOzonTransport implements OzonTransport
{
    public function __construct(
        private readonly MarketplaceAccount $account,
    ) {}

    public function post(string $path, array $payload): array
    {
        $credentials = $this->account->credentials ?? [];
        $key = 'ozon:'.$this->account->id.':'.sha1($path);

        if (! RateLimiter::attempt($key, (int) config('services.ozon.rate_limit', 30), fn (): bool => true, 60)) {
            throw new RuntimeException('Ozon API: превышен лимит запросов.');
        }

        $response = $this->request($path, $payload);

        $status = $response->status();

        if ($status === 401 || $status === 403) {
            throw new MarketplaceApiException('auth', $status, false, 'Ozon API: нет доступа. Проверьте Client-Id и Api-Key.');
        }

        if ($status === 429) {
            throw new MarketplaceApiException('rate_limit', 429, true, 'Ozon API: 429 Too Many Requests.');
        }

        if ($status >= 500) {
            throw new MarketplaceApiException('server', $status, true, 'Ozon API: временная ошибка сервера.');
        }

        $response->throw();

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('Ozon API: пустой или некорректный JSON-ответ.');
        }

        return $data;
    }

    private function request(string $path, array $payload): Response
    {
        $credentials = $this->account->credentials ?? [];

        return Http::baseUrl((string) config('services.ozon.base_url'))
            ->withHeaders([
                'Client-Id' => (string) ($credentials['client_id'] ?? $this->account->external_client_id),
                'Api-Key' => (string) ($credentials['api_key'] ?? ''),
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])
            ->timeout((int) config('services.ozon.timeout', 30))
            ->retry(
                (int) config('services.ozon.retries', 3),
                200,
                fn ($exception): bool => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && in_array($exception->response->status(), [429, 500, 502, 503, 504], true)),
                throw: false,
            )
            ->post($path, $payload);
    }
}
