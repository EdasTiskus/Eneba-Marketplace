import type { ComponentType } from 'react';
import type { HomeSection } from '../../api/home';
import { BannerBlock } from './BannerBlock';
import { PlatformsBlock } from './PlatformsBlock';
import { ProductRowBlock } from './ProductRowBlock';

// Block type (from the API) -> component that renders it.
// The ONLY place the frontend knows block types. Unknown types are skipped,
// so the backend can add a block type without breaking older frontends.
export const BLOCKS: Record<string, ComponentType<{ section: HomeSection }>> = {
  banner: BannerBlock,
  platforms: PlatformsBlock,
  deals: ProductRowBlock,
  best_sellers: ProductRowBlock,
};
