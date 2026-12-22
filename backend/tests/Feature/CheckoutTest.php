<?php

namespace Tests\Feature;

use App\Models\DigitalKey;
use App\Models\Offer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;

class CheckoutTest extends CheckoutTestCase
{
    use RefreshDatabase;

    public function test_buying_reserves_then_pays_and_shows_codes_only_when_paid(): void
    {
        $offer = $this->offer(3, price: 700);
        $this->actingAs(User::factory()->create());

        $response = $this->postJson('/api/orders', $this->cart($offer, 2))
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total_cents', 1400)
            ->assertJsonPath('data.items.0.keys', []);
        $id = $response->json('data.id');
        $this->assertNotNull($response->json('data.expires_at'));
        $this->assertStringNotContainsString('CODE-', $response->getContent());
        $this->assertStringNotContainsString('CODE-', $this->getJson('/api/orders')->getContent());
        $this->assertStringNotContainsString('CODE-', $this->getJson("/api/orders/{$id}")->getContent());

        $this->postJson("/api/orders/{$id}/pay", ['outcome' => 'success'])
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.expires_at', null)
            ->assertJsonCount(2, 'data.items.0.keys');
        $this->assertSame(2, DigitalKey::where('status', 'sold')->count());
        $this->getJson("/api/orders/{$id}")->assertJsonCount(2, 'data.items.0.keys');
    }

    public function test_keys_held_or_sold_cannot_be_bought_again(): void
    {
        $offer = $this->offer(2);
        $this->actingAs(User::factory()->create());
        $id = $this->postJson('/api/orders', $this->cart($offer, 2))->json('data.id');

        $this->actingAs(User::factory()->create())
            ->postJson('/api/orders', $this->cart($offer))
            ->assertConflict()
            ->assertJsonPath('offer_id', $offer->id)
            ->assertJsonPath('available', 0);

        $this->actingAs(Order::find($id)->user)->postJson("/api/orders/{$id}/pay", ['outcome' => 'success'])->assertOk();
        $this->actingAs(User::factory()->create())->postJson('/api/orders', $this->cart($offer))->assertConflict();
    }

    public function test_one_short_line_reserves_nothing_and_keeps_the_earlier_order(): void
    {
        [$first, $second] = [$this->offer(2), $this->offer(1)];
        $this->actingAs(User::factory()->create());
        $earlier = $this->postJson('/api/orders', $this->cart($second))->json('data.id');

        $this->postJson('/api/orders', ['items' => [
            ['offer_id' => $first->id, 'quantity' => 1],
            ['offer_id' => $second->id, 'quantity' => 2],
        ]])->assertConflict()->assertJsonPath('available', 1);

        $this->assertSame(1, Order::count());
        $this->assertSame('pending', Order::find($earlier)->status);
        $this->assertSame(1, DigitalKey::where('status', 'reserved')->count());
    }

    public function test_expired_reservation_cannot_be_paid_and_is_taken_over(): void
    {
        $offer = $this->offer(1);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $old = $this->actingAs($first)->postJson('/api/orders', $this->cart($offer))->json('data.id');

        $this->travel(11)->minutes();
        $this->postJson("/api/orders/{$old}/pay", ['outcome' => 'success'])->assertConflict();

        $new = $this->actingAs($second)->postJson('/api/orders', $this->cart($offer))->assertCreated()->json('data.id');
        $this->actingAs($first)->postJson("/api/orders/{$old}/pay", ['outcome' => 'success'])->assertConflict();
        // Releasing the old order must not free the key that now belongs to someone else.
        $this->postJson('/api/orders', $this->cart($this->offer(1)))->assertCreated();
        $this->assertSame('failed', Order::find($old)->status);

        $this->actingAs($second)->postJson("/api/orders/{$new}/pay", ['outcome' => 'success'])
            ->assertOk()->assertJsonCount(1, 'data.items.0.keys');
    }

    public function test_pay_checks_that_the_keys_are_still_held_by_the_order(): void
    {
        $offer = $this->offer(2);
        $this->actingAs(User::factory()->create());
        $id = $this->postJson('/api/orders', $this->cart($offer, 2))->json('data.id');
        DigitalKey::orderBy('id')->first()->forceFill(['status' => 'free', 'order_item_id' => null])->save();

        $this->postJson("/api/orders/{$id}/pay", ['outcome' => 'success'])->assertConflict();
        $this->assertSame(0, DigitalKey::where('status', 'sold')->count());
    }

    public function test_an_order_is_paid_or_declined_only_once_and_decline_releases_the_keys(): void
    {
        $offer = $this->offer(1);
        $this->actingAs(User::factory()->create());

        $declined = $this->postJson('/api/orders', $this->cart($offer))->json('data.id');
        $this->postJson("/api/orders/{$declined}/pay", ['outcome' => 'decline'])
            ->assertOk()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.items.0.keys', []);
        $this->assertSame(1, DigitalKey::available()->count());
        $this->postJson("/api/orders/{$declined}/pay", ['outcome' => 'success'])->assertConflict();

        $paid = $this->postJson('/api/orders', $this->cart($offer))->json('data.id');
        $this->postJson("/api/orders/{$paid}/pay", ['outcome' => 'success'])->assertOk();
        $this->postJson("/api/orders/{$paid}/pay", ['outcome' => 'success'])->assertConflict();
        $this->postJson("/api/orders/{$paid}/pay", ['outcome' => 'decline'])->assertConflict();
        $this->assertSame('sold', DigitalKey::first()->status);
    }

    public function test_a_new_order_releases_the_earlier_pending_one(): void
    {
        $offer = $this->offer(2);
        $this->actingAs(User::factory()->create());
        $first = $this->postJson('/api/orders', $this->cart($offer, 2))->json('data.id');
        $second = $this->postJson('/api/orders', $this->cart($offer, 2))->assertCreated()->json('data.id');

        $this->assertSame('failed', Order::find($first)->status);
        $this->postJson("/api/orders/{$first}/pay", ['outcome' => 'success'])->assertConflict();
        $this->assertSame([$second, $first], $this->getJson('/api/orders')->json('data.*.id'));
    }

    public function test_other_users_orders_are_not_found(): void
    {
        $offer = $this->offer(1);
        $id = $this->actingAs(User::factory()->create())->postJson('/api/orders', $this->cart($offer))->json('data.id');

        $this->actingAs(User::factory()->create());
        $this->getJson("/api/orders/{$id}")->assertNotFound()->assertExactJson(['message' => 'Not found.']);
        $this->postJson("/api/orders/{$id}/pay", ['outcome' => 'success'])->assertNotFound();
        $this->getJson('/api/orders')->assertExactJson(['data' => []]);
        $this->getJson('/api/orders/99999999999999999999')->assertNotFound();
        $this->assertSame('pending', Order::find($id)->status);
    }

    public function test_duplicate_lines_are_merged_and_bad_carts_rejected(): void
    {
        $offer = $this->offer(5);
        // More requests than the rate limit allows in a minute.
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->actingAs(User::factory()->create());
        $line = fn (mixed $quantity, mixed $id = null) => ['offer_id' => $id ?? $offer->id, 'quantity' => $quantity];

        $this->postJson('/api/orders', ['items' => [$line(2), $line(1)]])
            ->assertCreated()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.quantity', 3);

        foreach ([
            [], [$line(0)], [$line(6)], [$line(3), $line(3)], [$line(1.5)], [$line(1, 999999)],
            [$line(1, 'abc')], [$line(1, '99999999999999999999')], ['x'], array_fill(0, 11, $line(1)),
        ] as $items) {
            $this->postJson('/api/orders', ['items' => $items])->assertUnprocessable();
        }
        $this->postJson('/api/orders/'.Order::first()->id.'/pay', ['outcome' => 'maybe'])->assertUnprocessable();
    }

    public function test_the_same_offer_written_two_ways_is_not_a_server_error(): void
    {
        $offer = $this->offer(5);
        $this->actingAs(User::factory()->create());

        // "+7" passes the integer rule, but PHP keeps it apart from 7 as an array key.
        $response = $this->postJson('/api/orders', ['items' => [
            ['offer_id' => $offer->id, 'quantity' => 1],
            ['offer_id' => '+'.$offer->id, 'quantity' => 1],
        ]]);

        $this->assertContains($response->status(), [201, 422]);
    }

    public function test_an_order_holds_at_most_ten_keys(): void
    {
        [$a, $b, $c] = [$this->offer(5), $this->offer(5), $this->offer(5)];
        $this->actingAs(User::factory()->create());
        $line = fn (Offer $offer, int $quantity) => ['offer_id' => $offer->id, 'quantity' => $quantity];

        $this->postJson('/api/orders', ['items' => [$line($a, 5), $line($b, 5), $line($c, 1)]])
            ->assertUnprocessable()->assertJsonPath('message', 'At most 10 keys in one order.');
        $this->postJson('/api/orders', ['items' => [$line($a, 5), $line($b, 5)]])->assertCreated();
    }

    public function test_an_account_buys_at_most_twenty_keys_in_a_day(): void
    {
        $offers = [$this->offer(5), $this->offer(5), $this->offer(5), $this->offer(5), $this->offer(5)];
        $this->actingAs(User::factory()->create());
        $buy = function (array $offers) {
            $items = array_map(fn (Offer $offer) => ['offer_id' => $offer->id, 'quantity' => 5], $offers);
            $id = $this->postJson('/api/orders', ['items' => $items])->assertCreated()->json('data.id');
            $this->postJson("/api/orders/{$id}/pay", ['outcome' => 'success'])->assertOk();
        };

        $buy([$offers[0], $offers[1]]);
        $buy([$offers[2], $offers[3]]);
        $this->postJson('/api/orders', $this->cart($offers[4]))->assertConflict()
            ->assertJsonPath('message', 'You can buy at most 20 keys in 24 hours. You can buy 0 more now.');
        $this->assertSame(0, DigitalKey::where('status', 'reserved')->count());

        $this->travel(25)->hours();
        $this->postJson('/api/orders', $this->cart($offers[4]))->assertCreated();
    }

    public function test_the_daily_limit_is_checked_again_when_paying(): void
    {
        $offer = $this->offer(1);
        $user = User::factory()->create();
        $id = $this->actingAs($user)->postJson('/api/orders', $this->cart($offer))->json('data.id');
        // Not reachable through the API, which keeps one pending order per account.
        $paid = $user->orders()->forceCreate(['status' => 'paid', 'total_cents' => 1]);
        $paid->items()->forceCreate(['offer_id' => $offer->id, 'quantity' => 20, 'price_cents' => 1]);

        $this->postJson("/api/orders/{$id}/pay", ['outcome' => 'success'])->assertConflict();
        $this->assertSame('pending', Order::find($id)->status);
        $this->postJson("/api/orders/{$id}/pay", ['outcome' => 'decline'])->assertOk();
    }

    public function test_creating_and_paying_orders_are_rate_limited_per_account(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['/api/orders', '/api/orders/1/pay'] as $url) {
            foreach (range(1, 10) as $i) {
                $this->assertNotSame(429, $this->postJson($url)->status());
            }
            $this->postJson($url)->assertTooManyRequests();
        }
        $this->actingAs(User::factory()->create())->postJson('/api/orders')->assertUnprocessable();
    }

    public function test_cart_offers_show_current_price_and_stock(): void
    {
        $offer = $this->offer(2, price: 450);

        $this->getJson("/api/offers?ids={$offer->id},999999")->assertOk()->assertExactJson(['data' => [[
            'id' => $offer->id, 'price_cents' => 450, 'stock' => 2,
            'seller' => ['name' => $offer->seller->name],
            'product' => $offer->product->only('name', 'slug', 'cover_image', 'platform', 'region'),
        ]]]);

        foreach (['', '?ids=a', '?ids=1,', '?ids[]=1', '?ids=99999999999999999999'] as $query) {
            $this->getJson("/api/offers{$query}")->assertUnprocessable();
        }
    }
}
