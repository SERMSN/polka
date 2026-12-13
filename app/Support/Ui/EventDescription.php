<?php

declare(strict_types=1);

namespace App\Support\Ui;

use App\Models\MarketplaceWebhookEvent;

final class EventDescription
{
    public static function title(MarketplaceWebhookEvent $event): string
    {
        $payload = $event->payload ?? [];
        $sku = (string) ($payload['sku'] ?? '—');

        return match ($event->event_type) {
            'TYPE_PRODUCT_STOCK_UPDATED' => 'Остаток '.$sku.': '.self::quantity($payload['stock'] ?? null),
            'TYPE_PRODUCT_PRICE_UPDATED' => 'Цена '.$sku.': '.self::money($payload['old_price'] ?? null).' → '.self::money($payload['price'] ?? null),
            'order_status_changed' => 'Заказ '.((string) ($payload['posting_number'] ?? '—')).' · '.self::orderStatus($payload['status'] ?? null),
            default => 'Событие '.$event->event_type,
        };
    }

    public static function description(MarketplaceWebhookEvent $event): string
    {
        $payload = $event->payload ?? [];

        $parts = array_filter([
            $event->event_type,
            $payload['warehouse_id'] ?? null,
        ]);

        return implode(' · ', array_map(static fn ($part): string => (string) $part, $parts));
    }

    private static function quantity(mixed $value): string
    {
        return number_format((int) $value, 0, ',', ' ').' шт.';
    }

    private static function money(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $number = (float) $value;

        return number_format($number, $number === floor($number) ? 0 : 2, ',', ' ').' ₽';
    }

    private static function orderStatus(mixed $value): string
    {
        return match ((string) $value) {
            'delivered' => 'доставлен',
            'cancelled' => 'отменён',
            'shipped' => 'отправлен',
            'processing' => 'в сборке',
            'awaiting_deliver' => 'ждёт отправки',
            default => (string) ($value ?? 'статус изменён'),
        };
    }
}
