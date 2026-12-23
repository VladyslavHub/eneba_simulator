<?php

namespace App\Services\Homepage;

use App\Models\Product;
use Illuminate\Support\Collection;

class GenresService
{
    /** Every genre in the catalog, for the shortcut buttons. */
    public function genres(): Collection
    {
        return Product::query()->whereNotNull('genre')->distinct()->orderBy('genre')->pluck('genre');
    }
}
