import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router';
import { useFilters } from '../api/catalog';
import { ProductCover } from '../components/ProductCover';
import { useRegion } from '../features/region/useRegion';
import { StatusMessage } from '../components/StatusMessage';
import { MAX_QUANTITY, useCart } from '../features/cart/useCart';
import { useCartQuote } from '../features/cart/useCartQuote';
import { formatPrice } from '../lib/format';
import styles from './CartPage.module.css';

// /cart: the browser cart, priced with CURRENT server data on every visit.
export function CartPage() {
  const cart = useCart();
  const quote = useCartQuote(cart.items);
  const navigate = useNavigate();
  const [notices, setNotices] = useState<string[]>([]);
  // Same region check as the product page: can each key be activated where
  // the buyer is? (A warning only: buying a key for another region is allowed.)
  const { region, worksIn } = useRegion();
  const filters = useFilters();
  const buyerRegionName = filters.data?.regions.find((r) => r.code === region)?.name ?? region;

  // Stock shrank since the item was added -> lower the quantity to what's
  // available, and say so instead of changing it silently.
  // (An effect is right here: it syncs our cart with data from the server.)
  useEffect(() => {
    if (!quote.data) return;
    const reduced = quote.data.items.filter((line) => line.problem === 'insufficient_stock' && line.stock > 0);
    if (reduced.length === 0) return;
    reduced.forEach((line) => cart.setQuantity(line.offer_id, line.stock));
    // Rule exception on purpose: this effect syncs local state with a server
    // response (the documented use of effects); there is no event to do it in.
    // oxlint-disable-next-line react/set-state-in-effect
    setNotices(
      reduced.map((line) => `Only ${line.stock} left of ${line.product?.title} from ${line.seller?.name}: quantity reduced to ${line.stock}.`),
    );
    // eslint-disable-next-line react-hooks/exhaustive-deps -- run when a new quote arrives
  }, [quote.data]);

  if (cart.items.length === 0) {
    return (
      <div className={styles.empty}>
        <h1>Your cart is empty</h1>
        <Link to="/store">Browse the store</Link>
      </div>
    );
  }
  if (quote.isPending) return <StatusMessage kind="loading" />;
  if (quote.isError) return <StatusMessage kind="error" message="Could not check prices and stock." onRetry={() => quote.refetch()} />;

  const { items, total_cents, has_problems } = quote.data;
  const unavailable = items.filter((line) => line.problem === 'unavailable');

  return (
    <div className={styles.page}>
      <h1>Cart</h1>

      {notices.map((notice) => (
        <p key={notice} className={styles.notice}>
          {notice}
        </p>
      ))}

      <ul className={`${styles.lines} ${quote.isPlaceholderData ? styles.stale : ''}`}>
        {items.map((line) => (
          <li key={line.offer_id} className={`${styles.line} ${line.problem === 'unavailable' ? styles.lineUnavailable : ''}`}>
            <div className={styles.cover}>
              {line.product && <ProductCover title={line.product.title} platform={line.product.platform} imageUrl={line.product.cover_image_url} />}
            </div>

            <div className={styles.info}>
              {line.product ? (
                <Link to={`/products/${line.product.slug}`} className={styles.title}>
                  {line.product.title}
                </Link>
              ) : (
                <span className={styles.title}>Unknown item</span>
              )}
              <span className={styles.meta}>
                {line.product && `${line.product.platform} · ${line.product.region} · `}
                {line.seller ? `Sold by ${line.seller.name}` : ''}
              </span>
              {line.problem === 'unavailable' && <span className={styles.problem}>No longer available. Please remove it.</span>}
              {line.product && line.problem !== 'unavailable' && !worksIn(line.product.region_code) && (
                <span className={styles.problem}>
                  {line.product.region} key: can't be activated in {buyerRegionName}
                </span>
              )}
            </div>

            {line.problem !== 'unavailable' && (
              <label className={styles.quantity}>
                <span className="visually-hidden">Quantity</span>
                <select value={Math.min(line.quantity, line.stock)} onChange={(e) => cart.setQuantity(line.offer_id, Number(e.target.value))}>
                  {/* Never offer more than is in stock (and the per-line maximum). */}
                  {Array.from({ length: Math.min(line.stock, MAX_QUANTITY) }, (_, i) => i + 1).map((n) => (
                    <option key={n} value={n}>
                      {n}
                    </option>
                  ))}
                </select>
              </label>
            )}

            <span className={styles.price}>
              {line.problem === 'unavailable' ? '—' : formatPrice(line.line_total_cents)}
              {line.price_cents !== null && line.quantity > 1 && line.problem !== 'unavailable' && (
                <small>{formatPrice(line.price_cents)} each</small>
              )}
            </span>

            <button type="button" className={styles.remove} onClick={() => cart.remove(line.offer_id)} aria-label="Remove from cart">
              ✕
            </button>
          </li>
        ))}
      </ul>

      <div className={styles.summary}>
        <span>Total</span>
        <span className={styles.total}>{formatPrice(total_cents)}</span>
      </div>

      {unavailable.length > 0 && <p className={styles.problem}>Remove unavailable items to continue.</p>}

      <button
        type="button"
        className={styles.checkout}
        disabled={has_problems && unavailable.length > 0}
        onClick={() => navigate('/checkout')} // guests are sent to sign in, then back here
      >
        Proceed to checkout
      </button>
      <p className={styles.reassure}>Prices and stock are checked again when you pay.</p>
    </div>
  );
}
