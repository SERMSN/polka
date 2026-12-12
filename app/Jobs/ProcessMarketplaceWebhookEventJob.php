<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\MarketplaceWebhookEvent;
use App\Models\Order;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;
use Throwable;

final class ProcessMarketplaceWebhookEventJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly int $eventId,
    ) {}

    public function handle(): void
    {
        $event = MarketplaceWebhookEvent::query()->findOrFail($this->eventId);

        if (in_array($event->status, ['processed', 'skipped'], true)) {
            return;
        }

        $event->update(['status' => 'processing', 'error_message' => null]);

        try {
            $result = $this->process($event);

            $event->update([
                'status' => $result['status'],
                'processed_at' => now(),
                'error_message' => $result['message'] ?? null,
            ]);
        } catch (Throwable $exception) {
            $event->update([
                'status' => 'failed',
                'processed_at' => now(),
                'error_message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /**
     * @return array{status: string, message?: string}
     */
    private function process(MarketplaceWebhookEvent $event): array
    {
        $type = mb_strtolower((string) $event->event_type);

        return match (true) {
            str_contains($type, 'order') => $this->processOrder($event),
            str_contains($type, 'stock') => $this->processStock($event),
            str_contains($type, 'price') => $this->processPrice($event),
            default => ['status' => 'skipped', 'message' => 'Тип события пока не обрабатывается.'],
        };
    }

    /**
     * @return array{status: string, message?: string}
     */
    private function processOrder(MarketplaceWebhookEvent $event): array
    {
        $postingNumber = (string) data_get($event->payload, 'posting_number');
        $status = mb_strtolower((string) data_get($event->payload, 'status'));

        if ($postingNumber === '' || $status === '') {
            return ['status' => 'skipped', 'message' => 'В событии нет posting_number или status.'];
        }

        $order = Order::withoutGlobalScopes()
            ->where('marketplace_account_id', $event->marketplace_account_id)
            ->where('external_order_id', $postingNumber)
            ->first();

        if (! $order) {
            throw new RuntimeException('Заказ '.$postingNumber.' ещё не найден в БД.');
        }

        $orderStatus = match ($status) {
            'delivered' => OrderStatus::Delivered,
            'shipped', 'shipping' => OrderStatus::Shipped,
            'cancelled', 'canceled' => OrderStatus::Cancelled,
            'returned' => OrderStatus::Returned,
            'assembled' => OrderStatus::Assembled,
            default => OrderStatus::Pending,
        };

        $order->fill([
            'status' => $orderStatus,
            'is_return' => in_array($orderStatus, [OrderStatus::Cancelled, OrderStatus::Returned], true),
            'source_updated_at' => now(),
        ]);

        if ($orderStatus === OrderStatus::Shipped && $order->shipped_at === null) {
            $order->shipped_at = now();
        }

        if ($orderStatus === OrderStatus::Delivered && $order->delivered_at === null) {
            $order->delivered_at = now();
        }

        if ($orderStatus === OrderStatus::Cancelled && $order->cancelled_at === null) {
            $order->cancelled_at = now();
        }

        $order->save();

        return ['status' => 'processed'];
    }

    /**
     * @return array{status: string, message?: string}
     */
    private function processStock(MarketplaceWebhookEvent $event): array
    {
        $product = $this->findProduct($event);

        if (! $product) {
            throw new RuntimeException('Товар из stock-события ещё не найден в БД.');
        }

        $warehouseExternalId = (string) (data_get($event->payload, 'warehouse_id')
            ?? data_get($event->payload, 'warehouse')
            ?? 'ozon-default');

        $quantity = (int) (data_get($event->payload, 'stock')
            ?? data_get($event->payload, 'present')
            ?? data_get($event->payload, 'available')
            ?? 0);

        $quantity = max(0, $quantity);

        $warehouse = Warehouse::query()->firstOrCreate(
            [
                'seller_id' => $product->seller_id,
                'marketplace_id' => $product->marketplace_id,
                'external_id' => $warehouseExternalId,
            ],
            [
                'name' => 'Ozon · склад '.$warehouseExternalId,
                'type' => 'fbo',
            ],
        );

        $stock = Stock::query()->firstOrNew([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
        ]);

        $previous = (int) ($stock->quantity ?? 0);

        $stock->fill([
            'seller_id' => $product->seller_id,
            'quantity' => $quantity,
            'available_quantity' => $quantity,
            'source_updated_at' => now(),
        ])->save();

        if ($previous !== $quantity) {
            StockMovement::query()->create([
                'seller_id' => $product->seller_id,
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'type' => StockMovementType::Adjustment->value,
                'quantity' => $quantity - $previous,
                'source_document' => 'ozon-webhook:'.$event->id,
                'occurred_at' => now(),
                'meta' => [
                    'external_event_id' => $event->external_event_id,
                    'payload' => $event->payload,
                ],
            ]);
        }

        return [
            'status' => 'processed',
            'message' => sprintf('Остаток %s: %d → %d.', $product->external_sku ?? $product->name, $previous, $quantity),
        ];
    }

    /**
     * @return array{status: string, message?: string}
     */
    private function processPrice(MarketplaceWebhookEvent $event): array
    {
        $product = $this->findProduct($event);

        if (! $product) {
            throw new RuntimeException('Товар из price-события ещё не найден в БД.');
        }

        $price = $this->toKopecks(data_get($event->payload, 'price'));

        if ($price === null) {
            return ['status' => 'skipped', 'message' => 'В событии нет корректной цены.'];
        }

        $oldPrice = $this->toKopecks(data_get($event->payload, 'old_price'));

        $previousPrice = (int) $product->price;

        $product->fill([
            'price' => $price,
            'old_price' => $oldPrice ?? $product->old_price,
        ])->save();

        if ($previousPrice !== $price) {
            PriceHistory::query()->create([
                'seller_id' => $product->seller_id,
                'product_id' => $product->id,
                'price' => $price,
                'old_price' => $oldPrice,
                'source' => 'webhook',
                'recorded_at' => now(),
            ]);
        }

        return [
            'status' => 'processed',
            'message' => sprintf('Цена %s: %s ₽.', $product->external_sku ?? $product->name, number_format($price / 100, 2, ',', ' ')),
        ];
    }

    private function findProduct(MarketplaceWebhookEvent $event): ?Product
    {
        $sku = (string) (data_get($event->payload, 'sku')
            ?? data_get($event->payload, 'offer_id')
            ?? data_get($event->payload, 'product_id')
            ?? '');

        if ($sku === '') {
            return null;
        }

        $query = Product::withoutGlobalScopes()
            ->where('marketplace_account_id', $event->marketplace_account_id);

        return (clone $query)->where('external_sku', $sku)->first()
            ?? (clone $query)->where('external_product_id', $sku)->first()
            ?? (clone $query)->where('external_variant_id', $sku)->first();
    }

    /**
     * Ozon присылает цену в рублях, в базе храним копейки.
     */
    private function toKopecks(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $amount = (float) $value * 100;

        return $amount > 0 ? (int) round($amount) : null;
    }
}
