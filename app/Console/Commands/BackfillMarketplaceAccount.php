<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\MarketplaceAccount;
use App\Services\Marketplace\SyncMarketplaceAccount;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

final class BackfillMarketplaceAccount extends Command
{
    protected $signature = 'marketplace:backfill
        {account : ID кабинета}
        {--from= : Начало периода, YYYY-MM-DD}
        {--to= : Конец периода, YYYY-MM-DD}';

    protected $description = 'Загрузить исторический период fake-кабинета';

    public function handle(SyncMarketplaceAccount $sync): int
    {
        $account = MarketplaceAccount::withoutGlobalScopes()->find($this->argument('account'));

        if (! $account) {
            $this->error('Кабинет не найден.');

            return self::FAILURE;
        }

        try {
            $to = $this->option('to')
                ? CarbonImmutable::parse((string) $this->option('to'))
                : CarbonImmutable::now();
            $from = $this->option('from')
                ? CarbonImmutable::parse((string) $this->option('from'))
                : $to->subDays(90);

            $run = $sync->run($account, $from, $to);

            $this->info(sprintf(
                '%s: %s, %s — товары %d, заказы %d, финансы %d',
                $account->name,
                $run->stats['from'] ?? $from->toDateString(),
                $run->stats['to'] ?? $to->toDateString(),
                $run->stats['products'] ?? 0,
                $run->stats['orders'] ?? 0,
                $run->stats['finance'] ?? 0,
            ));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
