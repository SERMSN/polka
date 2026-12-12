<?php

declare(strict_types=1);

namespace App\Enums;

enum SellerRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Manager = 'manager';
    case Analyst = 'analyst';
    case Accountant = 'accountant';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Владелец',
            self::Admin => 'Администратор',
            self::Manager => 'Менеджер',
            self::Analyst => 'Аналитик',
            self::Accountant => 'Бухгалтер',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Owner => 'primary',
            self::Admin => 'info',
            self::Manager => 'success',
            self::Analyst => 'gray',
            self::Accountant => 'warning',
        };
    }

    public function canManageCatalog(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Manager], true);
    }

    public function canManageTeam(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function canManageBilling(): bool
    {
        return $this === self::Owner;
    }

    public function canViewFinance(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Analyst, self::Accountant], true);
    }
}
