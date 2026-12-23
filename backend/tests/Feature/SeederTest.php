<?php

namespace Tests\Feature;

use App\Models\DigitalKey;
use App\Models\HomepageBlock;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_fills_the_catalog(): void
    {
        $this->seed();

        $this->assertSame(62, Product::count());
        $this->assertSame(0, Product::doesntHave('offers')->count());
        $this->assertTrue(Offer::whereNotNull('old_price_cents')->exists());
        $this->assertTrue(Offer::whereDoesntHave('digitalKeys', fn ($keys) => $keys->where('status', 'free'))->exists());
        $this->assertTrue(Order::where('status', 'paid')->exists());
        $this->assertSame(4, HomepageBlock::count());
        $this->assertArrayNotHasKey('code', DigitalKey::first()->toArray());

        foreach (Product::pluck('cover_image') as $cover) {
            $this->assertFileExists(base_path("../frontend/public{$cover}"));
        }
    }

    public function test_a_database_with_only_games_gets_the_other_products(): void
    {
        $this->seed();
        $extras = Product::where('category', '!=', 'Game')->pluck('id');
        $offers = Offer::whereIn('product_id', $extras)->pluck('id');
        DigitalKey::whereIn('offer_id', $offers)->delete();
        Offer::whereIn('id', $offers)->delete();
        Product::whereIn('id', $extras)->delete();

        $this->seed();

        $this->assertSame(62, Product::count());
    }

    public function test_genres_migration_puts_its_block_second_in_a_seeded_database(): void
    {
        $this->seed();
        $migration = require database_path('migrations/2026_12_23_000000_add_genres_homepage_block.php');
        $migration->down();
        // The positions as they were before this block existed.
        HomepageBlock::where('type', 'best_sellers')->update(['position' => 2]);
        HomepageBlock::where('type', 'deals')->update(['position' => 3]);

        $migration->up();

        $this->assertSame(
            ['banner', 'genres', 'best_sellers', 'deals'],
            HomepageBlock::orderBy('position')->pluck('type')->all(),
        );
    }

    public function test_developer_migration_fills_in_an_already_seeded_database(): void
    {
        $this->seed();
        $migration = require database_path('migrations/2026_12_23_000003_add_product_developer.php');
        $migration->down();

        $migration->up();

        $this->assertSame(50, Product::whereNotNull('developer')->count());
        $this->assertSame(0, Product::where('category', 'Game')->whereNull('developer')->count());
    }

    public function test_seeding_twice_does_not_duplicate(): void
    {
        $this->seed();
        $counts = [Product::count(), Offer::count(), DigitalKey::count(), Order::count()];

        $this->seed();

        $this->assertSame($counts, [Product::count(), Offer::count(), DigitalKey::count(), Order::count()]);
    }
}
