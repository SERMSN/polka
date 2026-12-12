<?php

declare(strict_types=1);

namespace App\Enums;

enum StockMovementType: string
{
    case Inbound = 'inbound';
    case Outbound = 'outbound';
    case Return = 'return';
    case Adjustment = 'adjustment';
    case Writeoff = 'writeoff';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Inbound => 'Поставка',
            self::Outbound => 'Продажа',
            self::Return => 'Возврат',
            self::Adjustment => 'Корректировка',
            self::Writeoff => 'Списание',
            self::Transfer => 'Перемещение',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Inbound => 'success',
            self::Outbound => 'info',
            self::Return => 'warning',
            self::Adjustment => 'gray',
            self::Writeoff => 'danger',
            self::Transfer => 'gray',
        };
    }
}
