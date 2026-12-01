import { useQuery } from '@tanstack/react-query';
import { apiGet } from './client';
import type { ProductSummary } from './types';

// The homepage layout from GET /api/home: which blocks, in which order, and
// where each block loads its content. Nothing about the homepage is hardcoded.
export type HomeSection = { id: number; type: string; title: string; source: string };

export type Banner = {
  id: number;
  title: string;
  subtitle: string | null;
  image_url: string | null;
  link_url: string;
  cta_label: string;
};

export type BestSeller = ProductSummary & { units_sold_30d: number };

export function useHomeLayout() {
  return useQuery({
    queryKey: ['home-layout'],
    queryFn: async () => (await apiGet<{ data: HomeSection[] }>('/api/home')).data,
  });
}

// Each block loads its OWN content from the source the layout gave it.
// Only homepage endpoints are accepted: a tampered layout can't make the
// frontend fetch arbitrary URLs.
export function useBlockData<T>(source: string) {
  return useQuery({
    queryKey: ['home-block', source],
    queryFn: async () => {
      if (!source.startsWith('/api/home/')) throw new Error(`Refusing block source ${source}`);
      const [path, query = ''] = source.split('?');
      const params = Object.fromEntries(new URLSearchParams(query));
      return (await apiGet<{ data: T }>(path, params)).data;
    },
  });
}
