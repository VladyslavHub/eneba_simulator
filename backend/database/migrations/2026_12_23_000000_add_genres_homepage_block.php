<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->allowTypes("'banner', 'best_sellers', 'deals', 'genres'");

        // An empty database gets the block from the seeder. An already seeded one is not seeded again.
        if (! DB::table('homepage_blocks')->exists()) {
            return;
        }

        // Make room at position 2, moving the last block first because positions are unique.
        foreach (DB::table('homepage_blocks')->where('position', '>', 1)->orderByDesc('position')->pluck('id') as $id) {
            DB::table('homepage_blocks')->where('id', $id)->increment('position');
        }
        DB::table('homepage_blocks')->insert([
            'type' => 'genres', 'title' => 'Browse by genre', 'position' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('homepage_blocks')->where('type', 'genres')->delete();
        $this->allowTypes("'banner', 'best_sellers', 'deals'");
    }

    private function allowTypes(string $types): void
    {
        // The rule's number differs between runs, so ask PostgreSQL for its name.
        $name = DB::scalar("SELECT conname FROM pg_constraint WHERE conrelid = 'homepage_blocks'::regclass AND contype = 'c'");

        DB::statement("ALTER TABLE homepage_blocks DROP CONSTRAINT {$name}");
        DB::statement("ALTER TABLE homepage_blocks ADD CONSTRAINT homepage_blocks_type_check CHECK (type IN ({$types}))");
    }
};
