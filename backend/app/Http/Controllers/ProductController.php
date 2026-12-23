<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Product;
use App\Models\Seller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    // Rejects null bytes and broken UTF-8, which PostgreSQL would answer with an error.
    private const TEXT = ['nullable', 'string', 'max:100', 'regex:/^[^\x00]*$/u'];

    // The largest value an integer column can hold.
    private const PRICE = ['nullable', 'integer', 'min:0', 'max:2147483647'];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => self::TEXT,
            'category' => self::TEXT,
            'platform' => self::TEXT,
            'region' => self::TEXT,
            'genre' => self::TEXT,
            'seller' => self::TEXT,
            'developer' => self::TEXT,
            'deals' => ['nullable', 'boolean'],
            'min_price' => self::PRICE,
            'max_price' => self::PRICE,
            'sort' => ['nullable', Rule::in(['price_asc', 'price_desc', 'name', 'popularity'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
        $search = $filters['search'] ?? null;
        // Without a sort, a search shows the best match first and the plain store the most popular.
        $sort = $filters['sort'] ?? ($search === null ? 'popularity' : null);

        $seller = $filters['seller'] ?? null;
        $deals = (bool) ($filters['deals'] ?? false);
        // With a seller chosen, cards show that seller's price, not the cheapest one.
        $query = Product::query()->withBestPrice(dealsOnly: $deals, seller: $seller);
        if ($deals) {
            $query->whereNotNull('best.price_cents');
        }
        if ($seller !== null) {
            $query->whereRelation('offers.seller', 'name', $seller);
        }

        if ($search !== null) {
            // Search adds its own ordering, so drop it when another sort was asked for.
            $query->search($search);
            if ($sort !== null) {
                $query->reorder();
            }
        }

        foreach (['category', 'platform', 'region', 'genre', 'developer'] as $column) {
            if (isset($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }
        if (isset($filters['min_price'])) {
            $query->where('best.price_cents', '>=', $filters['min_price']);
        }
        if (isset($filters['max_price'])) {
            $query->where('best.price_cents', '<=', $filters['max_price']);
        }

        match ($sort) {
            'price_asc' => $query->orderByRaw('best.price_cents ASC NULLS LAST'),
            'price_desc' => $query->orderByRaw('best.price_cents DESC NULLS LAST'),
            'popularity' => $query->orderByPopularity(),
            default => null,
        };

        // Name breaks ties, so pages stay stable.
        $page = $query->orderBy('name')->orderBy('products.id')->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map->toCard(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'per_page' => $page->perPage(),
            ],
        ]);
    }

    public function filters(): JsonResponse
    {
        $values = fn (string $column) => Product::query()->whereNotNull($column)->distinct()->orderBy($column)->pluck($column);

        return response()->json(['data' => [
            'categories' => $values('category'),
            'platforms' => $values('platform'),
            'regions' => $values('region'),
            'genres' => $values('genre'),
            'developers' => $values('developer'),
            'sellers' => Seller::orderBy('name')->pluck('name'),
        ]]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $term = $request->validate(['q' => self::TEXT])['q'] ?? null;

        $products = $term === null ? collect() : Product::query()
            ->withBestPrice()
            ->search($term)
            ->orderBy('name')
            ->limit(5)
            ->get();

        return response()->json([
            'data' => $products->map(fn (Product $product) => $product->only('name', 'slug', 'cover_image', 'price_cents')),
        ]);
    }

    /** Other products of the same category and genre that can be bought, most popular first. */
    public function similar(string $slug): JsonResponse
    {
        $product = Product::where('slug', $slug)->firstOrFail();

        $similar = Product::query()
            ->withBestPrice()
            ->orderByPopularity()
            ->where('category', $product->category)
            // For a product without a genre this means "also without one".
            ->where('genre', $product->genre)
            ->where('products.id', '!=', $product->id)
            ->whereNotNull('best.price_cents')
            ->orderBy('name')
            ->limit(4)
            ->get();

        return response()->json(['data' => $similar->map->toCard()]);
    }

    public function show(string $slug): JsonResponse
    {
        $product = Product::where('slug', $slug)->firstOrFail();

        // Only the number of keys is read, never their codes.
        $offers = $product->offers()
            ->with('seller')
            ->withCount(['digitalKeys as stock' => fn ($query) => $query->available()])
            ->orderBy('price_cents')
            ->orderBy('id')
            ->get();

        // Only totals are public, never who voted.
        $votes = DB::table('product_votes')->where('product_id', $product->id);

        return response()->json(['data' => [
            'likes' => $votes->clone()->where('is_like', true)->count(),
            'dislikes' => $votes->clone()->where('is_like', false)->count(),
            ...$product->only('name', 'slug', 'category', 'platform', 'region', 'genre', 'developer', 'description', 'cover_image'),
            'offers' => $offers->map(fn (Offer $offer) => [
                ...$offer->only('id', 'price_cents', 'old_price_cents', 'stock'),
                'seller' => $offer->seller->only('name', 'rating'),
            ]),
        ]]);
    }
}
