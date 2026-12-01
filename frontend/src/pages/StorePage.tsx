import { useProducts, useFilters } from '../api/catalog';
import { ProductCard } from '../components/ProductCard';
import { StatusMessage } from '../components/StatusMessage';
import { FilterPanel } from '../features/catalog/FilterPanel';
import { Pagination } from '../features/catalog/Pagination';
import { SORT_OPTIONS, useCatalogParams } from '../features/catalog/useCatalogParams';
import styles from './StorePage.module.css';

// /store: every product, with filters (sidebar), sorting and pagination.
export function StorePage() {
  const { params, update, reset, isFiltered } = useCatalogParams();
  const filters = useFilters();
  const products = useProducts(params);

  return (
    <div className={styles.layout}>
      {filters.data ? (
        <FilterPanel filters={filters.data} params={params} onChange={update} onReset={reset} isFiltered={isFiltered} />
      ) : (
        <aside />
      )}

      <section>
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
          <label className={styles.sort}>
            Sort by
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

        {products.isPending && <StatusMessage kind="loading" />}
        {products.isError && <StatusMessage kind="error" onRetry={() => products.refetch()} />}

        {products.data && products.data.data.length === 0 && (
          <div className={styles.empty}>
            <p>{params.q ? `No products match “${params.q}”${isFiltered ? ' with these filters' : ''}.` : 'No products match these filters.'}</p>
            <button type="button" onClick={() => (isFiltered ? reset() : update({ q: '' }))}>
              {isFiltered ? 'Clear filters' : 'Clear search'}
            </button>
          </div>
        )}

        {products.data && products.data.data.length > 0 && (
          <>
            {/* Dimmed while the next page/filter loads (previous results stay visible). */}
            <div className={`${styles.grid} ${products.isPlaceholderData ? styles.stale : ''}`}>
              {products.data.data.map((product) => (
                <ProductCard key={product.slug} product={product} />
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
  );
}
