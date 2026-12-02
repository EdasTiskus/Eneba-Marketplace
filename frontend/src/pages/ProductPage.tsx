import { useState } from 'react';
import { Link, useParams } from 'react-router';
import { ApiError } from '../api/client';
import { useFilters, useProduct } from '../api/catalog';
import type { Offer } from '../api/types';
import { CheckIcon, XIcon } from '../components/Icons';
import { ProductCover } from '../components/ProductCover';
import { StatusMessage } from '../components/StatusMessage';
import { MAX_QUANTITY, useCart } from '../features/cart/useCart';
import { useRegion } from '../features/region/useRegion';
import { WishlistButton } from '../features/wishlist/WishlistButton';
import { formatPrice } from '../lib/format';
import styles from './ProductPage.module.css';

// /products/:slug: product details plus every seller's offer, so the buyer can compare.
export function ProductPage() {
  const { slug = '' } = useParams(); // the :slug part of the URL
  const product = useProduct(slug);

  if (product.isPending) return <StatusMessage kind="loading" />;
  if (product.isError) {
    const notFound = product.error instanceof ApiError && product.error.status === 404;
    return notFound ? (
      <div className={styles.notFound}>
        <h1>Product not found</h1>
        <Link to="/store">Back to the store</Link>
      </div>
    ) : (
      <StatusMessage kind="error" onRetry={() => product.refetch()} />
    );
  }

  const p = product.data;
  // The API sends offers in-stock-first and cheapest-first, so the best deal is offers[0].
  const bestOfferId = p.offers.find((o) => o.in_stock)?.id;

  return (
    <article>
      <Link to="/store" className={styles.back}>
        ← Store
      </Link>

      <div className={styles.hero}>
        <ProductCover title={p.title} platform={p.platform.name} imageUrl={p.cover_image_url} size="large" />

        <div className={styles.info}>
          {/* Title + badges stay together: on phones they sit next to the small cover. */}
          <div className={styles.heading}>
            <h1 className={styles.title}>{p.title}</h1>
            <div className={styles.badges}>
              <span>{p.platform.name}</span>
              <span>{p.region.name}</span>
              <span>{p.type_label}</span>
              {p.release_date && <span>Released {new Date(p.release_date).getFullYear()}</span>}
            </div>
          </div>

          <RegionCheck productRegionCode={p.region.code} productRegionName={p.region.name} />

          <div className={styles.priceBox}>
            {p.price_cents !== null ? (
              <>
                <span className={styles.from}>Best price</span>
                <span className={styles.price}>{formatPrice(p.price_cents)}</span>
                {p.discount_percent !== null && p.discount_percent > 0 && (
                  <span className={styles.discount}>
                    -{p.discount_percent}% vs. <s>{formatPrice(p.list_price_cents)}</s>
                  </span>
                )}
              </>
            ) : (
              <span className={styles.soldOut}>Currently out of stock</span>
            )}
          </div>

          <div className={styles.wishlistRow}>
            <WishlistButton slug={p.slug} title={p.title} variant="inline" />
          </div>

          {p.description && <p className={styles.description}>{p.description}</p>}
        </div>
      </div>

      <section className={styles.offers}>
        <h2>
          {p.offers_count} {p.offers_count === 1 ? 'offer' : 'offers'} from sellers
        </h2>

        <ul className={styles.offerList}>
          {p.offers.map((offer) => (
            <li key={offer.id} className={`${styles.offer} ${offer.in_stock ? '' : styles.offerEmpty}`}>
              <div className={styles.seller}>
                <span className={styles.sellerName}>
                  {offer.seller.name}
                  {offer.id === bestOfferId && <span className={styles.best}>Best deal</span>}
                </span>
                <span className={styles.sellerMeta}>
                  ★ {offer.seller.rating.toFixed(1)} · {offer.seller.completed_sales.toLocaleString('en')} sales
                </span>
              </div>
              <span className={styles.stock}>{offer.in_stock ? `${offer.stock} in stock` : 'Out of stock'}</span>
              <span className={styles.offerPrice}>{formatPrice(offer.price_cents)}</span>
              <AddToCartButton offer={offer} />
            </li>
          ))}
        </ul>
      </section>
    </article>
  );
}

// Can this key be activated where the buyer is? (Region from the header selector.)
// A wrong-region key is the most common reason a game key "doesn't work".
function RegionCheck({ productRegionCode, productRegionName }: { productRegionCode: string; productRegionName: string }) {
  const { region, worksIn } = useRegion();
  const filters = useFilters();
  const buyerRegionName = filters.data?.regions.find((r) => r.code === region)?.name ?? region;
  const ok = worksIn(productRegionCode);

  return (
    <p className={`${styles.regionCheck} ${ok ? styles.regionOk : styles.regionBad}`}>
      {ok ? <CheckIcon size={18} /> : <XIcon size={18} />}
      {ok
        ? productRegionCode === 'global'
          ? `Global key: works in ${buyerRegionName}`
          : `Works in ${buyerRegionName}`
        : `${productRegionName} key: can't be activated in ${buyerRegionName}`}
    </p>
  );
}

// The cart stores only the offer id; never more than the offer's current stock.
function AddToCartButton({ offer }: { offer: Offer }) {
  const cart = useCart();
  const [added, setAdded] = useState(false);
  const inCart = cart.quantityOf(offer.id);
  const atMax = inCart >= Math.min(offer.stock, MAX_QUANTITY);

  if (!offer.in_stock) {
    return (
      <button type="button" className={styles.buy} disabled>
        Out of stock
      </button>
    );
  }

  return (
    <div className={styles.buyBox}>
      <button
        type="button"
        className={styles.buy}
        disabled={atMax}
        onClick={() => {
          cart.add(offer.id, 1, offer.stock);
          setAdded(true);
        }}
      >
        {atMax ? 'Max in cart' : 'Add to cart'}
      </button>
      {(added || inCart > 0) && (
        <Link to="/cart" className={styles.inCart}>
          {inCart} in cart · View cart
        </Link>
      )}
    </div>
  );
}
