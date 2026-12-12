<?php

declare(strict_types=1);

namespace App\Enums;

enum SyncStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Success = 'success';
    case Partial = 'partial';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'В очереди',
            self::Running => 'Выполняется',
            self::Success => 'Успешно',
            self::Partial => 'Частично',
            self::Failed => 'Ошибка',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Queued => 'gray',
            self::Running => 'info',
            self::Success => 'success',
            self::Partial => 'warning',
            self::Failed => 'danger',
        };
    }
}
