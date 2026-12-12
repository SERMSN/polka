<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\MarketplaceAccount;
use App\Services\Marketplace\SyncMarketplaceAccount;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class SyncMarketplaceAccountJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60, 180];

    public function __construct(
        public readonly int $accountId,
    ) {}

    public function handle(SyncMarketplaceAccount $sync): void
    {
        $account = MarketplaceAccount::withoutGlobalScopes()->findOrFail($this->accountId);

        $sync->run($account);
    }
}
