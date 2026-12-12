<?php

declare(strict_types=1);

namespace App\Enums;

enum ImpersonationMode: string
{
    case ReadOnly = 'read_only';
    case Write = 'write';

    public function label(): string
    {
        return match ($this) {
            self::ReadOnly => 'Только чтение',
            self::Write => 'Запись',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ReadOnly => 'info',
            self::Write => 'danger',
        };
    }
}
