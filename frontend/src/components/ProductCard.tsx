import { Link } from 'react-router';
import type { ProductSummary } from '../api/types';
import { formatPrice } from '../lib/format';
import { ProductCover } from './ProductCover';
import styles from './ProductCard.module.css';

// One product in the catalog grid. The whole card links to the product page.
export function ProductCard({ product }: { product: ProductSummary }) {
  return (
    <Link to={`/products/${product.slug}`} className={styles.card}>
      <div className={styles.coverWrap}>
        <ProductCover title={product.title} platform={product.platform.name} imageUrl={product.cover_image_url} />
        {product.discount_percent !== null && product.discount_percent > 0 && (
          <span className={styles.discount}>-{product.discount_percent}%</span>
        )}
      </div>

      <div className={styles.body}>
        <h3 className={styles.title}>{product.title}</h3>
        <p className={styles.meta}>
          {product.platform.name} · {product.region.name}
          {product.type !== 'game' && <> · {product.type_label}</>}
        </p>

        {product.price_cents !== null ? (
          <p className={styles.priceRow}>
            <span className={styles.from}>From</span>
            <span className={styles.price}>{formatPrice(product.price_cents)}</span>
            {product.price_cents < product.list_price_cents && (
              <s className={styles.listPrice}>{formatPrice(product.list_price_cents)}</s>
            )}
          </p>
        ) : (
          <p className={styles.soldOut}>Out of stock</p>
        )}
      </div>
    </Link>
  );
}
