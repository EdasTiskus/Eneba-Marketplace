import { useEffect, useState, type ReactNode } from 'react';
import { MAX_WISHLIST, WishlistContext } from './useWishlist';

const STORAGE_KEY = 'eneba.wishlist.v1';

function readWishlist(): string[] {
  try {
    const parsed: unknown = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '[]');
    return Array.isArray(parsed) ? parsed.filter((s) => typeof s === 'string').slice(0, MAX_WISHLIST) : [];
  } catch {
    return [];
  }
}

export function WishlistProvider({ children }: { children: ReactNode }) {
  const [slugs, setSlugs] = useState<string[]>(readWishlist);

  useEffect(() => {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(slugs));
  }, [slugs]);

  // Keep several open tabs in sync.
  useEffect(() => {
    const onStorage = (e: StorageEvent) => {
      if (e.key === STORAGE_KEY) setSlugs(readWishlist());
    };
    window.addEventListener('storage', onStorage);
    return () => window.removeEventListener('storage', onStorage);
  }, []);

  return (
    <WishlistContext.Provider
      value={{
        slugs,
        has: (slug) => slugs.includes(slug),
        toggle: (slug) =>
          setSlugs((current) =>
            current.includes(slug)
              ? current.filter((s) => s !== slug)
              : [slug, ...current].slice(0, MAX_WISHLIST), // newest first
          ),
        clear: () => setSlugs([]),
      }}
    >
      {children}
    </WishlistContext.Provider>
  );
}
