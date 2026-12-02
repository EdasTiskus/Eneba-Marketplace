import { useState } from 'react';
import { useProducts, useFilters } from '../api/catalog';
import { ProductCard } from '../components/ProductCard';
import { StatusMessage } from '../components/StatusMessage';
import { FilterPanel } from '../features/catalog/FilterPanel';
import { Pagination } from '../features/catalog/Pagination';
import { SORT_OPTIONS, useCatalogParams } from '../features/catalog/useCatalogParams';
import styles from './StorePage.module.css';

// /store: every product, with filters (sidebar), sorting and pagination.
// Phones: the filters collapse behind a "Filters" button so products come first.
export function StorePage() {
  const { params, update, reset, isFiltered } = useCatalogParams();
  const filters = useFilters(params); // counts follow the current search + filters
  const products = useProducts(params);
  const [filtersOpen, setFiltersOpen] = useState(false);

  // Shown on the phone "Filters" button, so collapsed filters aren't forgotten.
  const activeFilters =
    params.platform.length +
    params.region.length +
    params.type.length +
    (params.price_min !== undefined || params.price_max !== undefined ? 1 : 0) +
    (params.in_stock ? 1 : 0);

  return (
    <div>
      <div className={styles.toolbar}>
        <h1 className={styles.title}>
          {params.q ? <>Results for “{params.q}”</> : 'Store'}
          {products.data && <span className={styles.total}>{products.data.meta.total} results</span>}
          {params.q && (
            <button type="button" className={styles.clearSearch} onClick={() => update({ q: '' })}>
              Clear search
            </button>
          )}
        </h1>
        <div className={styles.controls}>
          <button
            type="button"
            className={styles.filtersToggle}
            aria-expanded={filtersOpen}
            onClick={() => setFiltersOpen((open) => !open)}
          >
            Filters{activeFilters > 0 && <span className={styles.filterCount}>{activeFilters}</span>}
          </button>
          <label className={styles.sort}>
            <span className={styles.sortLabel}>Sort by</span>
            <select value={params.sort} onChange={(e) => update({ sort: e.target.value })}>
              {/* "Best match" only makes sense while searching. */}
              {SORT_OPTIONS.filter((o) => o.value !== 'relevance' || params.q).map((option) => (
                <option key={option.value} value={option.value}>
                  {option.label}
                </option>
              ))}
            </select>
          </label>
        </div>
      </div>

      <div className={styles.layout}>
        <div className={`${styles.filters} ${filtersOpen ? styles.filtersOpen : ''}`}>
          {filters.data && (
            <FilterPanel filters={filters.data} params={params} onChange={update} onReset={reset} isFiltered={isFiltered} />
          )}
        </div>

        <section>
          {products.isPending && <StatusMessage kind="loading" />}
          {products.isError && <StatusMessage kind="error" onRetry={() => products.refetch()} />}

          {/* A page number past the end (e.g. ?page=99 from an old link): the
              products exist, just not on this page. */}
          {products.data && products.data.data.length === 0 && products.data.meta.total > 0 && (
            <div className={styles.empty}>
              <p>This page doesn't exist.</p>
              <button type="button" onClick={() => update({ page: 1 })}>
                Go to page 1
              </button>
            </div>
          )}

          {/* Nothing matches. Offer only the buttons that apply: clearing the
              search when there is one, clearing filters when there are some. */}
          {products.data && products.data.meta.total === 0 && (
            <div className={styles.empty}>
              <p>{params.q ? `No products match “${params.q}”${isFiltered ? ' with these filters' : ''}.` : 'No products match these filters.'}</p>
              <div className={styles.emptyActions}>
                {params.q && (
                  <button type="button" onClick={() => update({ q: '' })}>
                    Clear search
                  </button>
                )}
                {isFiltered && (
                  <button type="button" onClick={reset}>
                    Clear filters
                  </button>
                )}
              </div>
            </div>
          )}

          {products.data && products.data.data.length > 0 && (
            <>
              {/* Dimmed while the next page/filter loads (previous results stay visible). */}
              <div className={`${styles.grid} ${products.isPlaceholderData ? styles.stale : ''}`}>
                {products.data.data.map((product, index) => (
                  // The first row (5 on desktop) is on screen right away.
                  <ProductCard key={product.slug} product={product} priority={index < 5} />
                ))}
              </div>
              <Pagination
                page={products.data.meta.current_page}
                lastPage={products.data.meta.last_page}
                onPageChange={(page) => {
                  update({ page });
                  window.scrollTo({ top: 0, behavior: 'smooth' });
                }}
              />
            </>
          )}
        </section>
      </div>
    </div>
  );
}
