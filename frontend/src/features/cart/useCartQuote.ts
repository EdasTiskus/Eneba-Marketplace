import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { apiPost } from '../../api/client';
import type { CartQuote } from '../../api/types';
import type { CartItem } from './useCart';

// Current prices and stock for the cart, from the server.
// Always re-fetched when the cart is opened: prices and stock can change at
// any time, and the cart must never show stale numbers.
export function useCartQuote(items: CartItem[]) {
  return useQuery({
    queryKey: ['cart-quote', items],
    queryFn: async () =>
      (
        await apiPost<{ data: CartQuote }>('/api/cart/quote', {
          items: items.map((i) => ({ offer_id: i.offerId, quantity: i.quantity })),
        })
      ).data,
    enabled: items.length > 0,
    staleTime: 0,
    refetchOnMount: 'always',
    placeholderData: keepPreviousData, // keep the list visible while a quantity change re-prices
  });
}
