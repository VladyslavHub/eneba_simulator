<?php

namespace Tests\Feature;

use App\Models\HomepageBlock;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_layout_lists_the_blocks_in_position_order(): void
    {
        HomepageBlock::forceCreate(['type' => 'deals', 'title' => 'Deals', 'position' => 2]);
        HomepageBlock::forceCreate(['type' => 'banner', 'title' => 'Sale', 'position' => 1, 'banner_content' => 'Hello']);

        $this->getJson('/api/homepage')->assertOk()->assertExactJson(['data' => [
            ['type' => 'banner', 'title' => 'Sale'],
            ['type' => 'deals', 'title' => 'Deals'],
        ]]);
    }

    public function test_banner_comes_from_the_database(): void
    {
        $this->getJson('/api/homepage/banner')->assertNotFound();

        HomepageBlock::forceCreate(['type' => 'banner', 'title' => 'Sale', 'position' => 1, 'banner_content' => 'Hello']);

        $this->getJson('/api/homepage/banner')->assertOk()->assertExactJson(['data' => ['text' => 'Hello']]);
    }

    public function test_best_sellers_count_units_in_paid_orders_only(): void
    {
        $one = $this->offer('One sold', 500);
        $three = $this->offer('Three sold', 500);
        $unpaid = $this->offer('Unpaid', 500);
        $this->offer('Never ordered', 500);
        $this->order($one, 'paid', 1);
        $this->order($three, 'paid', 3);
        $this->order($unpaid, 'pending', 5);

        $this->getJson('/api/homepage/best-sellers')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Three sold')
            ->assertJsonPath('data.1.name', 'One sold');
    }

    public function test_deals_are_discounted_offers_in_stock_biggest_discount_first(): void
    {
        $this->offer('Small discount', 900, oldPrice: 1000);
        $big = $this->offer('Big discount', 500, oldPrice: 1000);
        // A cheaper offer without a discount does not replace the deal's price.
        $this->addOffer($big->product, 400);
        $this->offer('No discount', 100);
        $this->offer('Sold out', 100, oldPrice: 1000, keys: 0);

        $this->getJson('/api/homepage/deals')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Big discount')
            ->assertJsonPath('data.0.price_cents', 500)
            ->assertJsonPath('data.0.old_price_cents', 1000)
            ->assertJsonPath('data.1.name', 'Small discount');
    }

    public function test_genres_are_listed_once_each_in_name_order(): void
    {
        $this->offer('One', 500);
        $this->offer('Two', 500);
        Product::where('name', 'Two')->update(['genre' => 'Action']);
        $this->offer('Three', 500);

        $this->getJson('/api/homepage/genres')->assertOk()->assertExactJson(['data' => ['Action', 'RPG']]);
    }

    public function test_similar_games_share_the_genre_and_are_in_stock(): void
    {
        $this->offer('Viewed', 500);
        $this->offer('Same genre', 500);
        $this->offer('Sold out', 500, keys: 0);
        $this->offer('Other genre', 500)->product->forceFill(['genre' => 'Action'])->save();

        $this->getJson('/api/products/viewed/similar')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Same genre');
        $this->getJson('/api/products/missing/similar')->assertNotFound();
    }

    private function offer(string $name, int $price, ?int $oldPrice = null, int $keys = 1): Offer
    {
        $product = Product::forceCreate([
            'name' => $name, 'slug' => Str::slug($name), 'platform' => 'PC', 'region' => 'Global',
            'genre' => 'RPG', 'description' => '-', 'cover_image' => '/c.svg',
        ]);

        return $this->addOffer($product, $price, $oldPrice, $keys);
    }

    private function addOffer(Product $product, int $price, ?int $oldPrice = null, int $keys = 1): Offer
    {
        $seller = Seller::forceCreate(['name' => Str::random(8), 'rating' => 4]);
        $offer = $product->offers()->forceCreate(['seller_id' => $seller->id, 'price_cents' => $price, 'old_price_cents' => $oldPrice]);
        for ($i = 0; $i < $keys; $i++) {
            $offer->digitalKeys()->forceCreate(['code' => Str::random(20)]);
        }

        return $offer;
    }

    private function order(Offer $offer, string $status, int $quantity): void
    {
        $order = User::factory()->create()->orders()->forceCreate(['status' => $status, 'total_cents' => 500 * $quantity]);
        $order->items()->forceCreate(['offer_id' => $offer->id, 'quantity' => $quantity, 'price_cents' => 500]);
    }
}
