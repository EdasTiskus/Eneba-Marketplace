import { useEffect, useState, type ReactNode } from 'react';
import { CartContext, MAX_LINES, MAX_QUANTITY, type CartContextValue, type CartItem } from './useCart';

// The cart is just [{ offerId, quantity }] in localStorage: no prices.
// Prices and stock always come fresh from POST /api/cart/quote, and checkout
// prices the order on the server. Being in localStorage (not tied to the
// account), the cart survives signing in and out.
const STORAGE_KEY = 'eneba.cart.v1';

// Reads defensively: localStorage can contain anything (old versions, manual edits).
function readCart(): CartItem[] {
  try {
    const parsed: unknown = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '[]');
    if (!Array.isArray(parsed)) return [];
    return parsed
      .filter((i) => Number.isInteger(i?.offerId) && Number.isInteger(i?.quantity) && i.quantity > 0)
      .map((i) => ({ offerId: i.offerId, quantity: Math.min(i.quantity, MAX_QUANTITY) }))
      .slice(0, MAX_LINES);
  } catch {
    return [];
  }
}

const clamp = (n: number, max: number) => Math.max(1, Math.min(n, max, MAX_QUANTITY));

export function CartProvider({ children }: { children: ReactNode }) {
  const [items, setItems] = useState<CartItem[]>(readCart);

  // Save on every change (syncing React state to an external system).
  useEffect(() => {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
  }, [items]);

  // Another tab changed the cart -> pick it up here too.
  useEffect(() => {
    const onStorage = (event: StorageEvent) => {
      if (event.key === STORAGE_KEY) setItems(readCart());
    };
    window.addEventListener('storage', onStorage);
    return () => window.removeEventListener('storage', onStorage);
  }, []);

  const value: CartContextValue = {
    items,
    count: items.reduce((sum, i) => sum + i.quantity, 0),
    quantityOf: (offerId) => items.find((i) => i.offerId === offerId)?.quantity ?? 0,
    add: (offerId, quantity, maxAvailable) =>
      setItems((current) => {
        const existing = current.find((i) => i.offerId === offerId);
        if (existing) {
          return current.map((i) => (i.offerId === offerId ? { ...i, quantity: clamp(i.quantity + quantity, maxAvailable) } : i));
        }
        if (current.length >= MAX_LINES || maxAvailable < 1) return current;
        return [...current, { offerId, quantity: clamp(quantity, maxAvailable) }];
      }),
    setQuantity: (offerId, quantity) =>
      setItems((current) => current.map((i) => (i.offerId === offerId ? { ...i, quantity: clamp(quantity, MAX_QUANTITY) } : i))),
    remove: (offerId) => setItems((current) => current.filter((i) => i.offerId !== offerId)),
    clear: () => setItems([]),
  };

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
}
