// Category shortcuts: plain links into the (fully API-driven) store with
// filters. Shared by the header row and the side drawer so they can't drift.
export const CATEGORIES = [
  { label: 'All games', to: '/store?type=game' },
  { label: 'Steam', to: '/store?platform=steam' },
  { label: 'PlayStation', to: '/store?platform=playstation' },
  { label: 'Xbox', to: '/store?platform=xbox' },
  { label: 'Nintendo', to: '/store?platform=nintendo' },
  { label: 'Gift cards', to: '/store?type=gift_card' },
  { label: 'DLC', to: '/store?type=dlc' },
] as const;

export const DEALS_LINK = { label: 'Deals', to: '/store?sort=discount&in_stock=1' } as const;
