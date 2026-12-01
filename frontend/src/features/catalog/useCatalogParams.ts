import { useSearchParams } from 'react-router';
import type { CatalogParams } from '../../api/catalog';

export const SORT_OPTIONS = [
  { value: 'relevance', label: 'Best match' }, // only offered while searching
  { value: 'newest', label: 'Newest' },
  { value: 'price_asc', label: 'Price: low to high' },
  { value: 'price_desc', label: 'Price: high to low' },
  { value: 'discount', label: 'Biggest discount' },
  { value: 'title', label: 'Name (A–Z)' },
] as const;

// Store filters live in the URL (?q=elden&platform=steam,xbox&sort=price_asc&page=2):
// shareable, bookmarkable, survive refresh, and the back button undoes a change.
// This hook is the only place that translates between URL and CatalogParams.
export function useCatalogParams() {
  const [search, setSearch] = useSearchParams();

  const q = (search.get('q') ?? '').trim();
  // Default order: best match while searching, otherwise newest (same as the API).
  const defaultSort = q ? 'relevance' : 'newest';

  const list = (key: string) => search.get(key)?.split(',').filter(Boolean) ?? [];
  const number = (key: string) => {
    const value = Number(search.get(key));
    return search.get(key) !== null && Number.isInteger(value) && value >= 0 ? value : undefined;
  };
  const sort = search.get('sort') ?? defaultSort;
  const sortIsValid = SORT_OPTIONS.some((o) => o.value === sort) && (sort !== 'relevance' || q !== '');

  const params: CatalogParams = {
    q,
    platform: list('platform'),
    region: list('region'),
    type: list('type'),
    price_min: number('price_min'),
    price_max: number('price_max'),
    in_stock: search.get('in_stock') === '1',
    // Unknown sort in a hand-edited URL -> fall back instead of a 422 error page.
    sort: sortIsValid ? sort : defaultSort,
    page: Math.max(1, number('page') ?? 1),
  };

  // Any filter change returns to page 1, unless the change IS the page.
  function update(changes: Partial<CatalogParams>) {
    const next: CatalogParams = { ...params, page: 1, ...changes };
    const nextDefaultSort = next.q ? 'relevance' : 'newest';
    const url = new URLSearchParams();
    if (next.q) url.set('q', next.q);
    if (next.platform.length) url.set('platform', next.platform.join(','));
    if (next.region.length) url.set('region', next.region.join(','));
    if (next.type.length) url.set('type', next.type.join(','));
    if (next.price_min !== undefined) url.set('price_min', String(next.price_min));
    if (next.price_max !== undefined) url.set('price_max', String(next.price_max));
    if (next.in_stock) url.set('in_stock', '1');
    // Clearing the search while sorted by relevance -> back to the default.
    if (next.sort !== nextDefaultSort && !(next.sort === 'relevance' && !next.q)) url.set('sort', next.sort);
    if (next.page > 1) url.set('page', String(next.page));
    setSearch(url);
  }

  const isFiltered =
    params.platform.length + params.region.length + params.type.length > 0 ||
    params.price_min !== undefined ||
    params.price_max !== undefined ||
    params.in_stock;

  // "Clear all" resets the filters but keeps the search term.
  const reset = () => setSearch(params.q ? new URLSearchParams({ q: params.q }) : new URLSearchParams());

  return { params, update, reset, isFiltered };
}
