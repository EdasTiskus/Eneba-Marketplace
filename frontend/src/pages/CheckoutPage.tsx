import { useState, type FormEvent } from 'react';
import { Link, useNavigate } from 'react-router';
import { useQueryClient } from '@tanstack/react-query';
import { ApiError } from '../api/client';
import { createOrder, payOrder } from '../api/orders';
import type { StockProblem } from '../api/types';
import { StatusMessage } from '../components/StatusMessage';
import { useAuth } from '../features/auth/useAuth';
import { useCart } from '../features/cart/useCart';
import { useCartQuote } from '../features/cart/useCartQuote';
import { formatPrice } from '../lib/format';
import cartStyles from './CartPage.module.css';
import styles from './CheckoutPage.module.css';

const TEST_CARDS = {
  success: '4242 4242 4242 4242',
  decline: '4000 0000 0000 0002',
};

type Phase = 'idle' | 'reserving' | 'paying';

// /checkout (signed-in users only). Two API calls on "Pay":
//   1. POST /api/orders           reserve keys, pending order (Idempotency-Key)
//   2. POST /api/orders/{id}/pay  charge the test card
export function CheckoutPage() {
  const { user } = useAuth();
  const cart = useCart();
  const quote = useCartQuote(cart.items);
  const navigate = useNavigate();
  const queryClient = useQueryClient();

  // One idempotency key per checkout ATTEMPT. Retrying the same attempt
  // (e.g. after fixing a mistyped card) reuses it, so the server returns the
  // same pending order instead of reserving keys again. A decline or an
  // expired reservation ends the attempt -> new key for the next one.
  const [attemptKey, setAttemptKey] = useState(() => crypto.randomUUID());
  const [phase, setPhase] = useState<Phase>('idle');
  const [card, setCard] = useState({ number: '', expiry: '', cvc: '' });
  const [error, setError] = useState<ApiError | null>(null);
  const [message, setMessage] = useState<string | null>(null);

  if (cart.items.length === 0) {
    return (
      <div className={cartStyles.empty}>
        <h1>Nothing to check out</h1>
        <Link to="/store">Browse the store</Link>
      </div>
    );
  }
  if (quote.isPending) return <StatusMessage kind="loading" />;
  if (quote.isError) return <StatusMessage kind="error" onRetry={() => quote.refetch()} />;

  const lines = quote.data.items.filter((line) => line.problem !== 'unavailable');
  const titleOf = (offerId: number) => quote.data.items.find((l) => l.offer_id === offerId)?.product?.title ?? 'An item';

  async function pay(event: FormEvent) {
    event.preventDefault();
    setError(null);
    setMessage(null);

    // "12/30" -> month 12, year 2030
    const [mm, yy] = card.expiry.split('/').map((part) => Number(part.trim()));
    const cardInput = { card_number: card.number, exp_month: mm || 0, exp_year: yy ? 2000 + yy : 0, cvc: card.cvc };

    try {
      setPhase('reserving');
      const order = await createOrder(cart.items, attemptKey);

      setPhase('paying');
      const result = await payOrder(order.id, cardInput);

      if (result.status === 'paid') {
        cart.clear();
        queryClient.setQueryData(['order', result.id], result); // the order page shows the keys instantly
        await queryClient.invalidateQueries({ queryKey: ['orders'] });
        navigate(`/orders/${result.id}?new=1`, { replace: true });
        return;
      }

      // Declined: the server already released the keys; the next try is a new order.
      setMessage('Your card was declined. No money was taken and the keys were released. Try another card.');
      setAttemptKey(crypto.randomUUID());
    } catch (err) {
      const apiError = err instanceof ApiError ? err : new ApiError(0, 'Could not reach the server. Please try again.');
      if (apiError.code === 'reservation_expired' || apiError.code === 'payment_failed') {
        setAttemptKey(crypto.randomUUID()); // that order is finished: start a new attempt
      }
      setError(apiError);
    } finally {
      setPhase('idle');
    }
  }

  const soldOut = error?.code === 'insufficient_stock' ? ((error.body.problems as StockProblem[]) ?? []) : [];

  return (
    <div className={cartStyles.page}>
      <h1>Checkout</h1>
      <p className={cartStyles.meta}>Signed in as {user?.email}. Your keys appear right after payment.</p>

      <ul className={cartStyles.lines}>
        {lines.map((line) => (
          <li key={line.offer_id} className={cartStyles.line} style={{ gridTemplateColumns: '1fr auto' }}>
            <div className={cartStyles.info}>
              <span className={cartStyles.title}>
                {Math.min(line.quantity, line.stock)} × {line.product?.title}
              </span>
              <span className={cartStyles.meta}>
                {line.product?.platform} · {line.product?.region} · Sold by {line.seller?.name}
              </span>
            </div>
            <span className={cartStyles.price}>{formatPrice(line.line_total_cents)}</span>
          </li>
        ))}
      </ul>

      <div className={cartStyles.summary}>
        <span>Total</span>
        <span className={cartStyles.total}>{formatPrice(quote.data.total_cents)}</span>
      </div>

      {soldOut.length > 0 && (
        <div className={styles.alert}>
          <p>Sorry, while you were checking out:</p>
          <ul>
            {soldOut.map((p) => (
              <li key={p.offer_id}>
                {titleOf(p.offer_id)}: {p.available === 0 ? 'sold out' : `only ${p.available} left`}
              </li>
            ))}
          </ul>
          <p>Nothing was reserved or charged.</p>
          <Link to="/cart">Update your cart</Link>
        </div>
      )}
      {error && error.code !== 'insufficient_stock' && error.status !== 422 && <p className={styles.alert}>{error.message}</p>}
      {/* 422 on the cart itself (e.g. more than 10 keys); card errors show at their fields. */}
      {error?.field('items') && (
        <div className={styles.alert}>
          <p>{error.field('items')}</p>
          <Link to="/cart">Update your cart</Link>
        </div>
      )}
      {message && <p className={styles.alert}>{message}</p>}

      <form className={styles.card} onSubmit={pay}>
        <div className={styles.cardHeader}>
          <h2>Payment</h2>
          <span className={styles.testBadge}>Test mode, no real money</span>
        </div>

        <div className={styles.testCards}>
          Fill a test card:
          <button type="button" onClick={() => setCard({ number: TEST_CARDS.success, expiry: '12/30', cvc: '123' })}>
            Success
          </button>
          <button type="button" onClick={() => setCard({ number: TEST_CARDS.decline, expiry: '12/30', cvc: '123' })}>
            Decline
          </button>
        </div>

        <label className={styles.field}>
          Card number
          <input inputMode="numeric" autoComplete="cc-number" placeholder="4242 4242 4242 4242" value={card.number}
            onChange={(e) => setCard({ ...card, number: e.target.value })} />
          {error?.field('card_number') && <span className={styles.fieldError}>{error.field('card_number')}</span>}
        </label>

        <div className={styles.row}>
          <label className={styles.field}>
            Expiry (MM/YY)
            <input inputMode="numeric" autoComplete="cc-exp" placeholder="12/30" value={card.expiry}
              onChange={(e) => setCard({ ...card, expiry: e.target.value })} />
            {(error?.field('exp_month') || error?.field('exp_year')) && (
              <span className={styles.fieldError}>{error?.field('exp_month') ?? error?.field('exp_year')}</span>
            )}
          </label>
          <label className={styles.field}>
            CVC
            <input inputMode="numeric" autoComplete="cc-csc" placeholder="123" value={card.cvc}
              onChange={(e) => setCard({ ...card, cvc: e.target.value })} />
            {error?.field('cvc') && <span className={styles.fieldError}>{error.field('cvc')}</span>}
          </label>
        </div>

        <button type="submit" className={cartStyles.checkout} disabled={phase !== 'idle' || soldOut.length > 0}>
          {phase === 'reserving' ? 'Reserving your keys…' : phase === 'paying' ? 'Processing payment…' : `Pay ${formatPrice(quote.data.total_cents)}`}
        </button>
      </form>

      <p className={cartStyles.reassure}>
        <Link to="/cart">Back to cart</Link>
      </p>
    </div>
  );
}
