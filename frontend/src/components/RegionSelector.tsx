import { useRef } from 'react';
import { useFilters } from '../api/catalog';
import { CURRENCY, useRegion } from '../features/region/useRegion';
import { CheckIcon, ChevronDownIcon } from './Icons';
import { RegionFlag } from './RegionFlag';
import styles from './RegionSelector.module.css';

const SHORT: Record<string, string> = { global: 'Global', europe: 'EU', 'north-america': 'NA', 'united-kingdom': 'UK' };

// Header region/currency selector. Built on the native <details>/<summary>
// disclosure element: the browser handles open/close, keyboard and screen
// readers without JavaScript. The region decides the "works in your region"
// check on product pages; currency is EUR everywhere (single-currency scope).
// placement="up": used at the bottom of the side drawer, where the menu must
// open upwards and the text label stays visible on phones too.
export function RegionSelector({ placement = 'down' }: { placement?: 'down' | 'up' }) {
  const { region, setRegion } = useRegion();
  const filters = useFilters(); // region names come from the API, not hardcoded
  const detailsRef = useRef<HTMLDetailsElement>(null);

  return (
    <details className={`${styles.selector} ${placement === 'up' ? styles.up : ''}`} ref={detailsRef}>
      <summary className={styles.summary} aria-label="Region and currency">
        <RegionFlag code={region} />
        <span className={styles.label}>
          {SHORT[region] ?? region} <span className={styles.divider}>|</span> {CURRENCY}
        </span>
        <ChevronDownIcon size={16} />
      </summary>

      <div className={styles.menu}>
        <p className={styles.heading}>Where will you activate your keys?</p>
        <ul>
          {(filters.data?.regions ?? []).map((r) => (
            <li key={r.code}>
              <button
                type="button"
                className={r.code === region ? styles.selected : undefined}
                onClick={() => {
                  setRegion(r.code);
                  detailsRef.current?.removeAttribute('open'); // close after choosing
                }}
              >
                <RegionFlag code={r.code} />
                {r.name}
                {r.code === region && <CheckIcon size={16} className={styles.check} />}
              </button>
            </li>
          ))}
        </ul>
        <p className={styles.note}>All prices are shown in {CURRENCY}.</p>
      </div>
    </details>
  );
}
