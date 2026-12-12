<?php

declare(strict_types=1);

namespace App\Enums;

enum BillingCycle: string
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Ежемесячно',
            self::Yearly => 'Ежегодно',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Monthly => 'gray',
            self::Yearly => 'success',
        };
    }
}
