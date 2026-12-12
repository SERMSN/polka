<?php

declare(strict_types=1);

namespace App\Enums;

enum ProductStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
    case Blocked = 'blocked';
    case OutOfStock = 'out_of_stock';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Активен',
            self::Archived => 'В архиве',
            self::Blocked => 'Заблокирован',
            self::OutOfStock => 'Нет в наличии',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Archived => 'gray',
            self::Blocked => 'danger',
            self::OutOfStock => 'warning',
        };
    }
}
