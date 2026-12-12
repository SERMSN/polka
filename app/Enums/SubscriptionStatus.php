<?php

declare(strict_types=1);

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Trialing => 'Пробный период',
            self::Active => 'Активна',
            self::PastDue => 'Просрочена',
            self::Cancelled => 'Отменена',
            self::Expired => 'Истекла',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Trialing => 'info',
            self::Active => 'success',
            self::PastDue => 'warning',
            self::Cancelled => 'danger',
            self::Expired => 'gray',
        };
    }
}
