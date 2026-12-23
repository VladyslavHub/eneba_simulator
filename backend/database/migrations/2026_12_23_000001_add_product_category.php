<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('category')->default('Game')->index();
            // Only games have a genre.
            $table->string('genre')->nullable()->change();
        });
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_category_check CHECK (category IN ('Game', 'Gift card', 'Software', 'Subscription'))");
    }

    public function down(): void
    {
        // The other categories have no genre, so they have to go before genre is required again.
        // This fails if one has already been ordered, which keeps the order history intact.
        $others = DB::table('products')->where('category', '!=', 'Game')->pluck('id');
        $offers = DB::table('offers')->whereIn('product_id', $others)->pluck('id');
        DB::table('digital_keys')->whereIn('offer_id', $offers)->delete();
        DB::table('offers')->whereIn('id', $offers)->delete();
        DB::table('products')->whereIn('id', $others)->delete();

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('category');
            $table->string('genre')->nullable(false)->change();
        });
    }
};
