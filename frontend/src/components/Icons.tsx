// Small inline SVG icons (no icon library). They use currentColor, so they
// take the text colour of wherever they're placed. Generic shapes only: no
// brand logos (those are the platforms' trademarks).
import type { ReactNode } from 'react';

type IconProps = { size?: number; className?: string };

function Svg({ size = 22, className, children }: IconProps & { children: ReactNode }) {
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={2}
      strokeLinecap="round"
      strokeLinejoin="round"
      className={className}
      aria-hidden="true"
    >
      {children}
    </svg>
  );
}

export const SearchIcon = (p: IconProps) => (
  <Svg {...p}>
    <circle cx="11" cy="11" r="7" />
    <path d="m20 20-3.5-3.5" />
  </Svg>
);

export const HeartIcon = ({ filled, ...p }: IconProps & { filled?: boolean }) => (
  <Svg {...p}>
    <path
      d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"
      fill={filled ? 'currentColor' : 'none'}
    />
  </Svg>
);

export const CartIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="M3 4h2l2.4 11h10.2L20 8H6.2" />
    <circle cx="9" cy="19.5" r="1.3" />
    <circle cx="17" cy="19.5" r="1.3" />
  </Svg>
);

export const UserIcon = (p: IconProps) => (
  <Svg {...p}>
    <circle cx="12" cy="8" r="4" />
    <path d="M4 21c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5" />
  </Svg>
);

export const LogoutIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3" />
    <path d="M10 16l-4-4 4-4M6 12h10" />
  </Svg>
);

export const ChevronDownIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="m6 9 6 6 6-6" />
  </Svg>
);

export const CheckIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="m5 12.5 4.5 4.5L19 7" />
  </Svg>
);

export const XIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="M6 6l12 12M18 6 6 18" />
  </Svg>
);

export const MenuIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="M4 6h16M4 12h16M4 18h16" />
  </Svg>
);

export const ChevronLeftIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="m15 6-6 6 6 6" />
  </Svg>
);

export const ChevronRightIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="m9 6 6 6-6 6" />
  </Svg>
);

// ---- Platform icons: own simple drawings that SUGGEST each platform.
// Deliberately not the real logos (those are trademarks). ----

/** Steam: rising steam clouds. */
export const SteamCloudIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="M7 20a4 4 0 0 1-1-7.9 5.5 5.5 0 0 1 10.7-1.6A4 4 0 0 1 17.5 20z" />
    <path d="M9 6.5c0-1.2 1.2-1.5 1.2-2.7M13.5 6.5c0-1.2 1.2-1.5 1.2-2.7" />
  </Svg>
);

/** Xbox: a console tower. */
export const ConsoleTowerIcon = (p: IconProps) => (
  <Svg {...p}>
    <rect x="7" y="2.5" width="10" height="19" rx="1.5" />
    <circle cx="12" cy="7" r="1.6" />
    <path d="M10 16h4M10 18.5h4" />
  </Svg>
);

/** Battle.net: crossed swords. */
export const SwordsIcon = (p: IconProps) => (
  <Svg {...p}>
    {/* Sword 1: blade top-left -> bottom-right, crossguard, grip */}
    <path d="M14.5 17.5 3 6V3h3l11.5 11.5" />
    <path d="m13 19 6-6M16 16l4 4M19 21l2-2" />
    {/* Sword 2: mirrored */}
    <path d="M14.5 6.5 18 3h3v3l-3.5 3.5" />
    <path d="m5 14 4 4M7 17l-3 3M3 19l2 2" />
  </Svg>
);

/** EA app: a sports ball. */
export const BallIcon = (p: IconProps) => (
  <Svg {...p}>
    <circle cx="12" cy="12" r="9" />
    <path d="m12 7 4 3-1.5 4.5h-5L8 10z" />
    <path d="M12 7V3M16 10l4-1.5M14.5 14.5 17 18M9.5 14.5 7 18M8 10 4 8.5" />
  </Svg>
);

/** Ubisoft Connect: a spiral. */
export const SpiralIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="M12 12c0-1 .9-1.6 1.8-1.3 1.3.4 1.6 2 .9 3-1 1.4-3.2 1.5-4.5.3-1.6-1.5-1.5-4.1.1-5.6 2-1.8 5.2-1.6 7 .4 2.1 2.3 1.8 6-.6 8-2.7 2.3-6.9 1.9-9.2-.8" />
  </Svg>
);

// ---- Generic category icons ----

export const DesktopIcon = (p: IconProps) => (
  <Svg {...p}>
    <rect x="3" y="4" width="18" height="12" rx="1.5" />
    <path d="M9 20h6M12 16v4" />
  </Svg>
);

export const GamepadIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="M7 8h10a4 4 0 0 1 3.9 4.9l-.8 3.6a2.2 2.2 0 0 1-3.9.8L14.5 15h-5l-1.7 2.3a2.2 2.2 0 0 1-3.9-.8l-.8-3.6A4 4 0 0 1 7 8z" />
    <path d="M8 11v3M6.5 12.5h3M16 12h.01M18 13.5h.01" />
  </Svg>
);

export const HandheldIcon = (p: IconProps) => (
  <Svg {...p}>
    <rect x="2" y="6" width="20" height="12" rx="3" />
    <rect x="7" y="8.5" width="10" height="7" rx="1" />
    <path d="M4.5 11h.01M19.5 13h.01" />
  </Svg>
);

export const GiftCardIcon = (p: IconProps) => (
  <Svg {...p}>
    <rect x="3" y="6" width="18" height="12" rx="1.5" />
    <path d="M3 10h18M8 6v12" />
  </Svg>
);

export const TagIcon = (p: IconProps) => (
  <Svg {...p}>
    <path d="M3 12V4h8l10 10-8 8L3 12z" />
    <circle cx="7.5" cy="7.5" r="1.5" />
  </Svg>
);
