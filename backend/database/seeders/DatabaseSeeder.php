<?php

namespace Database\Seeders;

use App\Models\HomepageBlock;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Production runs this on every start, so it must not use factories or fake(): those are dev-only packages.
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (Product::exists()) {
            return;
        }

        // A fixed seed gives the same "random" catalog every time (key codes excepted).
        mt_srand(2026);

        // All or nothing: a half-seeded database would be skipped on the next run.
        DB::transaction(function () {
            $offers = $this->seedCatalog($this->seedSellers());
            $this->seedPaidOrders($offers);
            $this->seedHomepageBlocks();
        });
    }

    private function seedSellers(): Collection
    {
        $ratings = [
            'KeyHarbor' => 4.9, 'PixelVault' => 4.7, 'GameGrove' => 4.5, 'CodeCourier' => 4.8,
            'LootLane' => 4.2, 'DigiDepot' => 4.6, 'NightMarket Keys' => 3.9, 'TurboCodes' => 4.4,
        ];

        return collect($ratings)->map(fn (float $rating, string $name) => Seller::create([
            'name' => $name,
            'rating' => $rating,
        ]))->values();
    }

    /** Creates each game with 1 to 4 offers and their unsold keys. */
    private function seedCatalog(Collection $sellers): Collection
    {
        $offers = collect();

        foreach (require __DIR__.'/games.php' as [$name, $platform, $region, $genre, $description]) {
            $slug = Str::slug($name);
            $product = Product::create(compact('name', 'slug', 'platform', 'region', 'genre', 'description') + [
                'cover_image' => "/covers/{$slug}.svg",
            ]);
            $basePrice = mt_rand(5, 60) * 100 - 1;
            $firstSeller = mt_rand(0, $sellers->count() - 1);
            $offerCount = mt_rand(1, 4);

            for ($i = 0; $i < $offerCount; $i++) {
                $price = $basePrice + $i * mt_rand(50, 300);
                $offer = $product->offers()->create([
                    'seller_id' => $sellers[($firstSeller + $i) % $sellers->count()]->id,
                    'price_cents' => $price,
                    // About one offer in four is a deal.
                    'old_price_cents' => mt_rand(1, 4) === 1 ? (int) round($price * mt_rand(120, 180) / 100) : null,
                ]);
                // About one offer in eight is out of stock.
                $this->createKeys($offer, mt_rand(1, 8) === 1 ? 0 : mt_rand(2, 8));
                $offers->push($offer);
            }
        }

        return $offers;
    }

    /** Past sales, so the best sellers block has something to count. */
    private function seedPaidOrders(Collection $offers): void
    {
        $buyer = User::create([
            'name' => 'Demo Buyer',
            'email' => 'demo-buyer@example.com',
            // Nobody needs to sign in as this user.
            'password' => Str::random(40),
        ]);

        for ($i = 0; $i < 60; $i++) {
            // Taking the lower of two picks favours some games, which gives a clear ranking.
            $offer = $offers[min(mt_rand(0, $offers->count() - 1), mt_rand(0, $offers->count() - 1))];
            $quantity = mt_rand(1, 3);

            $order = $buyer->orders()->create(['status' => 'paid', 'total_cents' => $offer->price_cents * $quantity]);
            $item = $order->items()->create([
                'offer_id' => $offer->id,
                'quantity' => $quantity,
                'price_cents' => $offer->price_cents,
            ]);
            $this->createKeys($offer, $quantity, ['status' => 'sold', 'order_item_id' => $item->id]);
        }
    }

    /** The codes are made up, but this repository is public, so they must not be predictable from the fixed seed. */
    private function createKeys(Offer $offer, int $count, array $attributes = ['status' => 'free']): void
    {
        for ($i = 0; $i < $count; $i++) {
            $code = implode('-', str_split(strtoupper(Str::random(15)), 5));
            $offer->digitalKeys()->create(['code' => $code] + $attributes);
        }
    }

    private function seedHomepageBlocks(): void
    {
        HomepageBlock::create([
            'type' => 'banner',
            'title' => 'Winter key sale',
            'position' => 1,
            'banner_content' => 'Digital game keys from several sellers, delivered as soon as you pay.',
        ]);
        HomepageBlock::create(['type' => 'genres', 'title' => 'Browse by genre', 'position' => 2]);
        HomepageBlock::create(['type' => 'best_sellers', 'title' => 'Best sellers', 'position' => 3]);
        HomepageBlock::create(['type' => 'deals', 'title' => 'Deals', 'position' => 4]);
    }
}
