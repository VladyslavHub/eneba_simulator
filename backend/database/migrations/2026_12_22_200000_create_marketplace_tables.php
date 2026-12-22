<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('platform')->index();
            $table->string('region')->index();
            $table->string('genre')->index();
            $table->text('description');
            $table->string('cover_image');
            $table->timestamps();
        });
        // Makes typo-tolerant and partial-name search fast.
        DB::statement('CREATE INDEX products_name_trgm ON products USING gin (name gin_trgm_ops)');

        Schema::create('sellers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('rating', 2, 1);
            $table->timestamps();
        });
        $this->check('sellers', 'rating BETWEEN 0 AND 5');

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('seller_id')->index()->constrained();
            $table->integer('price_cents')->index();
            $table->integer('old_price_cents')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'seller_id']);
        });
        $this->check('offers', 'price_cents > 0');
        $this->check('offers', 'old_price_cents > price_cents');

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->index()->constrained();
            $table->string('status')->default('pending');
            $table->integer('total_cents');
            $table->timestamps();
        });
        $this->check('orders', "status IN ('pending', 'paid', 'failed')");
        $this->check('orders', 'total_cents >= 0');

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('offer_id')->index()->constrained();
            $table->integer('quantity');
            $table->integer('price_cents');
            $table->timestamps();
            $table->unique(['order_id', 'offer_id']);
        });
        $this->check('order_items', 'quantity > 0');
        $this->check('order_items', 'price_cents > 0');

        Schema::create('digital_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained();
            $table->foreignId('order_item_id')->nullable()->index()->constrained();
            $table->string('code')->unique();
            $table->string('status')->default('free');
            $table->timestamp('reserved_until')->nullable();
            $table->timestamps();
            // Checkout and stock counts look for one offer's keys by status.
            $table->index(['offer_id', 'status']);
        });
        $this->check('digital_keys', "status IN ('free', 'reserved', 'sold')");
        // Only a free key has no order item, and a reservation always has an end.
        $this->check('digital_keys', "(status = 'free') = (order_item_id IS NULL)");
        $this->check('digital_keys', "status <> 'reserved' OR reserved_until IS NOT NULL");

        Schema::create('homepage_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('type')->unique();
            $table->string('title');
            $table->integer('position')->unique();
            $table->text('banner_content')->nullable();
            $table->timestamps();
        });
        $this->check('homepage_blocks', "type IN ('banner', 'best_sellers', 'deals')");
    }

    public function down(): void
    {
        foreach (['homepage_blocks', 'digital_keys', 'order_items', 'orders', 'offers', 'sellers', 'products'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /** Laravel's schema builder has no method for check constraints. */
    private function check(string $table, string $condition): void
    {
        static $number = 0;
        $number++;

        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_check_{$number} CHECK ({$condition})");
    }
};
