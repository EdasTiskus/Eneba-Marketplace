import { useQuery } from '@tanstack/react-query';
import { apiGet, apiPost } from './client';
import type { Order, Paginated } from './types';

export type CardInput = { card_number: string; exp_month: number; exp_year: number; cvc: string };

// Step 1: reserve keys, create a pending order. The Idempotency-Key makes a
// repeated request (double click, retry) return the SAME order.
export async function createOrder(items: { offerId: number; quantity: number }[], idempotencyKey: string): Promise<Order> {
  const response = await apiPost<{ data: Order }>(
    '/api/orders',
    { items: items.map((i) => ({ offer_id: i.offerId, quantity: i.quantity })) },
    { 'Idempotency-Key': idempotencyKey },
  );
  return response.data;
}

// Step 2: charge the (test) card. Returns the order: 'paid' (with keys) or 'failed'.
export async function payOrder(orderId: string, card: CardInput): Promise<Order> {
  return (await apiPost<{ data: Order }>(`/api/orders/${orderId}/pay`, card)).data;
}

export function useOrder(id: string) {
  return useQuery({
    queryKey: ['order', id],
    queryFn: async () => (await apiGet<{ data: Order }>(`/api/orders/${encodeURIComponent(id)}`)).data,
  });
}

export function useOrders() {
  return useQuery({
    queryKey: ['orders'],
    queryFn: () => apiGet<Paginated<Order>>('/api/orders'),
  });
}
