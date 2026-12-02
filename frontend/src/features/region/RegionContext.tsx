import { useEffect, useState, type ReactNode } from 'react';
import { DEFAULT_REGION, RegionContext } from './useRegion';

const STORAGE_KEY = 'eneba.region';

export function RegionProvider({ children }: { children: ReactNode }) {
  const [region, setRegion] = useState(() => localStorage.getItem(STORAGE_KEY) ?? DEFAULT_REGION);

  useEffect(() => {
    localStorage.setItem(STORAGE_KEY, region);
  }, [region]);

  return (
    <RegionContext.Provider
      value={{
        region,
        setRegion,
        // A GLOBAL key works everywhere; a regional key only in its region.
        worksIn: (productRegion) => productRegion === 'global' || productRegion === region,
      }}
    >
      {children}
    </RegionContext.Provider>
  );
}
