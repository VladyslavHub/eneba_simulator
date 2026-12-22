<?php

namespace Tests\Feature;

use App\Models\DigitalKey;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DigitalKeyConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_rejects_impossible_keys(): void
    {
        $this->seed();
        $sold = DigitalKey::where('status', 'sold')->first();
        $free = DigitalKey::where('status', 'free')->first();

        $this->assertRejected($free, ['code' => $sold->code]);
        $this->assertRejected($free, ['status' => 'sold']);
        $this->assertRejected($free, ['status' => 'unknown']);
        $this->assertRejected($sold, ['status' => 'free']);
        $this->assertRejected($sold, ['status' => 'reserved', 'reserved_until' => null]);
    }

    private function assertRejected(DigitalKey $key, array $changes): void
    {
        try {
            // The nested transaction is a savepoint, so PostgreSQL stays usable after the error.
            DB::transaction(fn () => DB::table('digital_keys')->where('id', $key->id)->update($changes));
            $this->fail('The database accepted '.json_encode($changes));
        } catch (QueryException $e) {
            $this->assertStringStartsWith('23', (string) $e->getCode());
        }
    }
}
