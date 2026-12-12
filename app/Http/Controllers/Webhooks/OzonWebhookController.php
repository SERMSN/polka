<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Jobs\ProcessMarketplaceWebhookEventJob;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceWebhookEvent;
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
        $hash = hash('sha256', json_encode([$type, $payload], JSON_THROW_ON_ERROR));

        $event = MarketplaceWebhookEvent::query()->firstOrCreate(
            ['event_hash' => $hash],
            [
                'seller_id' => $account?->seller_id,
                'marketplace_account_id' => $account?->id,
                'marketplace_id' => $account?->marketplace_id
                    ?? Marketplace::query()->where('code', 'ozon')->value('id'),
                'event_type' => $type,
                'payload' => $payload,
                'headers' => collect($request->headers->all())
                    ->except(['x-ozon-secret', 'authorization'])
                    ->all(),
                'status' => 'received',
                'received_at' => now(),
            ],
        );

        if ($event->wasRecentlyCreated) {
            ProcessMarketplaceWebhookEventJob::dispatch($event->id);
        }

        return response()->json([
            'ok' => true,
            'duplicate' => ! $event->wasRecentlyCreated,
            'event_id' => $event->id,
        ]);
    }
}
