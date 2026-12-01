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

      <fieldset className={styles.group}>
        <legend>Platform</legend>
        {filters.platforms.map((p) => (
          <label key={p.slug} className={`${styles.option} ${p.count === 0 ? styles.empty : ''}`}>
            <input
              type="checkbox"
              checked={params.platform.includes(p.slug)}
              onChange={() => onChange({ platform: toggle(params.platform, p.slug) })}
            />
            {p.name} <span className={styles.count}>{p.count}</span>
          </label>
        ))}
      </fieldset>

      <fieldset className={styles.group}>
        <legend>Region</legend>
        {filters.regions.map((r) => (
          <label key={r.code} className={`${styles.option} ${r.count === 0 ? styles.empty : ''}`}>
            <input
              type="checkbox"
              checked={params.region.includes(r.code)}
              onChange={() => onChange({ region: toggle(params.region, r.code) })}
            />
            {r.name} <span className={styles.count}>{r.count}</span>
          </label>
        ))}
      </fieldset>

      <fieldset className={styles.group}>
        <legend>Type</legend>
        {filters.types.map((t) => (
          <label key={t.value} className={`${styles.option} ${t.count === 0 ? styles.empty : ''}`}>
            <input
              type="checkbox"
              checked={params.type.includes(t.value)}
              onChange={() => onChange({ type: toggle(params.type, t.value) })}
            />
            {t.label} <span className={styles.count}>{t.count}</span>
          </label>
        ))}
      </fieldset>
    </aside>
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
