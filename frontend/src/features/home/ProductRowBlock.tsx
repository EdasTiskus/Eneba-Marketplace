import { Link } from 'react-router';
import { useBlockData, type BestSeller, type HomeSection } from '../../api/home';
import { ProductCard } from '../../components/ProductCard';
import styles from './HomeBlocks.module.css';

// A titled row of product cards. Used for "deals" and "best_sellers": the
// content differs only by the endpoint it comes from (DealsService /
// BestSellersService on the backend).
export function ProductRowBlock({ section }: { section: HomeSection }) {
  const products = useBlockData<BestSeller[]>(section.source);

  if (products.isError) return null; // a failing block doesn't break the page
  if (!products.isPending && products.data.length === 0) return null;

  const seeAll = section.type === 'deals' ? '/store?sort=discount&in_stock=1' : '/store';

  return (
    <section className={styles.row}>
      <div className={styles.rowHeader}>
        <h2>{section.title}</h2>
        <Link to={seeAll}>See all →</Link>
      </div>

      {products.isPending ? (
        <div className={styles.cards}>
          {Array.from({ length: 4 }, (_, i) => (
            <div key={i} className={`${styles.cardSkeleton} ${styles.skeleton}`} />
          ))}
        </div>
      ) : (
        <div className={styles.cards}>
          {products.data.map((product) => (
            <div key={product.slug} className={styles.cardSlot}>
              <ProductCard product={product} />
              {product.units_sold_30d > 0 && <span className={styles.soldBadge}>{product.units_sold_30d} sold this month</span>}
            </div>
          ))}
        </div>
      )}
    </section>
  );
}
