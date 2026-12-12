<?php

declare(strict_types=1);

namespace App\Enums;

enum MemberStatus: string
{
    case Active = 'active';
    case Invited = 'invited';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Активен',
            self::Invited => 'Приглашён',
            self::Suspended => 'Приостановлен',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Invited => 'info',
            self::Suspended => 'warning',
        };
    }
}
