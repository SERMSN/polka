<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Assembled = 'assembled';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ожидает сборки',
            self::Assembled => 'Собран',
            self::Shipped => 'Отправлен',
            self::Delivered => 'Доставлен',
            self::Cancelled => 'Отменён',
            self::Returned => 'Возврат',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Assembled => 'info',
            self::Shipped => 'info',
            self::Delivered => 'success',
            self::Cancelled => 'gray',
            self::Returned => 'danger',
        };
    }
}
