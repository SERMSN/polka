<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Seller;
use App\Services\Alerts\GenerateAlerts;
use Illuminate\Console\Command;

final class GenerateAlertsCommand extends Command
{
    protected $signature = 'alerts:generate {--seller= : ID конкретного кабинета}';

    protected $description = 'Сгенерировать алерты по остаткам, синхронизации, рекламе, отзывам и ценам';

    public function handle(GenerateAlerts $generator): int
    {
        $sellers = Seller::query()
            ->where('status', 'active')
            ->when($this->option('seller'), fn ($query, $id) => $query->whereKey($id))
            ->get();

        if ($sellers->isEmpty()) {
            $this->info('Нет активных кабинетов.');

            return self::SUCCESS;
        }

        foreach ($sellers as $seller) {
            $result = $generator->forSeller($seller);

            $this->info(sprintf(
                '%s: создано %d, обновлено %d, закрыто %d',
                $seller->name,
                $result['created'],
                $result['updated'],
                $result['resolved'],
            ));
        }

        return self::SUCCESS;
    }
}
