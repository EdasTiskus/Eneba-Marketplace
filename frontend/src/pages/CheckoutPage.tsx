import { Link } from 'react-router';
import { StatusMessage } from '../components/StatusMessage';
import { useAuth } from '../features/auth/useAuth';
import { useCart } from '../features/cart/useCart';
import { useCartQuote } from '../features/cart/useCartQuote';
import { formatPrice } from '../lib/format';
import styles from './CartPage.module.css';

// /checkout (signed-in users only, see RequireAuth in main.tsx).
// For now: the server-priced order summary. Payment, key reservation and key
// delivery are the next step (POST /api/orders + /pay, docs/ARCHITECTURE.md).
export function CheckoutPage() {
  const { user } = useAuth();
  const cart = useCart();
  const quote = useCartQuote(cart.items);

  if (cart.items.length === 0) {
    return (
      <div className={styles.empty}>
        <h1>Nothing to check out</h1>
        <Link to="/store">Browse the store</Link>
      </div>
    );
  }
  if (quote.isPending) return <StatusMessage kind="loading" />;
  if (quote.isError) return <StatusMessage kind="error" onRetry={() => quote.refetch()} />;

  return (
    <div className={styles.page}>
      <h1>Checkout</h1>
      <p className={styles.meta}>Signed in as {user?.email}. Keys will appear in your order history after payment.</p>

      <ul className={styles.lines}>
        {quote.data.items
          .filter((line) => line.problem !== 'unavailable')
          .map((line) => (
            <li key={line.offer_id} className={styles.line} style={{ gridTemplateColumns: '1fr auto' }}>
              <div className={styles.info}>
                <span className={styles.title}>
                  {Math.min(line.quantity, line.stock)} × {line.product?.title}
                </span>
                <span className={styles.meta}>
                  {line.product?.platform} · {line.product?.region} · Sold by {line.seller?.name}
                </span>
              </div>
              <span className={styles.price}>{formatPrice(line.line_total_cents)}</span>
            </li>
          ))}
      </ul>

      <div className={styles.summary}>
        <span>Total</span>
        <span className={styles.total}>{formatPrice(quote.data.total_cents)}</span>
      </div>

      <button type="button" className={styles.checkout} disabled title="Payment is the next step">
        Pay (coming next)
      </button>
      <p className={styles.reassure}>
        <Link to="/cart">Back to cart</Link>
      </p>
    </div>
  );
}
