import type { ComponentType } from 'react';
import { Link } from 'react-router';
import { useBlockData, type HomeSection } from '../../api/home';
import { DesktopIcon, GamepadIcon, HandheldIcon, TagIcon } from '../../components/Icons';
import styles from './HomeBlocks.module.css';

type PlatformShortcut = { slug: string; name: string; count: number };

// Generic icons per platform kind (no brand logos). Unknown platforms from
// the API still get a tile, just with the fallback icon.
const ICONS: Record<string, ComponentType<{ size?: number }>> = {
  steam: DesktopIcon,
  'ea-app': DesktopIcon,
  'ubisoft-connect': DesktopIcon,
  'battle-net': DesktopIcon,
  playstation: GamepadIcon,
  xbox: GamepadIcon,
  nintendo: HandheldIcon,
};

// Platform shortcut tiles. Content from GET /api/home/platforms.
export function PlatformsBlock({ section }: { section: HomeSection }) {
  const platforms = useBlockData<PlatformShortcut[]>(section.source);

  if (platforms.isError || (platforms.data && platforms.data.length === 0)) return null;

  return (
    <nav className={styles.platforms} aria-label={section.title}>
      {platforms.isPending
        ? Array.from({ length: 6 }, (_, i) => <div key={i} className={`${styles.platformTile} ${styles.skeleton}`} />)
        : platforms.data.map((p) => {
            const Icon = ICONS[p.slug] ?? TagIcon;
            return (
              <Link key={p.slug} to={`/store?platform=${encodeURIComponent(p.slug)}`} className={styles.platformTile}>
                <Icon size={30} />
                <span className={styles.platformName}>{p.name}</span>
                <span className={styles.platformCount}>
                  {p.count} {p.count === 1 ? 'product' : 'products'}
                </span>
              </Link>
            );
          })}
    </nav>
  );
}
