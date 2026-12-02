import { useState, type FormEvent } from 'react';
import type { CatalogParams } from '../../api/catalog';
import type { CatalogFilters } from '../../api/types';
import { eurosToCents } from '../../lib/format';
import styles from './FilterPanel.module.css';

type Props = {
  filters: CatalogFilters;
  params: CatalogParams;
  onChange: (changes: Partial<CatalogParams>) => void;
  onReset: () => void;
  isFiltered: boolean;
};

// Adds or removes one value from a list filter (checkbox toggle).
function toggle(list: string[], value: string): string[] {
  return list.includes(value) ? list.filter((v) => v !== value) : [...list, value];
}

// Sidebar with the Store filters. All options come from GET /api/filters:
// nothing about platforms or regions is hardcoded here.
export function FilterPanel({ filters, params, onChange, onReset, isFiltered }: Props) {
  return (
    <aside className={styles.panel}>
      <div className={styles.header}>
        <h2 className={styles.heading}>Filters</h2>
        {isFiltered && (
          <button type="button" className={styles.reset} onClick={onReset}>
            Clear all
          </button>
        )}
      </div>

      <label className={styles.option}>
        <input type="checkbox" checked={params.in_stock} onChange={(e) => onChange({ in_stock: e.target.checked })} />
        Only in stock
      </label>

      <fieldset className={styles.group}>
        <legend>Price (€)</legend>
        {/* key: remount the form when the URL values change (e.g. "Clear all"),
            so the inputs show the current filter instead of stale text. */}
        <PriceForm key={`${params.price_min}-${params.price_max}`} params={params} onChange={onChange} />
      </fieldset>

      {/* Counts follow the current search and other filters (see the backend's
          ProductCatalog::filters). Like eneba.com, an option that would give
          0 results is hidden, unless it's ticked (so it can be unticked). */}
      <fieldset className={styles.group}>
        <legend>Platform</legend>
        {filters.platforms.map((p) => (
          <FilterOption
            key={p.slug}
            label={p.name}
            count={p.count}
            checked={params.platform.includes(p.slug)}
            onToggle={() => onChange({ platform: toggle(params.platform, p.slug) })}
          />
        ))}
      </fieldset>

      <fieldset className={styles.group}>
        <legend>Region</legend>
        {filters.regions.map((r) => (
          <FilterOption
            key={r.code}
            label={r.name}
            count={r.count}
            checked={params.region.includes(r.code)}
            onToggle={() => onChange({ region: toggle(params.region, r.code) })}
          />
        ))}
      </fieldset>

      <fieldset className={styles.group}>
        <legend>Type</legend>
        {filters.types.map((t) => (
          <FilterOption
            key={t.value}
            label={t.label}
            count={t.count}
            checked={params.type.includes(t.value)}
            onToggle={() => onChange({ type: toggle(params.type, t.value) })}
          />
        ))}
      </fieldset>
    </aside>
  );
}

type OptionProps = { label: string; count: number; checked: boolean; onToggle: () => void };

// One checkbox row. It's still a real <input type="checkbox"> (keyboard,
// screen readers and the label click work for free); the CSS only replaces
// how it looks (appearance: none, then our own yellow box and checkmark).
function FilterOption({ label, count, checked, onToggle }: OptionProps) {
  if (count === 0 && !checked) return null;
  return (
    <label className={styles.option}>
      <input type="checkbox" checked={checked} onChange={onToggle} />
      <span className={styles.label}>{label}</span>
      <span className={styles.count}>{count}</span>
    </label>
  );
}

// Price inputs are typed in euros and applied on submit (Enter or button),
// not on every keystroke, to avoid a request per digit.
function PriceForm({ params, onChange }: Pick<Props, 'params' | 'onChange'>) {
  const [min, setMin] = useState(params.price_min !== undefined ? String(params.price_min / 100) : '');
  const [max, setMax] = useState(params.price_max !== undefined ? String(params.price_max / 100) : '');

  function submit(event: FormEvent) {
    event.preventDefault(); // stop the browser's default full-page form submit
    onChange({ price_min: eurosToCents(min), price_max: eurosToCents(max) });
  }

  return (
    <form className={styles.priceForm} onSubmit={submit}>
      <input aria-label="Minimum price in euros" inputMode="decimal" placeholder="Min" value={min} onChange={(e) => setMin(e.target.value)} />
      <span>–</span>
      <input aria-label="Maximum price in euros" inputMode="decimal" placeholder="Max" value={max} onChange={(e) => setMax(e.target.value)} />
      <button type="submit">Apply</button>
    </form>
  );
}
