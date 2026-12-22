<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    /** Current price and stock of the offers in a buyer's cart. Unknown ids are left out. */
    public function index(Request $request): JsonResponse
    {
        // Up to 50 comma-separated ids, each short enough for the database column.
        $ids = $request->validate(['ids' => ['required', 'string', 'regex:/^\d{1,18}(,\d{1,18}){0,49}$/']])['ids'];

        $offers = Offer::query()
            ->whereIn('id', explode(',', $ids))
            ->with('seller', 'product')
            ->withCount(['digitalKeys as stock' => fn ($query) => $query->available()])
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $offers->map(fn (Offer $offer) => [
            ...$offer->only('id', 'price_cents', 'stock'),
            'seller' => $offer->seller->only('name'),
            'product' => $offer->product->only('name', 'slug', 'cover_image', 'platform', 'region'),
        ])]);
    }
}
