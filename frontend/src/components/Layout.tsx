import { Link, NavLink, Outlet } from 'react-router';
import { SearchBar } from './SearchBar';
import styles from './Layout.module.css';

// Page frame shared by every route. <Outlet /> is where React Router renders
// the page that matches the current URL.
export function Layout() {
  return (
    <div className={styles.shell}>
      <header className={styles.header}>
        <div className={styles.headerInner}>
          <Link to="/" className={styles.logo}>
            eneba<span className={styles.logoDot}>.</span>
            <span className={styles.logoSub}>marketplace</span>
          </Link>
          <SearchBar />
          <nav className={styles.nav}>
            <NavLink to="/store" className={({ isActive }) => (isActive ? styles.active : undefined)}>
              Store
            </NavLink>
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
