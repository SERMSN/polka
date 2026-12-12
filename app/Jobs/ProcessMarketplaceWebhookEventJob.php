<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\MarketplaceWebhookEvent;
use App\Models\Order;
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

        if (! str_contains($type, 'order')) {
            return ['status' => 'skipped', 'message' => 'Тип события пока не обрабатывается.'];
        }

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
}
