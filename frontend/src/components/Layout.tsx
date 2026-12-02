import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router';
import { useAuth } from '../features/auth/useAuth';
import { loginUrlFor } from '../features/auth/safeRedirect';
import { useCart } from '../features/cart/useCart';
import { useWishlist } from '../features/wishlist/useWishlist';
import { CartIcon, HeartIcon, LogoutIcon, UserIcon } from './Icons';
import { RegionSelector } from './RegionSelector';
import { SearchBar } from './SearchBar';
import styles from './Layout.module.css';

// Shortcut links in the category row: plain links into the store with
// filters (the store page itself is fully API-driven).
const CATEGORIES = [
  { label: 'All games', to: '/store?type=game' },
  { label: 'Steam', to: '/store?platform=steam' },
  { label: 'PlayStation', to: '/store?platform=playstation' },
  { label: 'Xbox', to: '/store?platform=xbox' },
  { label: 'Nintendo', to: '/store?platform=nintendo' },
  { label: 'Gift cards', to: '/store?type=gift_card' },
  { label: 'DLC', to: '/store?type=dlc' },
];

// Page frame shared by every route. <Outlet /> is where React Router renders
// the page that matches the current URL.
export function Layout() {
  const { user, status, logout } = useAuth();
  const { count, clear: clearCart } = useCart();
  const wishlist = useWishlist();
  const location = useLocation();
  const navigate = useNavigate();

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
            <RegionSelector />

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

        <nav className={styles.categories} aria-label="Categories">
          <div className={styles.categoriesInner}>
            <NavLink to="/store" end className={({ isActive }) => (isActive && !location.search ? styles.active : undefined)}>
              Store
            </NavLink>
            {CATEGORIES.map((c) => (
              <Link key={c.label} to={c.to} className={here === c.to ? styles.active : undefined}>
                {c.label}
              </Link>
            ))}
            <Link to="/store?sort=discount&in_stock=1" className={styles.deals}>
              Deals
            </Link>
          </div>
        </nav>
      </header>

      <main className={styles.main}>
        <Outlet />
      </main>

      <footer className={styles.footer}>
        Demo project for an internship assignment. Keys are fake, no real money is involved.
      </footer>
    </div>
  );
}
