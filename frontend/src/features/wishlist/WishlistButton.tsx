import { HeartIcon } from '../../components/Icons';
import { useWishlist } from './useWishlist';
import styles from './WishlistButton.module.css';

// Heart toggle. On cards it's a sibling of the card link (positioned over
// the cover), never inside it: a button inside a link is invalid HTML.
export function WishlistButton({ slug, title, variant = 'overlay' }: { slug: string; title: string; variant?: 'overlay' | 'inline' }) {
  const wishlist = useWishlist();
  const saved = wishlist.has(slug);

  return (
    <button
      type="button"
      className={`${styles.button} ${styles[variant]} ${saved ? styles.saved : ''}`}
      aria-pressed={saved}
      aria-label={saved ? `Remove ${title} from wishlist` : `Add ${title} to wishlist`}
      title={saved ? 'Remove from wishlist' : 'Add to wishlist'}
      onClick={() => wishlist.toggle(slug)}
    >
      <HeartIcon filled={saved} size={variant === 'inline' ? 20 : 18} />
      {variant === 'inline' && <span>{saved ? 'In your wishlist' : 'Add to wishlist'}</span>}
    </button>
  );
}
