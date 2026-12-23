<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Only games have a developer.
        Schema::table('products', function (Blueprint $table) {
            $table->string('developer')->nullable()->index();
        });
        // Search looks at developers too, so give them the same fast typo-tolerant index as names.
        DB::statement('CREATE INDEX products_developer_trgm ON products USING gin (developer gin_trgm_ops)');

        // An already seeded database is not seeded again, so its games are filled in here.
        foreach (require database_path('seeders/games.php') as [$name, , , , , $developer]) {
            DB::table('products')->where('slug', Str::slug($name))->update(['developer' => $developer]);
        }
    }

    public function down(): void
    {
        // Dropping the column drops its indexes too.
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('developer');
        });
    }
};
