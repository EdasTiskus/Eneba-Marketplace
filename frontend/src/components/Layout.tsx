import { useCallback, useRef, useState } from 'react';
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router';
import { useAuth } from '../features/auth/useAuth';
import { loginUrlFor } from '../features/auth/safeRedirect';
import { useCart } from '../features/cart/useCart';
import { CATEGORIES, DEALS_LINK } from '../features/nav/categories';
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
  const menuButtonRef = useRef<HTMLButtonElement>(null);
  // useCallback keeps the SAME function between renders. The drawer's effect
  // depends on it; a new function each render would re-run that effect and
  // keep pulling focus back to the close button.
  const closeDrawer = useCallback(() => {
    setDrawerOpen(false);
    menuButtonRef.current?.focus(); // give focus back to where it came from
  }, []);

  // Don't bounce back to /login or /register after signing in from there.
  const here = location.pathname + location.search;
  const signInHref = ['/login', '/register'].includes(location.pathname) ? '/login' : loginUrlFor(here);

  return (
    <div className={styles.shell}>
      <header className={styles.header}>
        <div className={styles.headerInner}>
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

        <div className={styles.categories}>
          <div className={styles.categoriesInner}>
            <button
              ref={menuButtonRef}
              type="button"
              className={styles.menuButton}
              // Explicit name: on phones the visible text is display:none, which
              // also hides it from screen readers (the button had no name there).
              aria-label="Categories"
              aria-expanded={drawerOpen}
              aria-haspopup="dialog"
              onClick={() => setDrawerOpen(true)}
            >
              <MenuIcon />
              <span>Categories</span>
            </button>
            <nav className={styles.categoryLinks} aria-label="Categories">
              <NavLink to="/store" end className={({ isActive }) => (isActive && !location.search ? styles.active : undefined)}>
                Store
              </NavLink>
              {CATEGORIES.map((c) => (
                <Link key={c.label} to={c.to} className={here === c.to ? styles.active : undefined}>
                  {c.label}
                </Link>
              ))}
              <Link to={DEALS_LINK.to} className={styles.deals}>
                {DEALS_LINK.label}
              </Link>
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
