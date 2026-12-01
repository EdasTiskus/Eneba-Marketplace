import { createContext, useContext } from 'react';

// Shared cart types, limits, context object and hook. The provider component
// lives in CartContext.tsx (component files should only export components).

// The cart is just [{ offerId, quantity }]: no prices (those come from the server).
export type CartItem = { offerId: number; quantity: number };

export const MAX_QUANTITY = 10; // same limits as the backend's CartQuoteRequest
export const MAX_LINES = 20;

export type CartContextValue = {
  items: CartItem[];
  count: number; // total number of keys in the cart
  quantityOf: (offerId: number) => number;
  /** Adds `quantity`, never exceeding `maxAvailable` (current stock) or MAX_QUANTITY. */
  add: (offerId: number, quantity: number, maxAvailable: number) => void;
  setQuantity: (offerId: number, quantity: number) => void;
  remove: (offerId: number) => void;
  clear: () => void;
};

export const CartContext = createContext<CartContextValue | null>(null);

export function useCart(): CartContextValue {
  const value = useContext(CartContext);
  if (!value) throw new Error('useCart must be used inside <CartProvider>');
  return value;
}
