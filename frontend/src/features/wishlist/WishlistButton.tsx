import type { MouseEvent } from 'react';
import { HeartIcon } from '../../components/Icons';
import { useWishlist } from './useWishlist';
import styles from './WishlistButton.module.css';

// Heart toggle. Often placed INSIDE a card link, so the click must not also
// follow the link: preventDefault + stopPropagation.
export function WishlistButton({ slug, title, variant = 'overlay' }: { slug: string; title: string; variant?: 'overlay' | 'inline' }) {
  const wishlist = useWishlist();
  const saved = wishlist.has(slug);

  function onClick(event: MouseEvent) {
    event.preventDefault();
    event.stopPropagation();
    wishlist.toggle(slug);
  }

  return (
    <button
      type="button"
      className={`${styles.button} ${styles[variant]} ${saved ? styles.saved : ''}`}
      aria-pressed={saved}
      aria-label={saved ? `Remove ${title} from wishlist` : `Add ${title} to wishlist`}
      title={saved ? 'Remove from wishlist' : 'Add to wishlist'}
      onClick={onClick}
    >
      <HeartIcon filled={saved} size={variant === 'inline' ? 20 : 18} />
      {variant === 'inline' && <span>{saved ? 'In your wishlist' : 'Add to wishlist'}</span>}
    </button>
  );
}
