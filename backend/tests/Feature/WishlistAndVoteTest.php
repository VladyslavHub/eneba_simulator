<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class WishlistAndVoteTest extends CheckoutTestCase
{
    use RefreshDatabase;

    public function test_adding_and_removing_from_the_wishlist_can_be_repeated(): void
    {
        $product = $this->offer(1)->product;
        $url = "/api/products/{$product->slug}/wishlist";
        $this->actingAs(User::factory()->create());

        $this->postJson($url, ['wishlisted' => true])->assertNoContent();
        $this->postJson($url, ['wishlisted' => true])->assertNoContent();
        $this->assertDatabaseCount('wishlist_items', 1);
        $this->getJson('/api/wishlist')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $product->slug)->assertJsonPath('data.0.price_cents', 1000);

        $this->postJson($url, ['wishlisted' => false])->assertNoContent();
        $this->postJson($url, ['wishlisted' => false])->assertNoContent();
        $this->getJson('/api/wishlist')->assertExactJson(['data' => []]);
    }

    public function test_the_wishlist_lists_the_newest_first_and_keeps_sold_out_products(): void
    {
        $first = $this->offer(1)->product;
        $sold = $this->offer(1);
        $sold->digitalKeys()->delete();
        $soldOut = $sold->product;
        $this->actingAs(User::factory()->create());

        $this->postJson("/api/products/{$first->slug}/wishlist", ['wishlisted' => true]);
        $this->travel(1)->minutes();
        $this->postJson("/api/products/{$soldOut->slug}/wishlist", ['wishlisted' => true]);

        $this->getJson('/api/wishlist')
            ->assertJsonPath('data.*.slug', [$soldOut->slug, $first->slug])
            ->assertJsonPath('data.0.in_stock', false);
    }

    public function test_one_vote_per_user_can_be_switched_and_taken_back(): void
    {
        $slug = $this->offer(1)->product->slug;
        $url = "/api/products/{$slug}/vote";
        $totals = fn (int $likes, int $dislikes) => $this->getJson("/api/products/{$slug}")
            ->assertJsonPath('data.likes', $likes)->assertJsonPath('data.dislikes', $dislikes);
        $totals(0, 0);
        $this->actingAs(User::factory()->create());

        $this->postJson($url, ['vote' => 'like'])->assertNoContent();
        $this->postJson($url, ['vote' => 'like'])->assertNoContent();
        $totals(1, 0);
        $this->postJson($url, ['vote' => 'dislike'])->assertNoContent();
        $totals(0, 1);
        $this->getJson("/api/products/{$slug}/me")->assertExactJson(['data' => ['wishlisted' => false, 'vote' => 'dislike']]);

        $this->postJson($url, ['vote' => null])->assertNoContent();
        $this->postJson($url, ['vote' => null])->assertNoContent();
        $totals(0, 0);
    }

    public function test_users_see_and_change_only_their_own(): void
    {
        $slug = $this->offer(1)->product->slug;
        $this->actingAs(User::factory()->create());
        $this->postJson("/api/products/{$slug}/wishlist", ['wishlisted' => true]);
        $this->postJson("/api/products/{$slug}/vote", ['vote' => 'like']);

        $this->actingAs(User::factory()->create());
        $this->getJson('/api/wishlist')->assertExactJson(['data' => []]);
        $this->getJson("/api/products/{$slug}/me")->assertExactJson(['data' => ['wishlisted' => false, 'vote' => null]]);
        $this->postJson("/api/products/{$slug}/wishlist", ['wishlisted' => false]);
        $this->postJson("/api/products/{$slug}/vote", ['vote' => null]);

        $this->assertDatabaseCount('wishlist_items', 1);
        $this->assertDatabaseCount('product_votes', 1);
    }

    public function test_guests_bad_input_and_unknown_products_are_rejected(): void
    {
        $slug = $this->offer(1)->product->slug;
        $this->getJson('/api/wishlist')->assertUnauthorized();
        $this->getJson("/api/products/{$slug}/me")->assertUnauthorized();
        $this->postJson("/api/products/{$slug}/wishlist", ['wishlisted' => true])->assertUnauthorized();
        $this->postJson("/api/products/{$slug}/vote", ['vote' => 'like'])->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        $this->postJson("/api/products/{$slug}/wishlist")->assertJsonValidationErrorFor('wishlisted');
        $this->postJson("/api/products/{$slug}/vote")->assertJsonValidationErrorFor('vote');
        $this->postJson("/api/products/{$slug}/vote", ['vote' => 'love'])->assertJsonValidationErrorFor('vote');
        $this->postJson('/api/products/no-such-game/vote', ['vote' => 'like'])->assertNotFound();
    }

    public function test_writes_need_the_csrf_token(): void
    {
        $slug = $this->offer(1)->product->slug;
        $this->actingAs(User::factory()->create())->withHeader('Origin', 'http://localhost:5173');
        // Laravel skips the CSRF check while testing, so pretend to be in production.
        $this->app['env'] = 'production';

        $this->postJson("/api/products/{$slug}/wishlist", ['wishlisted' => true])->assertStatus(419);
        $this->postJson("/api/products/{$slug}/vote", ['vote' => 'like'])->assertStatus(419);
    }

    public function test_the_database_refuses_a_second_row_for_the_same_user_and_product(): void
    {
        $row = ['user_id' => User::factory()->create()->id, 'product_id' => $this->offer(1)->product_id, 'is_like' => true];
        DB::table('product_votes')->insert($row);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('product_votes')->insert($row);
    }
}
