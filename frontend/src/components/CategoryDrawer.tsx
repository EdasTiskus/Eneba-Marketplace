import { useEffect, useRef, type KeyboardEvent } from 'react';
import { Link } from 'react-router';
import { useAuth } from '../features/auth/useAuth';
import { CATEGORIES, HIGHLIGHTS } from '../features/nav/categories';
import { XIcon } from './Icons';
import { RegionSelector } from './RegionSelector';
import styles from './CategoryDrawer.module.css';

type Props = { open: boolean; onClose: () => void };

const FOCUSABLE = 'a[href], button:not([disabled]), summary, [tabindex]:not([tabindex="-1"])';

// Side menu sliding in from the left (desktop "Categories" button, and the
// main menu on phones). Accessibility:
//  - role="dialog" + aria-modal: announced as a modal panel
//  - focus moves INTO the panel on open; Layout returns it to the button
//  - Tab cycles inside the panel (focus trap); Esc or the backdrop closes it
//  - `inert` when closed: the hidden panel can't be tabbed into or clicked
export function CategoryDrawer({ open, onClose }: Props) {
  const { status } = useAuth();
  const panelRef = useRef<HTMLDivElement>(null);
  const closeRef = useRef<HTMLButtonElement>(null);

  // While open: focus the close button, listen for Esc, stop the page behind
  // from scrolling. Cleanup undoes all three.
  useEffect(() => {
    if (!open) return;
    closeRef.current?.focus();
    const onKey = (e: globalThis.KeyboardEvent) => {
      if (e.key === 'Escape') onClose();
    };
    document.addEventListener('keydown', onKey);
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    return () => {
      document.removeEventListener('keydown', onKey);
      document.body.style.overflow = previousOverflow;
    };
  }, [open, onClose]);

  // Focus trap: Tab from the last element goes to the first, and back.
  function trapFocus(e: KeyboardEvent<HTMLDivElement>) {
    if (e.key !== 'Tab' || !panelRef.current) return;
    // Only elements Tab can actually reach. The region options inside the
    // CLOSED <details> are in the DOM but unreachable; counting one of them as
    // "last" broke the wrap-around (found in testing: Tab escaped the drawer).
    // getClientRects() wasn't enough: Chrome still reports sizes for them.
    // Rule: skip anything inside a closed <details>, except its <summary>.
    const items = [...panelRef.current.querySelectorAll<HTMLElement>(FOCUSABLE)].filter((el) => {
      const closedDetails = el.closest('details:not([open])');
      return !closedDetails || (el.tagName === 'SUMMARY' && el.parentElement === closedDetails);
    });
    if (items.length === 0) return;
    const first = items[0];
    const last = items[items.length - 1];
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  }

  return (
    <div className={`${styles.root} ${open ? styles.open : ''}`} inert={!open}>
      <div className={styles.backdrop} onClick={onClose} />

      <div
        ref={panelRef}
        className={styles.panel}
        role="dialog"
        aria-modal="true"
        aria-labelledby="category-drawer-title"
        onKeyDown={trapFocus}
      >
        <div className={styles.header}>
          <h2 id="category-drawer-title">Categories</h2>
          <button ref={closeRef} type="button" className={styles.close} onClick={onClose} aria-label="Close menu">
            <XIcon />
          </button>
        </div>

        {/* The main navigation: every category lives here, and only here. */}
        <nav className={styles.links} aria-label="All categories">
          {CATEGORIES.map((c) => (
            <Link key={c.label} to={c.to} onClick={onClose}>
              {c.label}
            </Link>
          ))}
        </nav>

        {/* The top bar's highlights. Shown here ONLY on narrow screens, where
            that bar is hidden, so no link ever appears twice. */}
        <nav className={`${styles.links} ${styles.secondary} ${styles.narrowOnly}`} aria-label="Featured store views">
          {HIGHLIGHTS.map((h) => (
            <Link key={h.label} to={h.to} onClick={onClose} className={h.accent ? styles.accent : undefined}>
              {h.label}
            </Link>
          ))}
        </nav>

        <nav className={`${styles.links} ${styles.secondary}`} aria-label="Account">
          <Link to="/wishlist" onClick={onClose}>
            Wishlist
          </Link>
          {status === 'authenticated' ? (
            <Link to="/orders" onClick={onClose}>
              Your orders
            </Link>
          ) : (
            <Link to="/login" onClick={onClose}>
              Log in / Register
            </Link>
          )}
        </nav>

        <div className={styles.footer}>
          <RegionSelector placement="up" />
        </div>
      </div>
    </div>
  );
}
