<?php

namespace App\Http\Controllers;

use App\Models\DigitalKey;
use App\Models\Offer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const MAX_PER_OFFER = 5;

    // The money is free demo money, so without these one account could "buy" the whole shop.
    private const MAX_PER_ORDER = 10;

    private const MAX_PAID_PER_DAY = 20;

    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()->orders()
            ->with('items.offer.seller', 'items.offer.product', 'items.digitalKeys')
            ->latest()
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $orders->map($this->orderData(...))]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        // Searching only the user's own orders makes other people's orders a 404.
        return $this->orderResponse($request->user()->orders()->findOrFail($id));
    }

    /** Reserves keys for the cart. Either every line is reserved or nothing changes. */
    public function store(Request $request): JsonResponse
    {
        $quantities = $this->validatedQuantities($request);

        $order = DB::transaction(function () use ($request, $quantities) {
            // Locking the user makes one account's checkouts run one at a time,
            // so two parallel requests cannot each keep a reservation.
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $this->releasePendingOrders($user);
            $this->abortIfOverDailyLimit($user, $quantities->sum());

            // Prices come from the database, never from the browser.
            $prices = Offer::whereIn('id', $quantities->keys())->pluck('price_cents', 'id');
            $order = $user->orders()->forceCreate([
                'status' => 'pending',
                'total_cents' => $quantities->map(fn (int $quantity, int $id) => $quantity * $prices[$id])->sum(),
            ]);

            foreach ($quantities as $offerId => $quantity) {
                $this->reserve($order, $offerId, $quantity, $prices[$offerId]);
            }

            return $order;
        });

        return $this->orderResponse($order, 201);
    }

    /** Pays from the buyer's balance. */
    public function pay(Request $request, string $id): JsonResponse
    {
        // A page loaded before this change sends an outcome. Its "decline" button must not charge.
        $request->validate(['outcome' => 'prohibited']);

        $order = DB::transaction(function () use ($request, $id) {
            // The same lock as in checkout, taken first in both: payments and checkouts of one
            // account run one at a time, so the daily limit and the balance cannot be passed by a race.
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            // A second payment of the same order waits here, then sees it is no longer pending.
            $order = $user->orders()->lockForUpdate()->findOrFail($id);
            $this->abortUnlessPayable($order);

            $keys = $this->lockHeldKeys($order);
            $this->abortIfOverDailyLimit($user, (int) $order->items()->sum('quantity'));
            abort_if($user->balance_cents < $order->total_cents, 409, 'Not enough balance. Top up and try again.');

            $user->decrement('balance_cents', $order->total_cents);
            DigitalKey::whereKey($keys)->update(['status' => 'sold', 'reserved_until' => null]);
            $order->forceFill(['status' => 'paid'])->save();

            return $order;
        });

        return $this->orderResponse($order);
    }

    /** Cancels an unpaid order and puts its keys back on sale. */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $order = DB::transaction(function () use ($request, $id) {
            // Locked like a payment, so an order cannot be paid and cancelled at once.
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $order = $user->orders()->lockForUpdate()->findOrFail($id);
            abort_if($order->status !== 'pending', 409, 'This order can no longer be cancelled.');
            $this->release($order);

            return $order;
        });

        return $this->orderResponse($order);
    }

    /** The cart as offer id => quantity, with repeated offers added together. */
    private function validatedQuantities(Request $request): Collection
    {
        $items = $request->validate([
            'items' => ['required', 'array', 'list', 'max:10'],
            'items.*' => ['required', 'array'],
            'items.*.offer_id' => ['bail', 'required', 'integer', 'exists:offers,id'],
            'items.*.quantity' => ['required', 'integer', 'between:1,'.self::MAX_PER_OFFER],
        ])['items'];

        // Cast first: "7" and "+7" are the same offer.
        $quantities = collect($items)
            ->groupBy(fn (array $line) => (int) $line['offer_id'])
            ->map(fn (Collection $lines) => (int) $lines->sum('quantity'));

        if ($quantities->max() > self::MAX_PER_OFFER) {
            throw ValidationException::withMessages(['items' => 'At most '.self::MAX_PER_OFFER.' keys of one offer.']);
        }

        if ($quantities->sum() > self::MAX_PER_ORDER) {
            throw ValidationException::withMessages(['items' => 'At most '.self::MAX_PER_ORDER.' keys in one order.']);
        }

        return $quantities;
    }

    /** Call with the user row locked. */
    private function abortIfOverDailyLimit(User $user, int $wanted): void
    {
        // A paid order never changes again, so updated_at is when it was paid.
        $paid = $user->orders()->where('status', 'paid')->where('updated_at', '>', now()->subDay())->select('id');
        $left = max(0, self::MAX_PAID_PER_DAY - (int) OrderItem::whereIn('order_id', $paid)->sum('quantity'));

        abort_if($wanted > $left, 409, 'You can buy at most '.self::MAX_PAID_PER_DAY." keys in 24 hours. You can buy {$left} more now.");
    }

    private function reserve(Order $order, int $offerId, int $quantity, int $price): void
    {
        // FOR UPDATE locks the chosen rows until the transaction ends, so no one else can take them.
        // SKIP LOCKED passes over keys another checkout is taking right now, instead of waiting for them:
        // buyers do not queue up, and two of them never get the same key.
        $keys = DigitalKey::where('offer_id', $offerId)
            ->available()
            ->orderBy('id')
            ->limit($quantity)
            ->lock('FOR UPDATE SKIP LOCKED')
            ->pluck('id');

        if ($keys->count() < $quantity) {
            // Throwing rolls the whole transaction back, including lines reserved before this one.
            abort(response()->json([
                'message' => 'Not enough keys in stock.',
                'offer_id' => $offerId,
                'available' => $keys->count(),
            ], 409));
        }

        $item = $order->items()->forceCreate([
            'offer_id' => $offerId,
            'quantity' => $quantity,
            'price_cents' => $price,
        ]);
        DigitalKey::whereKey($keys)->update([
            'status' => 'reserved',
            'order_item_id' => $item->id,
            'reserved_until' => $order->expiresAt(),
        ]);
    }

    /** A new checkout replaces the old one, so one account cannot hoard stock. */
    private function releasePendingOrders(User $user): void
    {
        // Locked, so an order that is being paid right now finishes first and is then left alone.
        $user->orders()->where('status', 'pending')->lockForUpdate()->get()->each($this->release(...));
    }

    /** Frees the order's keys and marks it failed. */
    private function release(Order $order): void
    {
        // Keys that another buyer took over after expiry point to their order, so they are not touched.
        DigitalKey::whereIn('order_item_id', $order->items()->select('id'))
            ->update(['status' => 'free', 'order_item_id' => null, 'reserved_until' => null]);

        $order->forceFill(['status' => 'failed'])->save();
    }

    private function abortUnlessPayable(Order $order): void
    {
        abort_if($order->status !== 'pending', 409, 'This order can no longer be paid.');
        abort_if($order->expiresAt()->isPast(), 409, 'The reservation has expired.');
    }

    /** Locks the order's keys and checks that none was taken over by another buyer. */
    private function lockHeldKeys(Order $order): Collection
    {
        $keys = DigitalKey::whereIn('order_item_id', $order->items()->select('id'))
            ->where('status', 'reserved')
            ->lockForUpdate()
            ->pluck('id');

        abort_if($keys->count() !== (int) $order->items()->sum('quantity'), 409, 'The reservation has expired.');

        return $keys;
    }

    private function orderResponse(Order $order, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $this->orderData($order)], $status);
    }

    private function orderData(Order $order): array
    {
        $order->loadMissing('items.offer.seller', 'items.offer.product', 'items.digitalKeys');

        return [
            ...$order->only('id', 'status', 'total_cents'),
            'created_at' => $order->created_at->toIso8601String(),
            'expires_at' => $order->status === 'pending' ? $order->expiresAt()->toIso8601String() : null,
            'items' => $order->items->sortBy('id')->values()->map(fn (OrderItem $item) => [
                ...$item->only('offer_id', 'quantity', 'price_cents'),
                'seller' => $item->offer->seller->only('name'),
                'product' => $item->offer->product->only('name', 'slug', 'cover_image', 'platform'),
                // The codes are what the buyer pays for: only a paid order shows them.
                'keys' => $order->status === 'paid' ? $item->digitalKeys->sortBy('id')->pluck('code') : [],
            ]),
        ];
    }
}
