<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AccessLog;
use App\Models\PlatformError;
use Illuminate\Console\Command;

final class PruneMonitoringCommand extends Command
{
    protected $signature = 'monitoring:prune {--days=30 : Хранить журнал доступа, дней} {--error-days=90 : Хранить решённые ошибки, дней}';

    protected $description = 'Чистит старый журнал доступа и решённые ошибки';

    public function handle(): int
    {
        $logs = AccessLog::query()
            ->where('created_at', '<', now()->subDays((int) $this->option('days')))
            ->delete();

        $errors = PlatformError::query()
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<', now()->subDays((int) $this->option('error-days')))
            ->delete();

        $this->info("Удалено: журнал доступа — {$logs}, решённые ошибки — {$errors}");

        return self::SUCCESS;
    }
}
