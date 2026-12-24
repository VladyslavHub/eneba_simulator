<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class CheckoutTestCase extends TestCase
{
    /** A user with enough demo money for any test cart. */
    protected function buyer(int $balance = 100_000): User
    {
        return User::factory()->create(['balance_cents' => $balance]);
    }

    /** An offer with this many free keys. */
    protected function offer(int $keys, int $price = 1000): Offer
    {
        $name = Str::random(8);
        $product = Product::forceCreate([
            'name' => $name, 'slug' => strtolower($name), 'platform' => 'Steam', 'region' => 'Global',
            'genre' => 'RPG', 'description' => 'A game.', 'cover_image' => '/c.svg',
        ]);
        $seller = Seller::forceCreate(['name' => 'Seller '.$name, 'rating' => 4.5]);
        $offer = Offer::forceCreate(['product_id' => $product->id, 'seller_id' => $seller->id, 'price_cents' => $price]);

        foreach (range(1, $keys) as $i) {
            $offer->digitalKeys()->forceCreate(['offer_id' => $offer->id, 'code' => 'CODE-'.Str::random(10)]);
        }

        return $offer;
    }

    protected function cart(Offer $offer, int $quantity = 1): array
    {
        return ['items' => [['offer_id' => $offer->id, 'quantity' => $quantity]]];
    }
}
