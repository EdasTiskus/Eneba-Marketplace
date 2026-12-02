import { createContext, useContext } from 'react';

// Wishlist: product slugs saved in the browser (like the cart, not tied to
// the account, and cleared on logout).
export const MAX_WISHLIST = 50;

export type WishlistContextValue = {
  slugs: string[];
  has: (slug: string) => boolean;
  toggle: (slug: string) => void;
  clear: () => void;
};

export const WishlistContext = createContext<WishlistContextValue | null>(null);

export function useWishlist(): WishlistContextValue {
  const value = useContext(WishlistContext);
  if (!value) throw new Error('useWishlist must be used inside <WishlistProvider>');
  return value;
}
