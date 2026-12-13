<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use App\Support\Export\XlsxWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

final class SmallFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_xlsx_writer_builds_valid_workbook(): void
    {
        $binary = XlsxWriter::fromRows(
            ['Заказ', 'Сумма'],
            [[1, '1 000'], [2, '2 000']],
            'Заказы',
        );

        $this->assertStringStartsWith('PK', $binary);

        $path = (string) tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);

        $workbook = (string) $zip->getFromName('xl/workbook.xml');
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');

        $this->assertStringContainsString('Заказы', $workbook);
        $this->assertStringContainsString('Заказ', $sheet);
        $this->assertSame(3, substr_count($sheet, '<row '));

        $zip->close();
        @unlink($path);
    }

    public function test_reports_export_supports_xlsx(): void
    {
        [$user, $seller, $account] = $this->tenant();

        Order::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'marketplace_id' => $account->marketplace_id,
            'ordered_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/reports/export?type=orders&format=xlsx&period=30');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_webhook_page_and_wb_connect_action_are_available(): void
    {
        [$user, $seller] = $this->tenant();

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/webhooks')
            ->assertOk()
            ->assertSee('Webhook-события');

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/marketplace-accounts')
            ->assertOk()
            ->assertSee('Подключить WB (fake)');
    }

    /**
     * @return array{User, Seller, MarketplaceAccount}
     */
    private function tenant(): array
    {
        $user = User::factory()->create();
        $seller = Seller::factory()->create(['status' => 'active']);

        $seller->users()->attach($user, [
            'role' => SellerRole::Owner->value,
            'status' => MemberStatus::Active->value,
        ]);
        $user->update(['last_seller_id' => $seller->id]);

        $marketplace = Marketplace::query()->firstOrCreate(
            ['code' => 'ozon'],
            ['name' => 'Ozon', 'is_active' => true, 'capabilities' => ['products' => true]],
        );

        $account = MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => 'small-client-'.uniqid(),
            'environment' => 'fake',
        ]);

        return [$user, $seller, $account];
    }
}
