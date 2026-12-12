<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AlertSeverity;
use App\Enums\AlertType;
use App\Enums\BillingCycle;
use App\Enums\DeliveryType;
use App\Enums\FinanceTransactionType;
use App\Enums\ImpersonationMode;
use App\Enums\MemberStatus;
use App\Enums\OrderStatus;
use App\Enums\PayoutStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerRole;
use App\Enums\SellerStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Alert;
use App\Models\ImpersonationLog;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceCategory;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Identity\Inn;
use App\Support\Identity\InnHasher;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class DemoSeeder extends Seeder
{
    private InnHasher $innHasher;

    /** @var array<string, array<string, int|float>> */
    private array $daily = [];

    /** @var array<int, array<string, array<string, int|float>>> */
    private array $accountDaily = [];

    /** @var array<int, array<string, array<string, int|float>>> */
    private array $productDaily = [];

    public function run(): void
    {
        if (Seller::query()->where('is_demo', true)->exists()) {
            $this->command?->warn('Демо-данные уже созданы, пропускаем.');

            return;
        }

        $this->innHasher = app(InnHasher::class);

        $plan = Plan::query()->where('code', 'growth')->firstOrFail();
        $ozon = Marketplace::query()->where('code', 'ozon')->firstOrFail();
        $wb = Marketplace::query()->where('code', 'wildberries')->firstOrFail();

        $seller = $this->createSeller(
            name: 'ИП Смирнов',
            legalName: 'ИП Смирнов Алексей Сергеевич',
            publicId: (string) config('polka.demo.seller_public_id'),
            plan: $plan,
        );

        $users = $this->createDemoUsers($seller);
        $accounts = $this->createAccounts($seller, $ozon, $wb);
        $categories = $this->createCategories($ozon, $wb);
        $products = $this->createProducts($seller, $accounts, $categories);

        $this->createOrders($seller, $accounts, $products);
        $this->createDailyMetrics($seller, $accounts, $products);
        $this->createStocks($seller, $products);
        $this->createFinance($seller, $accounts);
        $this->createAlerts($seller, $products);
        $this->createImpersonationLogs($seller, $users['owner']);

        $this->createSecondarySeller('ООО Ромашка', 'ooo', $plan, $ozon, $wb);
        $this->createSecondarySeller('ИП Кузнецова', 'ip', $plan, $ozon, $wb);

        $this->command?->info('Демо-данные созданы.');
    }

    private function createSeller(string $name, string $legalName, string $publicId, Plan $plan): Seller
    {
        [$inn, $hash, $last4] = $this->uniqueInn(false);

        $seller = Seller::query()->create([
            'public_id' => $publicId,
            'name' => $name,
            'legal_form' => 'ip',
            'legal_name' => $legalName,
            'inn' => $inn,
            'inn_hash' => $hash,
            'inn_last4' => $last4,
            'tax_system' => 'usn_6',
            'currency' => 'RUB',
            'timezone' => 'Europe/Moscow',
            'status' => SellerStatus::Active,
            'plan_id' => $plan->id,
            'trial_ends_at' => null,
            'onboarding_completed_at' => now(),
            'is_demo' => true,
            'settings' => ['drr_threshold' => 10, 'low_stock_days' => 7],
        ]);

        Subscription::query()->create([
            'seller_id' => $seller->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active,
            'billing_cycle' => BillingCycle::Monthly,
            'price' => $plan->price_monthly,
            'currency' => 'RUB',
            'starts_at' => now()->subDays(40),
            'ends_at' => now()->addDays(20),
            'trial_ends_at' => null,
        ]);

        return $seller;
    }

    /**
     * @return array{owner: User, analyst: User, accountant: User, demo: User}
     */
    private function createDemoUsers(Seller $seller): array
    {
        $password = config('polka.demo.owner_password') ?: 'ChangeMe!2026';

        $owner = User::query()->updateOrCreate(
            ['email' => 'owner@polka.test'],
            ['name' => 'Алексей Смирнов', 'password' => Hash::make($password), 'email_verified_at' => now(), 'last_seller_id' => $seller->id],
        );
        $analyst = User::query()->updateOrCreate(
            ['email' => 'analyst@polka.test'],
            ['name' => 'Анна Аналитик', 'password' => Hash::make($password), 'email_verified_at' => now(), 'last_seller_id' => $seller->id],
        );
        $accountant = User::query()->updateOrCreate(
            ['email' => 'accountant@polka.test'],
            ['name' => 'Ирина Бухгалтер', 'password' => Hash::make($password), 'email_verified_at' => now(), 'last_seller_id' => $seller->id],
        );
        $demo = User::query()->updateOrCreate(
            ['email' => 'demo@polka.test'],
            ['name' => 'Демо-гость', 'password' => Hash::make($password), 'email_verified_at' => now(), 'is_demo' => true, 'last_seller_id' => $seller->id],
        );

        $members = [
            [$owner, SellerRole::Owner],
            [$analyst, SellerRole::Analyst],
            [$accountant, SellerRole::Accountant],
            [$demo, SellerRole::Analyst],
        ];

        foreach ($members as [$user, $role]) {
            $seller->users()->syncWithoutDetaching([
                $user->id => [
                    'role' => $role->value,
                    'status' => MemberStatus::Active->value,
                    'last_accessed_at' => now(),
                ],
            ]);
        }

        return compact('owner', 'analyst', 'accountant', 'demo');
    }

    /**
     * @return array<string, MarketplaceAccount>
     */
    private function createAccounts(Seller $seller, Marketplace $ozon, Marketplace $wb): array
    {
        $accounts = [];

        foreach ([
            ['key' => 'ozon_main', 'marketplace' => $ozon, 'name' => 'Ozon · Основной', 'client' => 'ozon-main-18420399'],
            ['key' => 'ozon_premium', 'marketplace' => $ozon, 'name' => 'Ozon · Premium', 'client' => 'ozon-premium-21088715'],
            ['key' => 'wb_main', 'marketplace' => $wb, 'name' => 'WB · Основной', 'client' => 'wb-main-7731402'],
        ] as $data) {
            $accounts[$data['key']] = MarketplaceAccount::query()->create([
                'seller_id' => $seller->id,
                'marketplace_id' => $data['marketplace']->id,
                'name' => $data['name'],
                'external_client_id' => $data['client'],
                'credentials' => ['client_id' => $data['client'], 'api_key' => 'demo-key-'.$data['key']],
                'credential_last4' => 'demo',
                'status' => 'connected',
                'sync_status' => 'idle',
                'last_sync_at' => now()->subMinutes(2),
                'last_success_at' => now()->subMinutes(2),
            ]);
        }

        return $accounts;
    }

    /**
     * @return array<string, MarketplaceCategory>
     */
    private function createCategories(Marketplace $ozon, Marketplace $wb): array
    {
        $names = ['Дом и кухня', 'Товары для дачи', 'Электроника', 'Текстиль', 'Красота', 'Зоотовары'];
        $categories = [];

        foreach ([$ozon, $wb] as $marketplace) {
            foreach ($names as $index => $name) {
                $categories[$marketplace->code.'-'.$index] = MarketplaceCategory::query()->create([
                    'marketplace_id' => $marketplace->id,
                    'external_id' => $marketplace->code.'-cat-'.$index,
                    'name' => $name,
                    'path' => $name,
                ]);
            }
        }

        return $categories;
    }

    /**
     * @param  array<string, MarketplaceAccount>  $accounts
     * @param  array<string, MarketplaceCategory>  $categories
     * @return array<int, Product>
     */
    private function createProducts(Seller $seller, array $accounts, array $categories): array
    {
        $names = [
            'Термокружка 500 мл, чёрная',
            'Органайзер для кухни, 4 секции',
            'Светильник настенный',
            'Набор полотенец, 3 шт.',
            'Контейнер для хранения, 1,5 л',
            'Коврик для ванной, серый',
            'Набор салфеток, 6 шт.',
            'Ваза керамическая, белая',
            'Плед флисовый, 150×200',
            'Корзина для белья, серая',
        ];

        $accountsList = array_values($accounts);
        $marketplaceCategories = [];

        foreach ($categories as $key => $category) {
            $marketplaceCategories[explode('-', $key)[0]][] = $category;
        }

        $rows = [];
        $now = now();

        for ($i = 0; $i < 1_248; $i++) {
            /** @var MarketplaceAccount $account */
            $account = $accountsList[$i % count($accountsList)];
            $marketplace = $account->marketplace;
            $categoryList = $marketplaceCategories[$marketplace->code];
            $category = $categoryList[$i % count($categoryList)];

            if ($i < 4) {
                $name = $names[$i];
                $price = [107_500, 89_900, 129_900, 64_900][$i];
                $cost = [35_800, 31_000, 62_000, 24_000][$i];
                $commission = $marketplace->code === 'ozon' ? 15 : 19;
                $logistics = $marketplace->code === 'ozon' ? 8_000 : 9_500;
                $storage = $marketplace->code === 'ozon' ? 1_500 : 1_200;
                $sku = ['184-203-99', '77-314-02', '210-887-15', '65-902-41'][$i];
            } else {
                $name = $names[$i % count($names)].' · '.($i + 1);
                $price = random_int(19_900, 199_900);
                $cost = (int) round($price * random_int(38, 52) / 100);
                $commission = $marketplace->code === 'ozon' ? 15 : 19;
                $logistics = $marketplace->code === 'ozon' ? 8_000 : 9_500;
                $storage = $marketplace->code === 'ozon' ? 1_500 : 1_200;
                $sku = strtoupper(substr($marketplace->code, 0, 2)).'-'.($i + 1000).'-'.random_int(10, 99);
            }

            $rows[] = [
                'seller_id' => $seller->id,
                'marketplace_account_id' => $account->id,
                'marketplace_id' => $marketplace->id,
                'parent_product_id' => null,
                'category_id' => $category->id,
                'external_product_id' => (string) (900_000_000 + $i),
                'external_variant_id' => (string) (800_000_000 + $i),
                'external_sku' => $sku,
                'barcode' => '46'.str_pad((string) (10_000_000 + $i), 11, '0', STR_PAD_LEFT),
                'name' => $name,
                'brand' => 'Полка Home',
                'image_url' => null,
                'status' => $i < 120 ? ProductStatus::Active->value : ProductStatus::Archived->value,
                'price' => $price,
                'old_price' => null,
                'cost_price' => $cost,
                'commission_rate' => $commission,
                'logistics_cost' => $logistics,
                'storage_cost' => $storage,
                'tax_rate' => 6,
                'currency' => 'RUB',
                'card_quality_score' => random_int(55, 100),
                'attributes' => json_encode(['color' => 'neutral', 'season' => 'all'], JSON_UNESCAPED_UNICODE),
                'source_updated_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 250) as $chunk) {
            Product::query()->insert($chunk);
        }

        return Product::query()
            ->where('seller_id', $seller->id)
            ->orderBy('id')
            ->get()
            ->all();
    }

    /**
     * @param  array<string, MarketplaceAccount>  $accounts
     * @param  array<int, Product>  $products
     */
    private function createOrders(Seller $seller, array $accounts, array $products): void
    {
        $activeProducts = array_values(array_filter($products, static fn (Product $product): bool => $product->status === ProductStatus::Active));
        $productsByAccount = [];
        $productsByMarketplace = [];

        foreach ($activeProducts as $product) {
            $productsByAccount[$product->marketplace_account_id][] = $product;
            $productsByMarketplace[$product->marketplace_id][] = $product;
        }

        $accountIds = array_keys($accounts);
        $start = CarbonImmutable::today()->subDays(89);
        $sequence = 0;

        for ($day = 0; $day < 90; $day++) {
            $date = $start->addDays($day);
            $ordersToday = $date->isWeekend() ? random_int(120, 155) : random_int(95, 130);

            for ($n = 0; $n < $ordersToday; $n++) {
                $accountKey = $this->pickWeighted($accountIds, [45, 25, 30]);
                /** @var MarketplaceAccount $account */
                $account = $accounts[$accountKey];
                $pool = $productsByAccount[$account->id] ?? [];
                $itemCount = random_int(1, 100) <= 85 ? 1 : 2;
                $selected = [];

                for ($i = 0; $i < $itemCount; $i++) {
                    $selected[] = [
                        'product' => $pool[array_rand($pool)],
                        'quantity' => 1,
                    ];
                }

                $sequence++;
                $total = 0;
                $units = 0;

                foreach ($selected as $line) {
                    $total += $line['product']->price * $line['quantity'];
                    $units += $line['quantity'];
                }

                $status = $this->pickOrderStatus();
                $isReturn = in_array($status, [OrderStatus::Cancelled, OrderStatus::Returned], true);
                $commission = (int) round($total * ((float) ($selected[0]['product']->commission_rate) / 100));
                $logistics = $selected[0]['product']->logistics_cost;
                $prefix = $account->marketplace->code === 'ozon' ? 'OZ' : 'WB';
                $orderedAt = $date->setTime(random_int(8, 22), random_int(0, 59));

                $order = Order::query()->create([
                    'seller_id' => $seller->id,
                    'marketplace_account_id' => $account->id,
                    'marketplace_id' => $account->marketplace_id,
                    'external_order_id' => $prefix.'-'.$date->format('Ymd').'-'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
                    'order_number' => $prefix.'-'.$date->format('Ymd').'-'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
                    'status' => $status,
                    'delivery_type' => $account->marketplace->code === 'ozon' ? DeliveryType::Fbs : DeliveryType::Fbo,
                    'ordered_at' => $orderedAt,
                    'shipped_at' => $status === OrderStatus::Pending ? null : $orderedAt->addHours(4),
                    'delivered_at' => in_array($status, [OrderStatus::Delivered, OrderStatus::Returned], true) ? $orderedAt->addDays(2) : null,
                    'total_amount' => $total,
                    'commission_amount' => $commission,
                    'logistics_amount' => $logistics,
                    'buyer_region' => $this->randomRegion(),
                    'is_return' => $isReturn,
                    'return_reason' => $isReturn ? 'Не подошёл размер' : null,
                ]);

                $orderCost = 0;

                foreach ($selected as $line) {
                    $product = $line['product'];
                    $quantity = $line['quantity'];
                    $itemTotal = $product->price * $quantity;
                    $orderCost += (int) ($product->cost_price ?? 0) * $quantity;

                    DB::table('order_items')->insert([
                        'seller_id' => $seller->id,
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'external_sku' => $product->external_sku,
                        'quantity' => $quantity,
                        'unit_price' => $product->price,
                        'total_price' => $itemTotal,
                        'discount_amount' => 0,
                        'commission_amount' => (int) round($itemTotal * ((float) $product->commission_rate / 100)),
                        'status' => $status->value,
                        'created_at' => $orderedAt,
                        'updated_at' => $orderedAt,
                    ]);

                    $productKey = $product->id;
                    $dateKey = $date->toDateString();
                    $this->productDaily[$productKey][$dateKey] ??= $this->emptyMetrics();
                    $this->productDaily[$productKey][$dateKey]['revenue'] += $itemTotal;
                    $this->productDaily[$productKey][$dateKey]['orders_count']++;
                    $this->productDaily[$productKey][$dateKey]['units_sold'] += $quantity;
                    $this->productDaily[$productKey][$dateKey]['units_returned'] += $isReturn ? $quantity : 0;
                    $this->productDaily[$productKey][$dateKey]['commission_amount'] += (int) round($itemTotal * ((float) $product->commission_rate / 100));
                    $this->productDaily[$productKey][$dateKey]['logistics_amount'] += $logistics;
                    $this->productDaily[$productKey][$dateKey]['cost'] += (int) ($product->cost_price ?? 0) * $quantity;
                }

                $dateKey = $date->toDateString();
                $this->daily[$dateKey] ??= $this->emptyMetrics();
                $this->daily[$dateKey]['revenue'] += $total;
                $this->daily[$dateKey]['orders_count']++;
                $this->daily[$dateKey]['units_sold'] += $units;
                $this->daily[$dateKey]['units_returned'] += $isReturn ? $units : 0;
                $this->daily[$dateKey]['commission_amount'] += $commission;
                $this->daily[$dateKey]['logistics_amount'] += $logistics;
                $this->daily[$dateKey]['cost'] += $orderCost;

                $this->accountDaily[$account->id][$dateKey] ??= $this->emptyMetrics();
                $this->accountDaily[$account->id][$dateKey]['revenue'] += $total;
                $this->accountDaily[$account->id][$dateKey]['orders_count']++;
                $this->accountDaily[$account->id][$dateKey]['units_sold'] += $units;
                $this->accountDaily[$account->id][$dateKey]['units_returned'] += $isReturn ? $units : 0;
                $this->accountDaily[$account->id][$dateKey]['commission_amount'] += $commission;
                $this->accountDaily[$account->id][$dateKey]['logistics_amount'] += $logistics;
                $this->accountDaily[$account->id][$dateKey]['cost'] += $orderCost;
            }
        }
    }

    /**
     * @param  array<string, MarketplaceAccount>  $accounts
     * @param  array<int, Product>  $products
     */
    private function createDailyMetrics(Seller $seller, array $accounts, array $products): void
    {
        $now = now();
        $sellerRows = [];
        $accountRows = [];
        $productRows = [];

        foreach ($this->daily as $date => $metrics) {
            $sellerRows[] = $this->metricRow($seller->id, $date, $metrics, $now);
        }

        foreach ($this->accountDaily as $accountId => $days) {
            foreach ($days as $date => $metrics) {
                $row = $this->metricRow($seller->id, $date, $metrics, $now);
                $row['marketplace_account_id'] = $accountId;
                $accountRows[] = $row;
            }
        }

        foreach ($this->productDaily as $productId => $days) {
            foreach ($days as $date => $metrics) {
                $row = $this->metricRow($seller->id, $date, $metrics, $now);
                $row['product_id'] = $productId;
                $row['stock_days'] = random_int(14, 55);
                $productRows[] = $row;
            }
        }

        foreach (array_chunk($sellerRows, 200) as $chunk) {
            DB::table('daily_seller_metrics')->insert($chunk);
        }

        foreach (array_chunk($accountRows, 300) as $chunk) {
            DB::table('daily_account_metrics')->insert($chunk);
        }

        foreach (array_chunk($productRows, 500) as $chunk) {
            DB::table('daily_product_metrics')->insert($chunk);
        }
    }

    /**
     * @param  array<string, int|float>  $metrics
     * @return array<string, mixed>
     */
    private function metricRow(int $sellerId, string $date, array $metrics, mixed $now): array
    {
        $revenue = (int) $metrics['revenue'];
        $orders = (int) $metrics['orders_count'];
        $units = (int) $metrics['units_sold'];
        $returned = (int) $metrics['units_returned'];
        $commission = (int) $metrics['commission_amount'];
        $logistics = (int) $metrics['logistics_amount'];
        $storage = (int) round($revenue * 0.01);
        $ads = (int) round($revenue * 0.074);
        $tax = (int) round($revenue * 0.06);
        $cost = (int) $metrics['cost'];
        $profit = $revenue - $commission - $logistics - $storage - $ads - $tax - $cost;

        return [
            'seller_id' => $sellerId,
            'date' => $date,
            'revenue' => $revenue,
            'orders_count' => $orders,
            'units_sold' => $units,
            'units_returned' => $returned,
            'avg_order_value' => $orders > 0 ? intdiv($revenue, $orders) : 0,
            'commission_amount' => $commission,
            'logistics_amount' => $logistics,
            'storage_amount' => $storage,
            'ads_spend' => $ads,
            'tax_amount' => $tax,
            'net_profit' => $profit,
            'buyout_rate' => $units > 0 ? round(($units - $returned) / $units * 100, 2) : 0,
            'drr' => $revenue > 0 ? round($ads / $revenue * 100, 2) : 0,
            'margin' => $revenue > 0 ? round($profit / $revenue * 100, 2) : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /**
     * @param  array<int, Product>  $products
     */
    private function createStocks(Seller $seller, array $products): void
    {
        $ozon = Marketplace::query()->where('code', 'ozon')->firstOrFail();
        $wb = Marketplace::query()->where('code', 'wildberries')->firstOrFail();

        $warehouses = [
            'ozon' => Warehouse::query()->create([
                'seller_id' => $seller->id,
                'marketplace_id' => $ozon->id,
                'external_id' => 'ozon-fbo-moscow',
                'name' => 'Ozon · Хоругвино',
                'city' => 'Москва',
                'type' => 'fbo',
            ]),
            'wildberries' => Warehouse::query()->create([
                'seller_id' => $seller->id,
                'marketplace_id' => $wb->id,
                'external_id' => 'wb-fbo-koledino',
                'name' => 'WB · Коледино',
                'city' => 'Московская область',
                'type' => 'fbo',
            ]),
        ];

        $active = array_filter($products, static fn (Product $product): bool => $product->status === ProductStatus::Active);
        $index = 0;

        foreach ($active as $product) {
            $warehouse = $warehouses[$product->marketplace->code] ?? $warehouses['ozon'];
            $stock = $index < 6 ? random_int(8, 40) : random_int(80, 600);
            $avgSales = random_int(2, 18);
            $days = round($stock / max($avgSales, 0.5), 2);

            Stock::query()->create([
                'seller_id' => $seller->id,
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'quantity' => $stock + random_int(0, 30),
                'reserved_quantity' => random_int(0, 10),
                'in_transit_quantity' => $index % 5 === 0 ? random_int(20, 80) : 0,
                'available_quantity' => $stock,
                'avg_daily_sales' => $avgSales,
                'days_of_stock' => $days,
                'source_updated_at' => now()->subMinutes(5),
            ]);

            $index++;
        }
    }

    /**
     * @param  array<string, MarketplaceAccount>  $accounts
     */
    private function createFinance(Seller $seller, array $accounts): void
    {
        $now = now();
        $rows = [];

        foreach ($this->accountDaily as $accountId => $days) {
            foreach ($days as $date => $metrics) {
                $revenue = (int) $metrics['revenue'];
                $commission = (int) $metrics['commission_amount'];
                $logistics = (int) $metrics['logistics_amount'];
                $prefix = 'demo-fin-'.$accountId.'-'.$date;

                $rows[] = [
                    'seller_id' => $seller->id,
                    'marketplace_account_id' => $accountId,
                    'external_id' => $prefix.'-sale',
                    'type' => FinanceTransactionType::Sale->value,
                    'amount' => $revenue,
                    'currency' => 'RUB',
                    'occurred_at' => $date.' 12:00:00',
                    'period_start' => $date,
                    'period_end' => $date,
                    'document_number' => 'REAL-'.$date,
                    'description' => 'Отчёт о реализации',
                    'raw_payload' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $rows[] = [
                    'seller_id' => $seller->id,
                    'marketplace_account_id' => $accountId,
                    'external_id' => $prefix.'-commission',
                    'type' => FinanceTransactionType::Commission->value,
                    'amount' => -$commission,
                    'currency' => 'RUB',
                    'occurred_at' => $date.' 12:00:00',
                    'period_start' => $date,
                    'period_end' => $date,
                    'document_number' => 'COM-'.$date,
                    'description' => 'Вознаграждение маркетплейса',
                    'raw_payload' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $rows[] = [
                    'seller_id' => $seller->id,
                    'marketplace_account_id' => $accountId,
                    'external_id' => $prefix.'-logistics',
                    'type' => FinanceTransactionType::Logistics->value,
                    'amount' => -$logistics,
                    'currency' => 'RUB',
                    'occurred_at' => $date.' 12:00:00',
                    'period_start' => $date,
                    'period_end' => $date,
                    'document_number' => 'LOG-'.$date,
                    'description' => 'Логистика и обработка',
                    'raw_payload' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $rows[] = [
                    'seller_id' => $seller->id,
                    'marketplace_account_id' => $accountId,
                    'external_id' => $prefix.'-storage',
                    'type' => FinanceTransactionType::Storage->value,
                    'amount' => -(int) round($revenue * 0.01),
                    'currency' => 'RUB',
                    'occurred_at' => $date.' 12:00:00',
                    'period_start' => $date,
                    'period_end' => $date,
                    'document_number' => 'STO-'.$date,
                    'description' => 'Хранение на складе',
                    'raw_payload' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('finance_transactions')->insert($chunk);
        }

        foreach ($accounts as $account) {
            for ($i = 1; $i <= 2; $i++) {
                Payout::query()->create([
                    'seller_id' => $seller->id,
                    'marketplace_account_id' => $account->id,
                    'external_id' => 'payout-'.$account->id.'-'.$i,
                    'amount' => random_int(500_000, 3_000_000),
                    'currency' => 'RUB',
                    'status' => PayoutStatus::Paid,
                    'paid_at' => now()->subDays($i * 15),
                    'period_start' => now()->subDays($i * 30)->startOfMonth()->toDateString(),
                    'period_end' => now()->subDays($i * 30)->endOfMonth()->toDateString(),
                ]);
            }
        }
    }

    /**
     * @param  array<int, Product>  $products
     */
    private function createAlerts(Seller $seller, array $products): void
    {
        $active = array_values(array_filter($products, static fn (Product $product): bool => $product->status === ProductStatus::Active));
        $alerts = [
            [AlertType::StockLow, AlertSeverity::Critical, 'Термокружка 500 мл — хватит на 6 дней', 'При текущем темпе продаж SKU уйдёт в ноль 6 декабря. Пора создать поставку.', 0],
            [AlertType::StockLow, AlertSeverity::Warning, 'Органайзер для кухни — хватит на 11 дней', 'Остаток подходит к концу, спрос растёт.', 1],
            [AlertType::AdDrr, AlertSeverity::Warning, 'Кампания «Поиск-авто»: ДРР 31%', 'Выше порога 25%. За неделю кампания съела 48 200 ₽ маржи.', null],
            [AlertType::ReviewUnanswered, AlertSeverity::Info, '12 новых отзывов без ответа', 'Средняя оценка 4,6. Два отзыва — 1–2 звезды.', null],
            [AlertType::SyncError, AlertSeverity::Critical, 'Ozon · Premium: ошибка синхронизации', 'Последний sync завершился ошибкой 429. Повторим автоматически.', null],
            [AlertType::PriceDrop, AlertSeverity::Warning, 'Светильник настенный подешевел на 8%', 'Конкурент снизил цену. Проверьте маржу.', 2],
            [AlertType::StockLow, AlertSeverity::Warning, 'Набор полотенец — хватит на 14 дней', 'Рекомендуем поставить ещё 300 шт.', 3],
            [AlertType::AdDrr, AlertSeverity::Info, 'Кампания «Трафареты»: ДРР 12%', 'В пределах порога, но можно оптимизировать.', null],
            [AlertType::ReviewUnanswered, AlertSeverity::Info, '3 вопроса без ответа', 'Ответьте на вопросы о размерах.', null],
            [AlertType::PriceDrop, AlertSeverity::Info, 'Термокружка: цена стабильна', 'Изменений за 7 дней нет.', 0],
            [AlertType::StockLow, AlertSeverity::Critical, 'Светильник настенный — 9 дней', 'Остаток ниже страхового запаса.', 2],
            [AlertType::AdDrr, AlertSeverity::Warning, 'Кампания «Авто-2»: ДРР 18%', 'Порог 15%. Снизьте ставку.', null],
        ];

        foreach ($alerts as [$type, $severity, $title, $description, $productIndex]) {
            Alert::query()->create([
                'seller_id' => $seller->id,
                'type' => $type,
                'severity' => $severity,
                'title' => $title,
                'description' => $description,
                'entity_type' => $productIndex !== null ? Product::class : null,
                'entity_id' => $productIndex !== null ? ($active[$productIndex]->id ?? null) : null,
                'action_url' => '/seller/'.$seller->public_id.'/stocks',
                'is_read' => false,
            ]);
        }
    }

    private function createImpersonationLogs(Seller $seller, User $owner): void
    {
        $admin = User::query()->where('email', 'admin@polka.test')->first();

        if (! $admin) {
            return;
        }

        for ($i = 0; $i < 3; $i++) {
            ImpersonationLog::query()->create([
                'impersonator_id' => $admin->id,
                'target_user_id' => $owner->id,
                'seller_id' => $seller->id,
                'mode' => ImpersonationMode::ReadOnly,
                'reason' => 'Проверка обращения в поддержку',
                'ip' => '127.0.0.1',
                'user_agent' => 'Demo Seeder',
                'started_at' => now()->subDays($i + 1)->subMinutes(30),
                'ended_at' => now()->subDays($i + 1)->subMinutes(25),
            ]);
        }
    }

    private function createSecondarySeller(string $name, string $legalForm, Plan $plan, Marketplace $ozon, Marketplace $wb): void
    {
        [$inn, $hash, $last4] = $this->uniqueInn($legalForm === 'ooo');

        $seller = Seller::query()->create([
            'name' => $name,
            'legal_form' => $legalForm,
            'legal_name' => $name,
            'inn' => $inn,
            'inn_hash' => $hash,
            'inn_last4' => $last4,
            'tax_system' => 'usn_6',
            'status' => SellerStatus::Active,
            'plan_id' => $plan->id,
            'is_demo' => true,
        ]);

        $owner = User::query()->create([
            'name' => 'Владелец '.$name,
            'email' => 'owner-'.$seller->id.'@polka.test',
            'password' => Hash::make(config('polka.demo.owner_password') ?: 'ChangeMe!2026'),
            'email_verified_at' => now(),
            'last_seller_id' => $seller->id,
        ]);

        $seller->users()->attach($owner->id, [
            'role' => SellerRole::Owner->value,
            'status' => MemberStatus::Active->value,
        ]);

        Subscription::query()->create([
            'seller_id' => $seller->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Trialing,
            'billing_cycle' => BillingCycle::Monthly,
            'price' => 0,
            'currency' => 'RUB',
            'starts_at' => now(),
            'trial_ends_at' => now()->addDays(14),
        ]);

        foreach ([$ozon, $wb] as $marketplace) {
            MarketplaceAccount::query()->create([
                'seller_id' => $seller->id,
                'marketplace_id' => $marketplace->id,
                'name' => $marketplace->name.' · Основной',
                'external_client_id' => 'demo-'.$seller->id.'-'.$marketplace->code,
                'credentials' => ['client_id' => 'demo', 'api_key' => 'demo'],
                'credential_last4' => 'demo',
                'status' => 'connected',
            ]);
        }
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function uniqueInn(bool $legalEntity): array
    {
        do {
            $inn = Inn::generate($legalEntity);
            $hash = $this->innHasher->hash($inn->value);
        } while (Seller::query()->where('inn_hash', $hash)->exists());

        return [$inn->value, $hash, $inn->last4()];
    }

    /**
     * @return array<string, int|float>
     */
    private function emptyMetrics(): array
    {
        return [
            'revenue' => 0,
            'orders_count' => 0,
            'units_sold' => 0,
            'units_returned' => 0,
            'commission_amount' => 0,
            'logistics_amount' => 0,
            'cost' => 0,
        ];
    }

    /**
     * @param  list<string>  $keys
     * @param  list<int>  $weights
     */
    private function pickWeighted(array $keys, array $weights): string
    {
        $total = array_sum($weights);
        $roll = random_int(1, $total);

        foreach ($keys as $index => $key) {
            $roll -= $weights[$index];

            if ($roll <= 0) {
                return $key;
            }
        }

        return $keys[array_key_last($keys)];
    }

    private function pickOrderStatus(): OrderStatus
    {
        $roll = random_int(1, 100);

        return match (true) {
            $roll <= 85 => OrderStatus::Delivered,
            $roll <= 92 => OrderStatus::Shipped,
            $roll <= 96 => OrderStatus::Assembled,
            $roll <= 98 => OrderStatus::Pending,
            default => OrderStatus::Returned,
        };
    }

    private function randomRegion(): string
    {
        return ['Москва', 'Санкт-Петербург', 'Казань', 'Новосибирск', 'Екатеринбург', 'Краснодар', 'Ростов-на-Дону'][random_int(0, 6)];
    }
}
