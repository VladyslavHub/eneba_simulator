<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class BalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_top_up_adds_the_amount_in_cents(): void
    {
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/user')->assertJsonPath('data.balance_cents', 0);
        $this->postJson('/api/user/top-up', ['amount' => '0.01'])->assertOk()->assertJsonPath('data.balance_cents', 1);
        $this->postJson('/api/user/top-up', ['amount' => 19.99])->assertOk()->assertJsonPath('data.balance_cents', 2000);
        $this->postJson('/api/user/top-up', ['amount' => '500'])->assertOk()->assertJsonPath('data.balance_cents', 52000);
    }

    public function test_bad_amounts_are_refused(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->actingAs($user = User::factory()->create());

        foreach ([null, '', 0, -5, '0.001', '12.345', 500.01, '1e2', 'ten', true, [5]] as $amount) {
            $this->postJson('/api/user/top-up', ['amount' => $amount])->assertUnprocessable();
        }
        $this->assertSame(0, $user->refresh()->balance_cents);
    }

    public function test_the_balance_stops_at_ten_thousand_euros(): void
    {
        $this->actingAs($user = User::factory()->create(['balance_cents' => 999_900]));

        $this->postJson('/api/user/top-up', ['amount' => '1.01'])->assertConflict();
        $this->postJson('/api/user/top-up', ['amount' => 1])->assertOk()->assertJsonPath('data.balance_cents', 1_000_000);
        $this->postJson('/api/user/top-up', ['amount' => '0.01'])->assertConflict();
        $this->assertSame(1_000_000, $user->refresh()->balance_cents);
    }

    public function test_top_ups_need_sign_in_and_are_rate_limited(): void
    {
        $this->postJson('/api/user/top-up', ['amount' => 1])->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        foreach (range(1, 10) as $i) {
            $this->postJson('/api/user/top-up', ['amount' => 1])->assertOk();
        }
        $this->postJson('/api/user/top-up', ['amount' => 1])->assertTooManyRequests();
    }

    public function test_the_balance_cannot_be_set_through_other_requests(): void
    {
        $this->actingAs($user = User::factory()->create());

        $this->postJson('/api/user', ['name' => 'Ann', 'balance_cents' => 5000])->assertOk();
        $this->assertSame(0, $user->refresh()->balance_cents);
        $this->assertSame(0, (new User(['balance_cents' => 5000]))->balance_cents);
    }

    public function test_the_database_refuses_a_negative_balance(): void
    {
        $this->expectException(QueryException::class);
        User::factory()->create(['balance_cents' => -1]);
    }
}
