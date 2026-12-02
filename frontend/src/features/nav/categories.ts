// Navigation links, defined once.
//
// CATEGORIES: the full category list. Lives in the side drawer (the main
// navigation, like eneba.com's hamburger menu).
// HIGHLIGHTS: a few promoted views of the store for the top bar. They are
// sort/price views, not categories, so they never repeat what the drawer has.
export const CATEGORIES = [
  // "Store" = everything. No separate "All games" (it was almost the same
  // page): games only is one click in the Type filter, or "New releases".
  { label: 'Store', to: '/store' },
  { label: 'Steam', to: '/store?platform=steam' },
  { label: 'PlayStation', to: '/store?platform=playstation' },
  { label: 'Xbox', to: '/store?platform=xbox' },
  { label: 'Nintendo', to: '/store?platform=nintendo' },
  { label: 'Gift cards', to: '/store?type=gift_card' },
  { label: 'DLC', to: '/store?type=dlc' },
] as const;

export const HIGHLIGHTS = [
  { label: 'Deals', to: '/store?sort=discount&in_stock=1', accent: true },
  { label: 'New releases', to: '/store?type=game&sort=newest', accent: false },
  // €15, not €10: the demo catalog has only one product under €10, and a
  // highlight that leads to a near-empty page looks broken.
  { label: 'Under €15', to: '/store?price_max=1500&in_stock=1&sort=price_asc', accent: false },
] as const;
