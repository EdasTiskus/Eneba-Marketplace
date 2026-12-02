import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { apiGet } from './client';
import type { CatalogFilters, Paginated, ProductDetail, ProductSummary } from './types';

// Store page state. Lives in the URL (see useCatalogParams), so a filtered
// view can be shared, bookmarked and restored with the back button.
export type CatalogParams = {
  q: string; // search term ('' = no search)
  platform: string[];
  region: string[];
  type: string[];
  price_min?: number; // cents
  price_max?: number; // cents
  in_stock: boolean;
  sort: string;
  page: number;
};

// React Query hooks. Each returns { data, isPending, isError, ... } and caches
// results by `queryKey`: going back to a page you've seen is instant.

// 20 fills every row of the store grid: 5, 4 or 2 columns (StorePage.module.css).
export const PAGE_SIZE = 20;

export function useProducts(params: CatalogParams) {
  return useQuery({
    queryKey: ['products', params],
    queryFn: () => apiGet<Paginated<ProductSummary>>('/api/products', { ...params, per_page: PAGE_SIZE }),
    // While a new filter/page loads, keep showing the previous results
    // instead of flashing an empty grid.
    placeholderData: keepPreviousData,
  });
}

// Several specific products in ONE request (the wishlist page).
export function useProductsBySlugs(slugs: string[]) {
  return useQuery({
    queryKey: ['products-by-slugs', slugs],
    queryFn: async () => (await apiGet<Paginated<ProductSummary>>('/api/products', { slugs, per_page: 48 })).data,
    enabled: slugs.length > 0,
  });
}

// Search-as-you-type suggestions: the same endpoint as the full results, just
// the top 5, so suggestions and the results page can never disagree.
export function useSearchSuggestions(query: string) {
  const trimmed = query.trim();
  return useQuery({
    queryKey: ['suggestions', trimmed],
    queryFn: async () => (await apiGet<Paginated<ProductSummary>>('/api/products', { q: trimmed, per_page: 5 })).data,
    enabled: trimmed.length >= 2, // one letter matches too much to be useful
    placeholderData: keepPreviousData,
  });
}

export function useProduct(slug: string) {
  return useQuery({
    queryKey: ['product', slug],
    queryFn: async () => (await apiGet<{ data: ProductDetail }>(`/api/products/${encodeURIComponent(slug)}`)).data,
  });
}

// Filter options with product counts. With `params` (the Store page), the
// counts follow the current search and filters; sort and page don't change
// counts, so they're left out of the request and of the cache key.
// Without params (region names for the header/product page): catalog-wide.
export function useFilters(params?: CatalogParams) {
  const countParams = params ? { ...params, sort: undefined, page: undefined } : {};
  return useQuery({
    queryKey: ['filters', countParams],
    queryFn: async () => (await apiGet<{ data: CatalogFilters }>('/api/filters', countParams)).data,
    staleTime: 5 * 60 * 1000, // the same filter combination is reused for 5 minutes
    placeholderData: keepPreviousData, // keep the old counts visible while new ones load
  });
}
