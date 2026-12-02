import { useQuery } from '@tanstack/react-query';
import { apiGet } from './client';

export type DemoAccount = { email: string; password: string };

// The shared demo account for reviewers (GET /api/auth/demo-account). The API
// answers 404 when no demo account is configured; the login page then just
// doesn't show the box (4xx errors aren't retried, see main.tsx).
export function useDemoAccount() {
  return useQuery({
    queryKey: ['demo-account'],
    queryFn: async () => (await apiGet<{ data: DemoAccount }>('/api/auth/demo-account')).data,
    staleTime: Infinity, // doesn't change while the page is open
  });
}
