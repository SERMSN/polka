<?php

declare(strict_types=1);

namespace App\Enums;

enum DeliveryType: string
{
    case Fbo = 'fbo';
    case Fbs = 'fbs';
    case Dbs = 'dbs';
    case Rfbs = 'rfbs';

    public function label(): string
    {
        return match ($this) {
            self::Fbo => 'FBO',
            self::Fbs => 'FBS',
            self::Dbs => 'DBS',
            self::Rfbs => 'realFBS',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Fbo => 'gray',
            self::Fbs => 'info',
            self::Dbs => 'warning',
            self::Rfbs => 'gray',
        };
    }
}
