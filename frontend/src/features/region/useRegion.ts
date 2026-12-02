import { createContext, useContext } from 'react';

// The buyer's region (where they will activate keys). Stored in the browser.
// Currency is fixed to EUR in this project (single-currency scope).
export type RegionContextValue = {
  region: string; // region code from /api/filters, e.g. 'europe'
  setRegion: (code: string) => void;
  /** Can a key for `productRegion` be activated in the buyer's region? */
  worksIn: (productRegion: string) => boolean;
};

export const DEFAULT_REGION = 'europe';
export const CURRENCY = 'EUR';

export const RegionContext = createContext<RegionContextValue | null>(null);

export function useRegion(): RegionContextValue {
  const value = useContext(RegionContext);
  if (!value) throw new Error('useRegion must be used inside <RegionProvider>');
  return value;
}
