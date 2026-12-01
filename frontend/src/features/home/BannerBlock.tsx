import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { useBlockData, type Banner, type HomeSection } from '../../api/home';
import { safeRedirect } from '../auth/safeRedirect';
import { gradientFor } from '../../lib/colors';
import styles from './HomeBlocks.module.css';

const ROTATE_MS = 6000;

// Banner carousel. Content from GET /api/home/banners (BannerService).
export function BannerBlock({ section }: { section: HomeSection }) {
  const banners = useBlockData<Banner[]>(section.source);
  const [index, setIndex] = useState(0);
  const [paused, setPaused] = useState(false);
  const count = banners.data?.length ?? 0;

  // Auto-advance, unless hovered or the user prefers reduced motion.
  useEffect(() => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (count < 2 || paused || reducedMotion) return;
    const timer = setInterval(() => setIndex((i) => (i + 1) % count), ROTATE_MS);
    return () => clearInterval(timer);
  }, [count, paused]);

  if (banners.isPending) return <div className={`${styles.banner} ${styles.skeleton}`} />;
  if (banners.isError || count === 0) return null; // a failing block simply doesn't render

  const banner = banners.data[index % count];
  const background = banner.image_url
    ? `linear-gradient(90deg, rgba(27,11,61,0.9), rgba(27,11,61,0.2)), url(${JSON.stringify(banner.image_url)}) center/cover`
    : gradientFor(banner.title);

  return (
    <section
      className={styles.banner}
      style={{ background }}
      aria-roledescription="carousel"
      aria-label={section.title}
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
    >
      <div className={styles.bannerText}>
        <h2>{banner.title}</h2>
        {banner.subtitle && <p>{banner.subtitle}</p>}
        {/* link_url comes from the API: only internal paths are followed. */}
        <Link to={safeRedirect(banner.link_url, '/store')} className={styles.cta}>
          {banner.cta_label}
        </Link>
      </div>

      {count > 1 && (
        <div className={styles.dots}>
          {banners.data.map((b, i) => (
            <button
              key={b.id}
              type="button"
              aria-label={`Show banner ${i + 1}: ${b.title}`}
              aria-current={i === index % count}
              className={i === index % count ? styles.dotActive : undefined}
              onClick={() => setIndex(i)}
            />
          ))}
        </div>
      )}
    </section>
  );
}
