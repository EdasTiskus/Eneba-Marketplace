import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router';
import { useAuth } from '../features/auth/useAuth';
import { loginUrlFor } from '../features/auth/safeRedirect';
import { useCart } from '../features/cart/useCart';
import { SearchBar } from './SearchBar';
import styles from './Layout.module.css';

// Page frame shared by every route. <Outlet /> is where React Router renders
// the page that matches the current URL.
export function Layout() {
  const { user, status, logout } = useAuth();
  const { count, clear: clearCart } = useCart();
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
          <nav className={styles.nav}>
            <NavLink to="/store" className={({ isActive }) => (isActive ? styles.active : undefined)}>
              Store
            </NavLink>
            <NavLink to="/cart" className={({ isActive }) => (isActive ? styles.active : undefined)}>
              Cart{count > 0 && <span className={styles.badge}>{count}</span>}
            </NavLink>
            {status === 'authenticated' && (
              <NavLink to="/orders" className={({ isActive }) => (isActive ? styles.active : undefined)}>
                Orders
              </NavLink>
            )}
            {status === 'authenticated' && user ? (
              <span className={styles.account}>
                <span className={styles.userName}>{user.name}</span>
                <button
                  type="button"
                  className={styles.logout}
                  onClick={() => {
                    // Leave the page first: on a protected page (checkout), clearing
                    // auth first would make it redirect to /login before we navigate.
                    navigate('/store');
                    // The cart lives in the browser, not the account: clear it on an
                    // explicit logout so the next person on this computer doesn't
                    // see it. (A guest cart still carries over INTO a login, and an
                    // expired token keeps the cart: same person, same computer.)
                    clearCart();
                    void logout();
                  }}
                >
                  Log out
                </button>
              </span>
            ) : (
              status === 'guest' && <Link to={signInHref}>Sign in</Link>
            )}
          </nav>
        </div>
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
