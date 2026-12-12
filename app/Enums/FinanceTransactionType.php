<?php

declare(strict_types=1);

namespace App\Enums;

enum FinanceTransactionType: string
{
    case Sale = 'sale';
    case Commission = 'commission';
    case Logistics = 'logistics';
    case Storage = 'storage';
    case Refund = 'refund';
    case Penalty = 'penalty';
    case Payout = 'payout';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Продажа',
            self::Commission => 'Комиссия',
            self::Logistics => 'Логистика',
            self::Storage => 'Хранение',
            self::Refund => 'Возврат',
            self::Penalty => 'Штраф',
            self::Payout => 'Выплата',
            self::Adjustment => 'Корректировка',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Sale => 'success',
            self::Commission => 'warning',
            self::Logistics => 'info',
            self::Storage => 'gray',
            self::Refund => 'danger',
            self::Penalty => 'danger',
            self::Payout => 'success',
            self::Adjustment => 'gray',
        };
    }
}
