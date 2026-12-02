import { useCallback, useRef, useState, type MouseEvent } from 'react';
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router';
import { useAuth } from '../features/auth/useAuth';
import { loginUrlFor } from '../features/auth/safeRedirect';
import { useCart } from '../features/cart/useCart';
import { HIGHLIGHTS } from '../features/nav/categories';
import { useWishlist } from '../features/wishlist/useWishlist';
import { CategoryDrawer } from './CategoryDrawer';
import { CartIcon, HeartIcon, LogoutIcon, MenuIcon, UserIcon } from './Icons';
import { RegionSelector } from './RegionSelector';
import { SearchBar } from './SearchBar';
import styles from './Layout.module.css';

// Page frame shared by every route. <Outlet /> is where React Router renders
// the page that matches the current URL.
export function Layout() {
  const { user, status, logout } = useAuth();
  const { count, clear: clearCart } = useCart();
  const wishlist = useWishlist();
  const location = useLocation();
  const navigate = useNavigate();

  const [drawerOpen, setDrawerOpen] = useState(false);
  // Two buttons open the drawer (the bar's "Categories" on wide screens, the
  // header's ☰ on phones). Remember which one, to give focus back to it.
  const openerRef = useRef<HTMLElement | null>(null);
  const openDrawer = (event: MouseEvent<HTMLButtonElement>) => {
    openerRef.current = event.currentTarget;
    setDrawerOpen(true);
  };
  // useCallback keeps the SAME function between renders. The drawer's effect
  // depends on it; a new function each render would re-run that effect and
  // keep pulling focus back to the close button.
  const closeDrawer = useCallback(() => {
    setDrawerOpen(false);
    openerRef.current?.focus();
  }, []);

  // Don't bounce back to /login or /register after signing in from there.
  const here = location.pathname + location.search;
  const signInHref = ['/login', '/register'].includes(location.pathname) ? '/login' : loginUrlFor(here);

  return (
    <div className={styles.shell}>
      <header className={styles.header}>
        <div className={styles.headerInner}>
          {/* Phones only: the menu button sits in the header row, because
              the category bar below is hidden on narrow screens. */}
          <button
            type="button"
            className={styles.compactMenuButton}
            aria-label="Categories"
            aria-expanded={drawerOpen}
            aria-haspopup="dialog"
            onClick={openDrawer}
          >
            <MenuIcon />
          </button>

          <Link to="/" className={styles.logo}>
            eneba<span className={styles.logoDot}>.</span>
            <span className={styles.logoSub}>marketplace</span>
          </Link>

          {/* Own wrapper so CSS can move the search to its own row on phones. */}
          <div className={styles.searchSlot}>
            <SearchBar />
          </div>

          <div className={styles.actions}>
            {/* On phones the region selector lives in the side drawer instead. */}
            <span className={styles.headerRegion}>
              <RegionSelector />
            </span>

            <NavLink to="/wishlist" className={styles.iconLink} aria-label={`Wishlist (${wishlist.slugs.length})`}>
              <HeartIcon />
              {wishlist.slugs.length > 0 && <span className={styles.badge}>{wishlist.slugs.length}</span>}
            </NavLink>

            <NavLink to="/cart" className={styles.iconLink} aria-label={`Cart (${count})`}>
              <CartIcon />
              {count > 0 && <span className={styles.badge}>{count}</span>}
            </NavLink>

            {status === 'authenticated' && user ? (
              <span className={styles.account}>
                <NavLink to="/orders" className={styles.accountLink} title="Your orders">
                  <UserIcon />
                  <span className={styles.accountText}>{user.name}</span>
                </NavLink>
                <button
                  type="button"
                  className={styles.iconLink}
                  aria-label="Log out"
                  title="Log out"
                  onClick={() => {
                    navigate('/store');
                    // Cart and wishlist live in the browser, not the account:
                    // clear them on an explicit logout so the next person on this
                    // computer doesn't see them. (An expired token keeps them.)
                    clearCart();
                    wishlist.clear();
                    void logout();
                  }}
                >
                  <LogoutIcon />
                </button>
              </span>
            ) : (
              status === 'guest' && (
                <span className={styles.account}>
                  <Link to={signInHref} className={styles.accountLink} aria-label="Log in">
                    <UserIcon />
                    <span className={styles.accountText}>Log in</span>
                  </Link>
                  <span className={styles.accountText}>
                    <span className={styles.divider}>|</span>
                    <Link to="/register" className={styles.textLink}>
                      Register
                    </Link>
                  </span>
                </span>
              )
            )}
          </div>
        </div>

        {/* Wide screens: "Categories" opens the drawer (the full category
            list lives only there) + a few highlighted store views that are
            not categories. Hidden completely on narrow screens. */}
        <div className={styles.categories}>
          <div className={styles.categoriesInner}>
            <button
              type="button"
              className={styles.menuButton}
              aria-expanded={drawerOpen}
              aria-haspopup="dialog"
              onClick={openDrawer}
            >
              <MenuIcon />
              <span>Categories</span>
            </button>
            <nav className={styles.categoryLinks} aria-label="Highlights">
              {HIGHLIGHTS.map((h) => (
                <Link
                  key={h.label}
                  to={h.to}
                  className={[h.accent ? styles.deals : '', here === h.to ? styles.active : ''].join(' ')}
                >
                  {h.label}
                </Link>
              ))}
            </nav>
          </div>
        </div>
      </header>

      <CategoryDrawer open={drawerOpen} onClose={closeDrawer} />

      <main className={styles.main}>
        <Outlet />
      </main>

      <footer className={styles.footer}>
        Demo project for an internship assignment. Keys are fake, no real money is involved.
      </footer>
    </div>
  );
}
