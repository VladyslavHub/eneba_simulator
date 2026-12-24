<?php

namespace Tests\Feature;

use App\Models\DigitalKey;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;

/**
 * Two database connections, as with two requests at the same time. The first one keeps its transaction
 * open (its locks are still held) while the second one runs.
 * DatabaseMigrations, because a second connection cannot see data inside RefreshDatabase's transaction.
 */
class CheckoutConcurrencyTest extends CheckoutTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.second' => config('database.connections.pgsql')]);
        // Waiting for a lock fails after a second instead of hanging the test.
        foreach (['pgsql', 'second'] as $connection) {
            DB::connection($connection)->statement("SET lock_timeout = '1s'");
        }
    }

    public function test_two_simultaneous_buyers_never_get_the_same_key(): void
    {
        $offer = $this->offer(3);
        [$first, $second] = [$this->buyer(), $this->buyer()];

        DB::beginTransaction();
        $this->actingAs($first)->postJson('/api/orders', $this->cart($offer, 2))->assertCreated();

        DB::setDefaultConnection('second');
        $this->actingAs($second)->postJson('/api/orders', $this->cart($offer, 2))
            ->assertConflict()->assertJsonPath('available', 1);
        $this->postJson('/api/orders', $this->cart($offer))->assertCreated();

        DB::setDefaultConnection('pgsql');
        DB::commit();

        $this->assertSame(3, DigitalKey::where('status', 'reserved')->count());
        $held = DigitalKey::with('orderItem.order')->get()->countBy(fn (DigitalKey $key) => $key->orderItem->order->user_id);
        $this->assertSame([$first->id => 2, $second->id => 1], $held->sortKeys()->all());
    }

    public function test_an_order_being_paid_cannot_be_cancelled(): void
    {
        $offer = $this->offer(1);
        $this->actingAs($this->buyer());
        $id = $this->postJson('/api/orders', $this->cart($offer))->json('data.id');

        DB::beginTransaction();
        $this->postJson("/api/orders/{$id}/pay")->assertOk();

        DB::setDefaultConnection('second');
        // Loaded again, because a model keeps querying the connection it came from.
        $this->actingAs(User::sole());
        $this->withoutExceptionHandling();
        try {
            $this->postJson("/api/orders/{$id}/cancel");
            $this->fail('The cancel did not wait for the payment.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('lock timeout', $e->getMessage());
        }

        DB::setDefaultConnection('pgsql');
        DB::commit();
        $this->assertSame('paid', Order::find($id)->status);
        $this->assertSame(99_000, User::sole()->balance_cents);
    }

    public function test_a_top_up_waits_for_a_payment_in_progress(): void
    {
        $offer = $this->offer(1);
        $this->actingAs($this->buyer(1000));
        $id = $this->postJson('/api/orders', $this->cart($offer))->json('data.id');

        DB::beginTransaction();
        $this->postJson("/api/orders/{$id}/pay")->assertOk();

        DB::setDefaultConnection('second');
        $this->actingAs(User::sole());
        $this->withoutExceptionHandling();
        try {
            $this->postJson('/api/user/top-up', ['amount' => 5]);
            $this->fail('The top-up did not wait for the payment.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('lock timeout', $e->getMessage());
        }

        DB::setDefaultConnection('pgsql');
        DB::commit();
        $this->assertSame(0, User::sole()->balance_cents);
    }
}
