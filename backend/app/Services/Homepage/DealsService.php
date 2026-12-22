<?php

namespace App\Services\Homepage;

use App\Models\Product;
use Illuminate\Support\Collection;

class DealsService
{
    /** Products with a discounted offer in stock, biggest discount first. */
    public function products(): Collection
    {
        return Product::query()
            ->withBestPrice(dealsOnly: true)
            ->whereNotNull('best.price_cents')
            ->orderByRaw('best.price_cents::float / best.old_price_cents')
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map->toCard();
    }
}
