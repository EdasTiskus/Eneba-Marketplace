import { Link } from 'react-router';
import { useProductsBySlugs } from '../api/catalog';
import { ProductCard } from '../components/ProductCard';
import { StatusMessage } from '../components/StatusMessage';
import { useWishlist } from '../features/wishlist/useWishlist';
import storeStyles from './StorePage.module.css';

// /wishlist: saved products, loaded in ONE request (?slugs=a,b,c).
export function WishlistPage() {
  const wishlist = useWishlist();
  const products = useProductsBySlugs(wishlist.slugs);

  if (wishlist.slugs.length === 0) {
    return (
      <div className={storeStyles.empty}>
        <h1>Your wishlist is empty</h1>
        <p>Tap the heart on any product to save it here.</p>
        <Link to="/store">Browse the store</Link>
      </div>
    );
  }
  if (products.isPending) return <StatusMessage kind="loading" />;
  if (products.isError) return <StatusMessage kind="error" onRetry={() => products.refetch()} />;

  // Keep the order the user saved them in (newest first), not the API's order.
  const bySlug = new Map(products.data.map((p) => [p.slug, p]));
  const ordered = wishlist.slugs.map((slug) => bySlug.get(slug)).filter((p) => p !== undefined);

  return (
    <div>
      <div className={storeStyles.toolbar}>
        <h1 className={storeStyles.title}>
          Wishlist <span className={storeStyles.total}>{ordered.length} saved</span>
        </h1>
      </div>
      <div className={storeStyles.grid}>
        {ordered.map((product) => (
          <ProductCard key={product.slug} product={product} />
        ))}
      </div>
    </div>
  );
}
