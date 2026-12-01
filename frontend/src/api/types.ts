// TypeScript mirror of the API's JSON (backend/app/Http/Resources).
// If the backend changes a field, the compiler points at every use.
// All money values are integer cents, exactly like the backend.

export type ProductType = 'game' | 'dlc' | 'gift_card';

export type ProductSummary = {
  slug: string;
  title: string;
  type: ProductType;
  type_label: string;
  platform: { slug: string; name: string };
  region: { code: string; name: string };
  cover_image_url: string | null;
  release_date: string | null;
  list_price_cents: number;
  price_cents: number | null; // cheapest offer WITH stock; null = out of stock
  discount_percent: number | null;
  in_stock: boolean;
  offers_count: number;
};

export type Offer = {
  id: number;
  price_cents: number;
  stock: number;
  in_stock: boolean;
  seller: { slug: string; name: string; rating: number; completed_sales: number };
};

export type ProductDetail = ProductSummary & {
  description: string | null;
  offers: Offer[];
};

export type Paginated<T> = {
  data: T[];
  meta: { current_page: number; last_page: number; per_page: number; total: number; from: number | null; to: number | null };
};

export type FilterOption = { name: string; count: number };

export type CatalogFilters = {
  platforms: (FilterOption & { slug: string })[];
  regions: (FilterOption & { code: string })[];
  types: { value: ProductType; label: string; count: number }[];
  price: { min_cents: number | null; max_cents: number | null };
  sorts: string[];
};
