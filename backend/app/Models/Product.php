<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    /** Names or developers that contain the term, or have a word close to it (typos). Best match first. */
    public function scopeSearch(Builder $query, string $term): void
    {
        // How alike a word must be for <% to match. The default, 0.6, misses typos like "odisey".
        DB::statement('SET pg_trgm.word_similarity_threshold = 0.3');

        // % and _ are wildcards in LIKE, so a typed one must be escaped to mean itself.
        $like = '%'.addcslashes($term, '%_\\').'%';

        // Both ILIKE and <% can use the trigram indexes.
        $query->where(fn (Builder $q) => $q
            ->where('name', 'ilike', $like)
            ->orWhereRaw('? <% name', [$term])
            ->orWhere('developer', 'ilike', $like)
            // Stricter than for names: a weak match would pull in all of a developer's games.
            ->orWhereRaw('(? <% developer AND word_similarity(?, developer) > 0.5)', [$term, $term]))
            // The closest word wins; between equals, the name with less extra text.
            ->orderByRaw('GREATEST(word_similarity(?, name), word_similarity(?, developer)) DESC, similarity(?, name) DESC', [$term, $term, $term]);
    }

    /** The fields of a product card. Needs the price from withBestPrice(). */
    public function toCard(): array
    {
        return [
            ...$this->only('name', 'slug', 'category', 'platform', 'region', 'genre', 'cover_image', 'price_cents', 'old_price_cents'),
            'in_stock' => $this->price_cents !== null,
        ];
    }

    /**
     * Adds price_cents and old_price_cents of the cheapest offer in stock, both null if there is none.
     * With $dealsOnly, only offers with an old price count. With $seller, only that seller's offers.
     */
    public function scopeWithBestPrice(Builder $query, bool $dealsOnly = false, ?string $seller = null): void
    {
        // DISTINCT ON keeps the first row for each product, here the cheapest.
        $best = Offer::query()
            ->selectRaw('DISTINCT ON (product_id) product_id, price_cents, old_price_cents')
            ->whereHas('digitalKeys', fn (Builder $q) => $q->available())
            ->when($dealsOnly, fn (Builder $q) => $q->whereNotNull('old_price_cents'))
            ->when($seller !== null, fn (Builder $q) => $q->whereRelation('seller', 'name', $seller))
            ->orderBy('product_id')
            ->orderBy('price_cents')
            ->orderBy('id');

        $query->leftJoinSub($best, 'best', 'best.product_id', '=', 'products.id')
            ->select('products.*', 'best.price_cents', 'best.old_price_cents');
    }

    /** Most units in paid orders first. */
    public function scopeOrderByPopularity(Builder $query): void
    {
        $sales = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('offers', 'offers.id', '=', 'order_items.offer_id')
            ->where('orders.status', 'paid')
            ->groupBy('offers.product_id')
            ->selectRaw('offers.product_id, SUM(order_items.quantity) AS units');

        $query->leftJoinSub($sales, 'sales', 'sales.product_id', '=', 'products.id')
            ->orderByRaw('COALESCE(sales.units, 0) DESC');
    }
}
