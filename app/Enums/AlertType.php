<?php

declare(strict_types=1);

namespace App\Enums;

enum AlertType: string
{
    case StockLow = 'stock_low';
    case AdDrr = 'ad_drr';
    case ReviewUnanswered = 'review_unanswered';
    case PriceDrop = 'price_drop';
    case SyncError = 'sync_error';

    public function label(): string
    {
        return match ($this) {
            self::StockLow => 'Низкий остаток',
            self::AdDrr => 'Высокий ДРР',
            self::ReviewUnanswered => 'Отзывы без ответа',
            self::PriceDrop => 'Падение цены',
            self::SyncError => 'Ошибка синхронизации',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::StockLow => 'danger',
            self::AdDrr => 'warning',
            self::ReviewUnanswered => 'info',
            self::PriceDrop => 'warning',
            self::SyncError => 'danger',
        };
    }
}
