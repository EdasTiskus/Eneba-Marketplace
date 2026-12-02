import { useEffect, useRef, useState, type ComponentType } from 'react';
import { Link } from 'react-router';
import { useBlockData, type HomeSection } from '../../api/home';
import {
  BallIcon,
  ChevronLeftIcon,
  ChevronRightIcon,
  ConsoleTowerIcon,
  GamepadIcon,
  HandheldIcon,
  SpiralIcon,
  SteamCloudIcon,
  SwordsIcon,
  TagIcon,
} from '../../components/Icons';
import styles from './HomeBlocks.module.css';

type PlatformShortcut = { slug: string; name: string; count: number };

// One distinct icon per platform (own drawings, not the trademarked logos).
// A platform the frontend doesn't know yet still gets a tile with TagIcon.
const ICONS: Record<string, ComponentType<{ size?: number }>> = {
  steam: SteamCloudIcon,
  playstation: GamepadIcon,
  xbox: ConsoleTowerIcon,
  nintendo: HandheldIcon,
  'battle-net': SwordsIcon,
  'ea-app': BallIcon,
  'ubisoft-connect': SpiralIcon,
};

// Platform shortcuts as a one-row carousel with arrows, like Eneba.
// Content from GET /api/home/platforms (PlatformShortcutsService).
export function PlatformsBlock({ section }: { section: HomeSection }) {
  const platforms = useBlockData<PlatformShortcut[]>(section.source);
  const trackRef = useRef<HTMLDivElement>(null);
  const [canScroll, setCanScroll] = useState({ left: false, right: false });

  // Which arrows are useful? Re-checked on scroll and whenever the row's
  // size changes (window resize, data loaded). ResizeObserver also fires once
  // right after observe(), which gives the initial state.
  useEffect(() => {
    const track = trackRef.current;
    if (!track) return;
    const update = () =>
      setCanScroll({
        left: track.scrollLeft > 1,
        right: track.scrollLeft + track.clientWidth < track.scrollWidth - 1,
      });
    const observer = new ResizeObserver(update);
    observer.observe(track);
    track.addEventListener('scroll', update, { passive: true });
    return () => {
      observer.disconnect();
      track.removeEventListener('scroll', update);
    };
  }, [platforms.data]);

  if (platforms.isError || (platforms.data && platforms.data.length === 0)) return null;

  // Scroll by most of the visible width, so one click shows the next "page".
  const scroll = (direction: 1 | -1) =>
    trackRef.current?.scrollBy({ left: direction * trackRef.current.clientWidth * 0.8, behavior: 'smooth' });

  const showArrows = canScroll.left || canScroll.right;

  return (
    <nav className={styles.platformCarousel} aria-label={section.title}>
      {showArrows && (
        <button type="button" className={styles.arrow} onClick={() => scroll(-1)} disabled={!canScroll.left} aria-label="Previous platforms">
          <ChevronLeftIcon />
        </button>
      )}

      <div className={styles.platformTrack} ref={trackRef}>
        {platforms.isPending
          ? Array.from({ length: 7 }, (_, i) => <div key={i} className={`${styles.platformItem} ${styles.skeleton}`} />)
          : platforms.data.map((p) => {
              const Icon = ICONS[p.slug] ?? TagIcon;
              return (
                <Link
                  key={p.slug}
                  to={`/store?platform=${encodeURIComponent(p.slug)}`}
                  className={styles.platformItem}
                  aria-label={`${p.name}: ${p.count} ${p.count === 1 ? 'product' : 'products'}`}
                >
                  <Icon size={32} />
                  <span className={styles.platformName}>{p.name}</span>
                </Link>
              );
            })}
      </div>

      {showArrows && (
        <button type="button" className={styles.arrow} onClick={() => scroll(1)} disabled={!canScroll.right} aria-label="More platforms">
          <ChevronRightIcon />
        </button>
      )}
    </nav>
  );
}
