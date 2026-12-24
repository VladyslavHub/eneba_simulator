<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** The signed-in user's wishlist and votes. Every query is limited to that user's own rows. */
class MyProductController extends Controller
{
    public function wishlist(Request $request): JsonResponse
    {
        $products = Product::query()
            ->withBestPrice()
            ->join('wishlist_items', 'wishlist_items.product_id', '=', 'products.id')
            ->where('wishlist_items.user_id', $request->user()->id)
            ->orderByDesc('wishlist_items.id')
            ->get();

        return response()->json(['data' => $products->map->toCard()]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $row = $this->row($request, $slug);
        $isLike = DB::table('product_votes')->where($row)->value('is_like');

        return response()->json(['data' => [
            'wishlisted' => DB::table('wishlist_items')->where($row)->exists(),
            'vote' => $isLike === null ? null : ($isLike ? 'like' : 'dislike'),
        ]]);
    }

    // Both setters take the wanted state, not "toggle", so a repeated request changes nothing.
    // Each is a single SQL statement, so parallel requests cannot collide either.

    public function setWishlisted(Request $request, string $slug): Response
    {
        $wanted = $request->validate(['wishlisted' => ['required', 'boolean']])['wishlisted'];
        $row = $this->row($request, $slug);

        if ($wanted) {
            DB::table('wishlist_items')->insertOrIgnore($row);
        } else {
            DB::table('wishlist_items')->where($row)->delete();
        }

        return response()->noContent();
    }

    public function setVote(Request $request, string $slug): Response
    {
        abort_unless($request->user()->hasVerifiedEmail(), 403, 'Verify your email address to vote.');

        // "present": null takes the vote back, but a forgotten field must not.
        $vote = $request->validate(['vote' => ['present', 'nullable', Rule::in(['like', 'dislike'])]])['vote'];
        $row = $this->row($request, $slug);

        if ($vote === null) {
            DB::table('product_votes')->where($row)->delete();
        } else {
            DB::table('product_votes')->upsert($row + ['is_like' => $vote === 'like'], ['user_id', 'product_id'], ['is_like']);
        }

        return response()->noContent();
    }

    private function row(Request $request, string $slug): array
    {
        return ['user_id' => $request->user()->id, 'product_id' => Product::where('slug', $slug)->firstOrFail()->id];
    }
}
