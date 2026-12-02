import { useState, type FormEvent, type KeyboardEvent } from 'react';
import { useLocation, useNavigate, useSearchParams } from 'react-router';
import { useSearchSuggestions } from '../api/catalog';
import { formatPrice } from '../lib/format';
import { useDebouncedValue } from '../lib/useDebouncedValue';
import { SearchIcon } from './Icons';
import styles from './SearchBar.module.css';

// Header search, available on every page.
// Typing shows the top 5 matches (fetched 250 ms after typing stops);
// Enter opens the full results in the Store (/store?q=...).
export function SearchBar() {
  const navigate = useNavigate();
  const location = useLocation();
  const [searchParams] = useSearchParams();
  const urlQuery = location.pathname === '/store' ? (searchParams.get('q') ?? '') : '';

  const [text, setText] = useState(urlQuery);
  const [open, setOpen] = useState(false);
  const [highlighted, setHighlighted] = useState(-1); // index of the selected suggestion, -1 = none

  // Keep the box in sync when the URL's search term changes (back button,
  // "clear search" link). This is the "adjust state when a prop changes"
  // pattern: compare with the previous value during render, no effect needed.
  const [lastUrlQuery, setLastUrlQuery] = useState(urlQuery);
  if (urlQuery !== lastUrlQuery) {
    setLastUrlQuery(urlQuery);
    setText(urlQuery);
  }

  const debounced = useDebouncedValue(text, 250);
  const suggestions = useSearchSuggestions(debounced);
  const items = open && debounced.trim().length >= 2 ? (suggestions.data ?? []) : [];

  function goToResults(event?: FormEvent) {
    event?.preventDefault(); // no full-page form submit
    const q = text.trim();
    setOpen(false);
    navigate(q ? `/store?q=${encodeURIComponent(q)}` : '/store');
  }

  function goToProduct(slug: string) {
    setOpen(false);
    setHighlighted(-1);
    navigate(`/products/${slug}`);
  }

  function onKeyDown(event: KeyboardEvent<HTMLInputElement>) {
    if (event.key === 'ArrowDown' && items.length) {
      event.preventDefault();
      setHighlighted((i) => (i + 1) % items.length);
    } else if (event.key === 'ArrowUp' && items.length) {
      event.preventDefault();
      setHighlighted((i) => (i <= 0 ? items.length - 1 : i - 1));
    } else if (event.key === 'Enter' && highlighted >= 0 && items[highlighted]) {
      event.preventDefault();
      goToProduct(items[highlighted].slug);
    } else if (event.key === 'Escape') {
      setOpen(false);
    }
  }

  return (
    <form className={styles.search} role="search" onSubmit={goToResults}>
      <SearchIcon className={styles.icon} size={20} />
      <input
        type="search"
        className={styles.input}
        placeholder="Search games and gift cards"
        aria-label="Search products"
        aria-autocomplete="list"
        aria-expanded={items.length > 0}
        value={text}
        onChange={(e) => {
          setText(e.target.value);
          setOpen(true);
          setHighlighted(-1);
        }}
        onFocus={() => setOpen(true)}
        // Delay closing so a click on a suggestion still registers.
        onBlur={() => setTimeout(() => setOpen(false), 150)}
        onKeyDown={onKeyDown}
      />

      {items.length > 0 && (
        <ul className={styles.suggestions} role="listbox">
          {items.map((product, index) => (
            <li
              key={product.slug}
              role="option"
              aria-selected={index === highlighted}
              className={index === highlighted ? styles.highlighted : undefined}
              onMouseDown={(e) => e.preventDefault()} // keep focus in the input
              onClick={() => goToProduct(product.slug)}
              onMouseEnter={() => setHighlighted(index)}
            >
              <span className={styles.suggestionTitle}>{product.title}</span>
              <span className={styles.suggestionMeta}>
                {product.platform.name} · {product.region.name}
              </span>
              <span className={styles.suggestionPrice}>
                {product.price_cents !== null ? formatPrice(product.price_cents) : 'Out of stock'}
              </span>
            </li>
          ))}
          <li className={styles.all} onMouseDown={(e) => e.preventDefault()} onClick={() => goToResults()}>
            See all results for “{text.trim()}”
          </li>
        </ul>
      )}

      {open && debounced.trim().length >= 2 && suggestions.data?.length === 0 && (
        <div className={styles.suggestions}>
          <p className={styles.noResults}>No matches for “{debounced.trim()}”</p>
        </div>
      )}
    </form>
  );
}
