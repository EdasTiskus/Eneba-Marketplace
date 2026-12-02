<?php

namespace App\Services\Checkout;

use App\Enums\KeyStatus;
use App\Enums\OrderStatus;
use App\Models\Offer;
use App\Models\Order;
use App\Models\ProductKey;
use App\Models\User;
use App\Services\Payments\PaymentCard;
use App\Services\Payments\PaymentGateway;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Safe checkout (depth area #2, see docs/ARCHITECTURE.md).
 *
 * Step 1, createOrder: reserve keys for 15 minutes and create a pending order.
 * Step 2, pay: charge the card, then sell the keys (or release them).
 *
 * Guarantees:
 *  - Prices always come from the database, never from the client.
 *  - A key can never be sold twice: keys are locked with SELECT ... FOR UPDATE
 *    SKIP LOCKED inside a transaction; competing checkouts skip locked rows
 *    instead of waiting, and get "out of stock" immediately.
 *  - All-or-nothing: if any line can't be reserved, nothing is.
 *  - Idempotent: the same Idempotency-Key returns the same order; paying a
 *    paid order returns it unchanged.
 *  - No cron needed: an expired reservation simply counts as sellable again
 *    (ProductKey::sellable()), and paying checks the reservation is still ours.
 *  - No hoarding: a user can hold at most MAX_PENDING_ORDERS unpaid orders of
 *    at most MAX_KEYS_PER_ORDER keys, so one account can block at most 30
 *    keys at a time (instead of the whole shop, order after order).
 */
class CheckoutService
{
    public const RESERVATION_MINUTES = 15;

    /** Unpaid orders whose reservation is still running, per user. */
    public const MAX_PENDING_ORDERS = 3;

    /** Keys in one order, all lines together (checked in CreateOrderRequest). */
    public const MAX_KEYS_PER_ORDER = 10;

    public function __construct(private readonly PaymentGateway $gateway) {}

    /**
     * @param  list<array{offer_id: int, quantity: int}>  $items
     * @return array{0: Order, 1: bool} the order, and whether it was newly created
     */
    public function createOrder(User $user, array $items, string $idempotencyKey): array
    {
        // Same key again (double click, network retry): return the existing order.
        if ($existing = $this->findByKey($user, $idempotencyKey)) {
            return [$existing, false];
        }

        try {
            $order = DB::transaction(fn () => $this->reserveAndCreate($user, $items, $idempotencyKey));
        } catch (UniqueConstraintViolationException) {
            // Two identical requests arrived at the same moment: the UNIQUE
            // (user_id, idempotency_key) index let only one insert through.
            // Our transaction was rolled back; return the winner's order.
            return [$this->findByKey($user, $idempotencyKey) ?? throw new \LogicException('Idempotent order vanished'), false];
        }

        return [$order, true];
    }

    /**
     * Charge the card for a pending order.
     *
     * @throws OrderNotPayableException
     */
    public function pay(Order $order, PaymentCard $card): Order
    {
        // The transaction RETURNS the outcome instead of throwing inside it:
        // releasing the keys of an expired order must be committed, and an
        // exception inside DB::transaction would roll that back.
        [$order, $problem] = DB::transaction(function () use ($order, $card) {
            // Lock the order row: two simultaneous "pay" requests for the same
            // order run one after the other, so the card is charged once.
            $order = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($order->status === OrderStatus::Paid) {
                return [$order, null];   // already paid: idempotent success
            }
            if ($order->status !== OrderStatus::Pending) {
                return [$order, $order->status === OrderStatus::Expired ? 'reservation_expired' : 'payment_failed'];
            }

            $itemIds = $order->items()->pluck('id');
            $quantity = (int) $order->items()->sum('quantity');

            // Are all our keys still reserved for us and not expired? (After
            // expiry another buyer may have taken them: they then point at
            // another order line and aren't counted here.)
            $heldKeyIds = ProductKey::query()
                ->whereIn('order_item_id', $itemIds)
                ->where('status', KeyStatus::Reserved->value)
                ->where('reserved_until', '>', now())
                ->lockForUpdate()
                ->pluck('id');

            if ($heldKeyIds->count() !== $quantity) {
                $this->releaseKeys($itemIds);
                $order->update(['status' => OrderStatus::Expired, 'failure_reason' => 'reservation_expired']);

                return [$order, 'reservation_expired'];
            }

            // NOTE: the fake gateway answers instantly, so calling it while the
            // rows are locked is fine. With a real provider (seconds of network
            // latency) we'd mark the order "processing", commit, call the
            // provider outside the transaction, then finish in a new transaction.
            $result = $this->gateway->charge($order->total_cents, $order->currency, $card, $order->id);

            if ($result->succeeded) {
                ProductKey::query()->whereIn('id', $heldKeyIds)->update([
                    'status' => KeyStatus::Sold->value,
                    'reserved_until' => null,
                    'updated_at' => now(),
                ]);
                $order->update([
                    'status' => OrderStatus::Paid,
                    'paid_at' => now(),
                    'payment_reference' => $result->reference,
                ]);

                return [$order, null];
            }

            // Declined: give the keys back to the shop immediately.
            $this->releaseKeys($itemIds);
            $order->update(['status' => OrderStatus::Failed, 'failure_reason' => $result->failureReason]);

            return [$order, null];
        });

        if ($problem !== null) {
            throw new OrderNotPayableException($problem);
        }

        return $order;
    }

    private function reserveAndCreate(User $user, array $items, string $idempotencyKey): Order
    {
        // Lock this user's row first: two checkouts by the SAME user now run
        // one after the other, so both can't see "2 pending" and create a 4th
        // and 5th order. Other users aren't blocked (different rows).
        User::query()->whereKey($user->getKey())->lockForUpdate()->first();

        $pending = $user->orders()
            ->where('status', OrderStatus::Pending->value)
            ->where('reserved_until', '>', now())   // expired ones no longer hold keys
            ->count();
        if ($pending >= self::MAX_PENDING_ORDERS) {
            throw new TooManyPendingOrdersException;
        }

        // Current prices from the database (the client only sent ids + quantities).
        $offers = Offer::query()
            ->with(['product', 'seller'])
            ->whereIn('id', array_column($items, 'offer_id'))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $reservations = [];
        $problems = [];

        foreach ($items as $item) {
            $offer = $offers->get($item['offer_id']);
            if (! $offer) {
                $problems[] = ['offer_id' => $item['offer_id'], 'requested' => $item['quantity'], 'available' => 0];

                continue;
            }

            // THE critical query. FOR UPDATE locks the chosen rows until our
            // transaction ends; SKIP LOCKED makes a competing checkout skip rows
            // that are locked right now instead of waiting for us.
            $keyIds = ProductKey::query()
                ->sellable()
                ->where('offer_id', $offer->id)
                ->orderBy('id')
                ->limit($item['quantity'])
                ->lock('for update skip locked')
                ->pluck('id');

            if ($keyIds->count() < $item['quantity']) {
                $problems[] = ['offer_id' => $offer->id, 'requested' => $item['quantity'], 'available' => $keyIds->count()];

                continue;
            }

            $reservations[] = ['offer' => $offer, 'quantity' => $item['quantity'], 'keyIds' => $keyIds];
        }

        // All-or-nothing: throwing here rolls back the transaction, which also
        // releases every row lock taken above.
        if ($problems) {
            throw new InsufficientStockException($problems);
        }

        $reservedUntil = now()->addMinutes(self::RESERVATION_MINUTES);
        $total = array_sum(array_map(fn ($r) => $r['offer']->price_cents * $r['quantity'], $reservations));

        $order = Order::create([
            'user_id' => $user->id,
            'status' => OrderStatus::Pending,
            'total_cents' => $total,
            'currency' => 'EUR',
            'idempotency_key' => $idempotencyKey,
            'reserved_until' => $reservedUntil,
        ]);

        foreach ($reservations as $r) {
            $item = $order->items()->create([
                'offer_id' => $r['offer']->id,
                'product_id' => $r['offer']->product_id,
                'product_title' => $r['offer']->product->title,
                'seller_name' => $r['offer']->seller->name,
                'unit_price_cents' => $r['offer']->price_cents,
                'quantity' => $r['quantity'],
            ]);

            ProductKey::query()->whereIn('id', $r['keyIds'])->update([
                'status' => KeyStatus::Reserved->value,
                'reserved_until' => $reservedUntil,
                'order_item_id' => $item->id,
                'updated_at' => now(),
            ]);
        }

        return $order;
    }

    /** Give an order's still-reserved keys back to the shop. */
    private function releaseKeys(Collection $orderItemIds): void
    {
        ProductKey::query()
            ->whereIn('order_item_id', $orderItemIds)
            ->where('status', KeyStatus::Reserved->value)
            ->update([
                'status' => KeyStatus::Available->value,
                'reserved_until' => null,
                'order_item_id' => null,
                'updated_at' => now(),
            ]);
    }

    private function findByKey(User $user, string $idempotencyKey): ?Order
    {
        return $user->orders()->where('idempotency_key', $idempotencyKey)->first();
    }
}
