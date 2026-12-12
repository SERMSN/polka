<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\MarketplaceAccount;
use App\Services\Marketplace\ReconcileMarketplaceAccount as Reconcile;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

final class ReconcileMarketplaceAccount extends Command
{
    protected $signature = 'marketplace:reconcile
        {account : ID кабинета}
        {--from= : Начало периода, YYYY-MM-DD}
        {--to= : Конец периода, YYYY-MM-DD}';

    protected $description = 'Сверить данные кабинета с текущим snapshot Ozon';

    public function handle(Reconcile $reconcile): int
    {
        $account = MarketplaceAccount::withoutGlobalScopes()->find($this->argument('account'));

        if (! $account) {
            $this->error('Кабинет не найден.');

            return self::FAILURE;
        }

        $to = $this->option('to') ? CarbonImmutable::parse((string) $this->option('to')) : CarbonImmutable::now();
        $from = $this->option('from') ? CarbonImmutable::parse((string) $this->option('from')) : $to->subDays(90);

        try {
            $record = $reconcile->run($account, $from, $to);

            $this->info(sprintf(
                '%s: %s — товары %d/%d, заказы %d/%d, финансы %d/%d',
                $account->name,
                $record->status,
                $record->stats['products']['actual'] ?? 0,
                $record->stats['products']['expected'] ?? 0,
                $record->stats['orders']['actual'] ?? 0,
                $record->stats['orders']['expected'] ?? 0,
                $record->stats['finance']['actual'] ?? 0,
                $record->stats['finance']['expected'] ?? 0,
            ));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
