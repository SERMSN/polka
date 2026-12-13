<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceCategory;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\Catalog\CardQuality;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProductCardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_card_gets_full_score_and_no_hints(): void
    {
        [$seller] = $this->tenant();
        $account = $seller->accounts()->first();

        $category = MarketplaceCategory::factory()->create([
            'marketplace_id' => $account->marketplace_id,
            'external_id' => 'cat-complete',
            'name' => 'Дом и кухня',
        ]);

        $product = $this->product($seller, [
            'category_id' => $category->id,
            'name' => 'Термокружка 500 мл, чёрная, с крышкой',
            'brand' => 'Полка Home',
            'image_url' => 'https://example.com/cup.jpg',
            'barcode' => '4600000000012',
            'card_quality_score' => 90,
            'attributes' => ['color' => 'чёрный', 'volume' => '500 мл', 'material' => 'сталь'],
            'price' => 1_075_00,
            'cost_price' => 358_00,
        ]);

        $quality = app(CardQuality::class)->for($product);

        $this->assertSame(100, $quality['percent']);
        $this->assertSame([], $quality['hints']);
        $this->assertSame('good', $quality['status']);
        $this->assertGreaterThanOrEqual(80, $quality['rating']);
    }

    public function test_incomplete_card_lists_missing_fields_and_hints(): void
    {
        [$seller] = $this->tenant();

        $product = $this->product($seller, [
            'name' => 'Кружка',
            'brand' => null,
            'image_url' => null,
            'barcode' => null,
            'category_id' => null,
            'card_quality_score' => 45,
            'attributes' => [],
            'cost_price' => null,
        ]);

        $quality = app(CardQuality::class)->for($product);

        $failed = collect($quality['checks'])->where('ok', false)->pluck('key')->all();

        $this->assertSame(['name', 'brand', 'image', 'barcode', 'category', 'attributes', 'cost'], $failed);
        $this->assertContains('Нет главного изображения.', $quality['hints']);
        $this->assertSame('bad', $quality['status']);
        $this->assertLessThan(55, $quality['rating']);
    }

    public function test_cards_page_renders_quality_columns(): void
    {
        [$seller, $user] = $this->tenant();

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/product-cards')
            ->assertOk()
            ->assertSee('Рейтинг карточки')
            ->assertSee('Проблемных карточек')
            ->assertSee('Заполненность');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    /**
     * @param  array<string, mixed>  $overrides
     */
    private function product(Seller $seller, array $overrides = []): Product
    {
        return Product::factory()->create(array_merge([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $seller->accounts()->first()?->id,
            'marketplace_id' => $seller->accounts()->first()?->marketplace_id,
            'category_id' => null,
        ], $overrides));
    }

    /**
     * @return array{Seller, User}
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

        MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => 'cards-client-'.uniqid(),
            'environment' => 'fake',
        ]);

        return [$seller, $user];
    }
}
