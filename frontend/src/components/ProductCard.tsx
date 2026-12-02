import { Link } from 'react-router';
import type { ProductSummary } from '../api/types';
import { WishlistButton } from '../features/wishlist/WishlistButton';
import { formatPrice } from '../lib/format';
import { ProductCover } from './ProductCover';
import styles from './ProductCard.module.css';

// One product in a grid or row, in Eneba's card layout: cover with a platform
// strip, title, region, "From <list price> -X%", then the big price.
export function ProductCard({ product }: { product: ProductSummary }) {
  const hasDiscount = product.price_cents !== null && product.discount_percent !== null && product.discount_percent > 0;

  return (
    <Link to={`/products/${product.slug}`} className={styles.card}>
      <div className={styles.coverWrap}>
        <ProductCover title={product.title} platform={product.platform.name} imageUrl={product.cover_image_url} showPlatform={false} />
        <span className={styles.platformStrip}>{product.platform.name}</span>
        <WishlistButton slug={product.slug} title={product.title} />
      </div>

      <div className={styles.body}>
        <h3 className={styles.title}>
          {product.title}
          {product.type !== 'game' && <span className={styles.type}> · {product.type_label}</span>}
        </h3>
        <span className={styles.region}>{product.region.name}</span>

        {product.price_cents !== null ? (
          <div className={styles.priceBlock}>
            <p className={styles.fromRow}>
              From
              {hasDiscount && (
                <>
                  {' '}
                  <s>{formatPrice(product.list_price_cents)}</s>
                  <span className={styles.discount}>-{product.discount_percent}%</span>
                </>
              )}
            </p>
            <p className={styles.price}>{formatPrice(product.price_cents)}</p>
          </div>
        ) : (
          <p className={styles.soldOut}>Out of stock</p>
        )}
      </div>
    </Link>
  );
}
