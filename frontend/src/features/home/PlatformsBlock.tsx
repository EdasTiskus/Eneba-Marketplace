import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router';
import { useBlockData, type HomeSection } from '../../api/home';
import { ChevronLeftIcon, ChevronRightIcon } from '../../components/Icons';
import styles from './HomeBlocks.module.css';

type PlatformShortcut = { slug: string; name: string; count: number };

// Clean letter badges instead of icons: recognisable platform logos are
// trademarks, and our own drawn "hint" icons were confusing (a football for
// EA). Known platforms get their usual abbreviation...
const BADGE: Record<string, string> = {
  steam: 'S',
  playstation: 'PS',
  xbox: 'XB',
  nintendo: 'N',
  'battle-net': 'B',
  'ea-app': 'EA',
  'ubisoft-connect': 'U',
};

// ...and anything new from the API gets its initials ("Epic Games" -> "EG").
function initials(name: string): string {
  const words = name.replace(/[^\p{L}\p{N} ]/gu, ' ').split(/\s+/).filter(Boolean);
  return (words.length > 1 ? words[0][0] + words[1][0] : (words[0] ?? '?').slice(0, 2)).toUpperCase();
}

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
          : platforms.data.map((p) => (
              <Link
                key={p.slug}
                to={`/store?platform=${encodeURIComponent(p.slug)}`}
                className={styles.platformItem}
                aria-label={`${p.name}: ${p.count} ${p.count === 1 ? 'product' : 'products'}`}
              >
                <span className={styles.badge} aria-hidden="true">
                  {BADGE[p.slug] ?? initials(p.name)}
                </span>
                <span className={styles.platformName}>{p.name}</span>
              </Link>
            ))}
      </div>

      {showArrows && (
        <button type="button" className={styles.arrow} onClick={() => scroll(1)} disabled={!canScroll.right} aria-label="More platforms">
          <ChevronRightIcon />
        </button>
      )}
    </nav>
  );
}
