<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_copes_with_typos_and_partial_names_best_match_first(): void
    {
        $this->product('Starfall Odyssey: Embers');
        $this->product('Starfall Odyssey');
        $this->product('Iron Meridian');

        foreach (['starfall odyssey', 'Starfal Odisey', 'odisey', 'starf', 'odys'] as $term) {
            $this->assertNames(['Starfall Odyssey', 'Starfall Odyssey: Embers'], ['search' => $term]);
        }
        $this->assertNames(['Iron Meridian'], ['search' => 'meridain']);
        $this->assertNames(['Iron Meridian'], ['search' => 'ridi']);
        $this->assertNames([], ['search' => 'zzzzz']);

        // A weaker match comes last, although its name sorts first.
        $this->product('A Star Odyssey');
        $this->assertNames(['Starfall Odyssey', 'Starfall Odyssey: Embers', 'A Star Odyssey'], ['search' => 'starfall odyssey']);
    }

    public function test_search_treats_wildcards_and_quotes_as_text(): void
    {
        $this->product('100% Orange');
        $this->product('Snake_Case');
        $this->product('Iron Meridian');

        $this->assertNames(['100% Orange'], ['search' => '%']);
        $this->assertNames(['Snake_Case'], ['search' => '_']);
        $this->assertNames([], ['search' => '\\']);
        $this->assertNames([], ['search' => "'; DROP TABLE products; --"]);
    }

    public function test_suggestions_return_at_most_five_and_nothing_for_a_blank_query(): void
    {
        foreach (range(1, 7) as $number) {
            $this->product("Quest {$number}", price: 500);
        }

        $this->getJson('/api/suggestions?q=quest')->assertOk()->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0', ['name' => 'Quest 1', 'slug' => 'quest-1', 'cover_image' => '/c.svg', 'price_cents' => 500]);
        $this->getJson('/api/suggestions?q=%20')->assertOk()->assertExactJson(['data' => []]);
        $this->getJson('/api/suggestions')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_seller_filter_lists_that_sellers_products_at_their_price(): void
    {
        $product = $this->product('Shared', price: 500);
        $this->product('Elsewhere', price: 300);
        $seller = Seller::forceCreate(['name' => 'Dear Keys', 'rating' => 4]);
        $offer = $product->offers()->forceCreate(['seller_id' => $seller->id, 'price_cents' => 900]);
        $offer->digitalKeys()->forceCreate(['code' => 'DEAR-1']);

        $this->getJson('/api/products?seller=Dear+Keys')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Shared')
            ->assertJsonPath('data.0.price_cents', 900);
        $this->getJson('/api/products?seller=Nobody')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_deals_filter_lists_only_discounted_products_in_stock(): void
    {
        $this->offer($this->product('Discounted', price: null), 500, ['free'], oldPrice: 1000);
        $this->offer($this->product('Sold out deal', price: null), 500, ['sold'], oldPrice: 1000);
        $this->product('Full price');
        // A cheaper full-price offer must not replace the deal price.
        $this->offer(Product::where('name', 'Discounted')->sole(), 400, ['free']);

        $this->getJson('/api/products?deals=1')->assertOk()
            ->assertJsonPath('data.*.name', ['Discounted'])
            ->assertJsonPath('data.0.price_cents', 500);
        $seller = Product::where('name', 'Sold out deal')->sole()->offers()->sole()->seller->name;
        $this->getJson('/api/products?deals=1&seller='.urlencode($seller))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/products?deals=0')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/products?deals=abc')->assertStatus(422);
    }

    public function test_category_filter_and_products_without_a_genre(): void
    {
        $this->product('A game');
        $this->product('A card')->forceFill(['category' => 'Gift card', 'genre' => null])->save();
        $this->product('Another card')->forceFill(['category' => 'Gift card', 'genre' => null])->save();

        $this->assertNames(['A card', 'Another card'], ['category' => 'Gift card', 'sort' => 'name']);
        $this->getJson('/api/filters')->assertJsonPath('data.genres', ['RPG']);
        $this->getJson('/api/products/a-card/similar')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Another card');
    }

    public function test_products_can_be_searched_and_filtered_by_developer(): void
    {
        $this->product('Iron Meridian')->forceFill(['developer' => 'Lantern Forge'])->save();
        $this->product('Hollow Tide')->forceFill(['developer' => 'Paper Comet'])->save();
        $this->product('No Studio');

        foreach (['Lantern Forge', 'lantrn', 'forg'] as $term) {
            $this->assertNames(['Iron Meridian'], ['search' => $term]);
        }
        // "starfall" is slightly like "Static", which must not be enough.
        $this->product('Starfall Odyssey');
        $this->product('Deep Harbor')->forceFill(['developer' => 'Quiet Static'])->save();
        $this->assertNames(['Starfall Odyssey'], ['search' => 'starfall']);
        Product::where('name', 'Deep Harbor')->update(['developer' => null]);

        $this->assertNames(['Hollow Tide'], ['developer' => 'Paper Comet']);
        $this->getJson('/api/filters')->assertJsonPath('data.developers', ['Lantern Forge', 'Paper Comet']);
        $this->getJson('/api/products/iron-meridian')->assertJsonPath('data.developer', 'Lantern Forge');
    }

    public function test_a_product_named_like_an_endpoint_is_still_reachable(): void
    {
        $this->product('Filters');
        $this->product('Suggestions');

        $this->getJson('/api/products/filters')->assertOk()->assertJsonPath('data.name', 'Filters');
        $this->getJson('/api/products/suggestions')->assertOk()->assertJsonPath('data.name', 'Suggestions');
    }

    public function test_price_comes_from_the_cheapest_offer_with_an_available_key(): void
    {
        $product = $this->product('Hollow Tide', price: null);
        $this->offer($product, 100, ['sold']);
        $this->offer($product, 200, ['held']);
        $this->offer($product, 300, ['expired'], oldPrice: 900);
        $this->offer($product, 400, ['free', 'free', 'expired', 'held', 'sold']);
        $this->product('Gone', price: null);

        $this->getJson('/api/products?sort=name')
            ->assertJsonPath('data.0.in_stock', false)
            ->assertJsonPath('data.0.price_cents', null)
            ->assertJsonPath('data.1.in_stock', true)
            ->assertJsonPath('data.1.price_cents', 300)
            ->assertJsonPath('data.1.old_price_cents', 900);

        $response = $this->getJson('/api/products/hollow-tide')->assertOk();
        $this->assertSame([100, 200, 300, 400], $response->json('data.offers.*.price_cents'));
        $this->assertSame([0, 0, 1, 3], $response->json('data.offers.*.stock'));
        $response->assertJsonPath('data.offers.0.seller.rating', 4.5);
        $this->assertStringNotContainsString('CODE-', $response->getContent());
    }

    public function test_filters_combine(): void
    {
        $this->product('A', price: 100, platform: 'Steam');
        $this->product('B', price: 500, platform: 'Steam');
        $this->product('C', price: 900, platform: 'Xbox', region: 'Europe', genre: 'Racing');
        $this->product('D', price: null);

        $this->assertNames(['A', 'B', 'D'], ['platform' => 'Steam', 'sort' => 'name']);
        $this->assertNames(['C'], ['region' => 'Europe', 'genre' => 'Racing']);
        $this->assertNames(['B'], ['min_price' => 500, 'max_price' => 500]);
        $this->assertNames(['B'], ['platform' => 'Steam', 'min_price' => 101]);

        $this->getJson('/api/filters')->assertExactJson(['data' => [
            'categories' => ['Game'],
            'platforms' => ['Steam', 'Xbox'],
            'regions' => ['Europe', 'Global'],
            'genres' => ['Racing', 'RPG'],
            'developers' => [],
            'sellers' => Seller::orderBy('name')->pluck('name')->all(),
        ]]);
    }

    public function test_sorting(): void
    {
        $cheap = $this->product('Cheap Quest', price: 100);
        $popular = $this->product('Pricey Quest', price: 900);
        $this->product('Gone Quest', price: null);
        $order = User::factory()->create()->orders()->forceCreate([
            'user_id' => User::first()->id, 'status' => 'paid', 'total_cents' => 900,
        ]);
        $order->items()->forceCreate(['order_id' => $order->id, 'offer_id' => $popular->offers()->first()->id, 'quantity' => 2, 'price_cents' => 900]);

        // More units than the paid order, but unpaid, so they must not count.
        $pending = $order->replicate()->forceFill(['status' => 'pending']);
        $pending->save();
        $pending->items()->forceCreate(['order_id' => $pending->id, 'offer_id' => $cheap->offers()->first()->id, 'quantity' => 5, 'price_cents' => 100]);

        $this->assertNames(['Pricey Quest', 'Cheap Quest', 'Gone Quest'], []);
        $this->assertNames(['Cheap Quest', 'Pricey Quest', 'Gone Quest'], ['sort' => 'price_asc']);
        $this->assertNames(['Pricey Quest', 'Cheap Quest', 'Gone Quest'], ['sort' => 'price_desc']);
        $this->assertNames(['Cheap Quest', 'Gone Quest', 'Pricey Quest'], ['sort' => 'name']);
        // A chosen sort replaces the best-match order.
        $this->assertNames(['Cheap Quest', 'Pricey Quest', 'Gone Quest'], ['search' => 'quest', 'sort' => 'price_asc']);
        $this->assertNames(['Pricey Quest', 'Cheap Quest', 'Gone Quest'], ['search' => 'quest', 'sort' => 'popularity']);
    }

    public function test_pages_hold_twenty_products(): void
    {
        foreach (range(1, 21) as $number) {
            $this->product(sprintf('Game %02d', $number));
        }

        $this->getJson('/api/products?page=2&search=game')
            ->assertJsonPath('meta', ['current_page' => 2, 'last_page' => 2, 'total' => 21, 'per_page' => 20])
            ->assertJsonPath('data.0.name', 'Game 21');
    }

    public function test_bad_parameters_are_rejected_and_unknown_products_are_404(): void
    {
        foreach ([
            'sort=cheapest', 'page=0', 'page=abc', 'page=9223372036854775807', 'min_price=-1', 'min_price=1.5',
            'max_price=99999999999', 'search[]=a', 'platform[]=a', 'search=a%00b', 'search=%FF',
            'search='.Str::repeat('a', 101),
        ] as $query) {
            $this->getJson("/api/products?{$query}")->assertUnprocessable();
        }
        $this->getJson('/api/suggestions?q[]=a')->assertUnprocessable();

        foreach (['nope', 'No_Such'] as $slug) {
            $this->get("/api/products/{$slug}")->assertNotFound()->assertHeader('Content-Type', 'application/json');
        }
    }

    private function assertNames(array $names, array $query): void
    {
        $response = $this->getJson('/api/products?'.http_build_query($query))->assertOk();

        $this->assertSame($names, $response->json('data.*.name'), json_encode($query));
    }

    /** A product with one offer and one free key, or no offers when the price is null. */
    private function product(string $name, ?int $price = 1000, string $platform = 'Steam', string $region = 'Global', string $genre = 'RPG'): Product
    {
        $product = Product::forceCreate(compact('name', 'platform', 'region', 'genre') + [
            'slug' => Str::slug($name), 'description' => 'A game.', 'cover_image' => '/c.svg',
        ]);
        if ($price !== null) {
            $this->offer($product, $price, ['free']);
        }

        return $product;
    }

    /** Each key is free, sold, held (reserved) or expired (reservation over). */
    private function offer(Product $product, int $price, array $keys, ?int $oldPrice = null): Offer
    {
        $seller = Seller::forceCreate(['name' => 'Seller '.Str::random(8), 'rating' => 4.5]);
        $offer = $product->offers()->forceCreate([
            'product_id' => $product->id, 'seller_id' => $seller->id, 'price_cents' => $price, 'old_price_cents' => $oldPrice,
        ]);
        $order = User::factory()->create()->orders()->forceCreate([
            'user_id' => User::first()->id, 'total_cents' => $price,
        ]);
        // Pending, so these keys do not count towards popularity.
        $item = $order->items()->forceCreate([
            'order_id' => $order->id, 'offer_id' => $offer->id, 'quantity' => 1, 'price_cents' => $price,
        ]);

        foreach ($keys as $key) {
            $offer->digitalKeys()->forceCreate([
                'offer_id' => $offer->id,
                'code' => 'CODE-'.Str::random(10),
                'status' => in_array($key, ['held', 'expired']) ? 'reserved' : $key,
                'order_item_id' => $key === 'free' ? null : $item->id,
                'reserved_until' => match ($key) {
                    'held' => now()->addMinute(), 'expired' => now()->subMinute(), default => null
                },
            ]);
        }

        return $offer;
    }
}
