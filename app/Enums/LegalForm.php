<?php

declare(strict_types=1);

namespace App\Enums;

enum LegalForm: string
{
    case Ip = 'ip';
    case Ooo = 'ooo';
    case SelfEmployed = 'self_employed';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Ip => 'ИП',
            self::Ooo => 'ООО',
            self::SelfEmployed => 'Самозанятый',
            self::Other => 'Другое',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Ip => 'info',
            self::Ooo => 'gray',
            self::SelfEmployed => 'success',
            self::Other => 'gray',
        };
    }
}
