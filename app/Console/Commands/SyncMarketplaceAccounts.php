<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\MarketplaceAccount;
use App\Services\Marketplace\SyncMarketplaceAccount;
use Illuminate\Console\Command;
use Throwable;

final class SyncMarketplaceAccounts extends Command
{
    protected $signature = 'marketplace:sync {--account= : ID конкретного кабинета}';

    protected $description = 'Синхронизировать подключённые fake-кабинеты маркетплейсов';

    public function handle(SyncMarketplaceAccount $sync): int
    {
        $accounts = MarketplaceAccount::withoutGlobalScopes()
            ->where('status', 'connected')
            ->where('environment', 'fake')
            ->whereHas('marketplace', fn ($query) => $query->whereIn('code', ['ozon', 'wildberries']))
            ->when($this->option('account'), fn ($query, $id) => $query->whereKey($id))
            ->get();

        if ($accounts->isEmpty()) {
            $this->info('Нет кабинетов для синхронизации.');

            return self::SUCCESS;
        }

        foreach ($accounts as $account) {
            try {
                $run = $sync->run($account);
                $this->info(sprintf(
                    '%s: %s (товары: %d, заказы: %d, финансы: %d)',
                    $account->name,
                    $run->status->value,
                    $run->stats['products'] ?? 0,
                    $run->stats['orders'] ?? 0,
                    $run->stats['finance'] ?? 0,
                ));
            } catch (Throwable $exception) {
                $this->error($account->name.': '.$exception->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
