<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Jobs\ProcessMarketplaceWebhookEventJob;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceWebhookEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OzonWebhookController
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('services.ozon.webhook_secret');
        $provided = (string) ($request->header('X-Ozon-Secret') ?? $request->query('secret', ''));

        if ($secret === '' || ! hash_equals($secret, $provided)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $payload = $request->json()->all();

        if ($payload === []) {
            $payload = $request->all();
        }

        $clientId = data_get($payload, 'client_id')
            ?? data_get($payload, 'clientId')
            ?? data_get($payload, 'seller_id');

        $account = is_string($clientId)
            ? MarketplaceAccount::withoutGlobalScopes()->where('external_client_id', $clientId)->first()
            : null;

        $type = (string) (data_get($payload, 'type') ?? data_get($payload, 'event_type') ?? 'unknown');
        $externalEventId = $this->externalEventId($payload);

        $attributes = [
            'seller_id' => $account?->seller_id,
            'marketplace_account_id' => $account?->id,
            'marketplace_id' => $account?->marketplace_id
                ?? Marketplace::query()->where('code', 'ozon')->value('id'),
            'event_hash' => hash('sha256', json_encode([$type, $payload], JSON_THROW_ON_ERROR)),
            'external_event_id' => $externalEventId,
            'event_type' => $type,
            'payload' => $payload,
            'headers' => collect($request->headers->all())
                ->except(['x-ozon-secret', 'authorization'])
                ->all(),
            'status' => 'received',
            'received_at' => now(),
        ];

        $keys = $externalEventId !== null && $account !== null
            ? ['marketplace_account_id' => $account->id, 'external_event_id' => $externalEventId]
            : ['event_hash' => $attributes['event_hash']];

        $event = $this->firstOrCreate($keys, $attributes);

        if ($event->wasRecentlyCreated) {
            ProcessMarketplaceWebhookEventJob::dispatch($event->id);
        }

        return response()->json([
            'ok' => true,
            'duplicate' => ! $event->wasRecentlyCreated,
            'event_id' => $event->id,
        ]);
    }

    /**
     * Ozon присылает идентификатор доставки в разных полях в зависимости от типа события.
     *
     * @param  array<string, mixed>  $payload
     */
    private function externalEventId(array $payload): ?string
    {
        $value = data_get($payload, 'event_id')
            ?? data_get($payload, 'eventId')
            ?? data_get($payload, 'message_id')
            ?? data_get($payload, 'messageId');

        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<string, mixed>  $keys
     * @param  array<string, mixed>  $attributes
     */
    private function firstOrCreate(array $keys, array $attributes): MarketplaceWebhookEvent
    {
        try {
            return MarketplaceWebhookEvent::query()->firstOrCreate($keys, $attributes);
        } catch (UniqueConstraintViolationException) {
            // Параллельная доставка того же события: строку уже создал другой запрос.
            return MarketplaceWebhookEvent::query()->where($keys)->firstOrFail();
        }
    }
}
