<?php

namespace App\Services\Homepage;

use App\Models\Product;
use Illuminate\Support\Collection;

class BestSellersService
{
    /** The products with the most keys sold in paid orders. */
    public function products(): Collection
    {
        return Product::query()
            ->withBestPrice()
            ->orderByPopularity()
            // Never sold is not a best seller. "sales" is the join added by orderByPopularity().
            ->whereNotNull('sales.units')
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map->toCard();
    }
}
