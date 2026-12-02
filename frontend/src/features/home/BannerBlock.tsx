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
  // Per image URL, so each banner in the carousel is judged on its own image.
  const [failedUrls, setFailedUrls] = useState<Set<string>>(new Set());
  const [squareUrls, setSquareUrls] = useState<Set<string>>(new Set());
  const count = banners.data?.length ?? 0;

  // Auto-advance, unless hovered or the user prefers reduced motion.
  // A one-shot timer that restarts whenever `index` changes: after the user
  // picks a banner with a dot, it stays a full ROTATE_MS (with setInterval it
  // could be replaced a moment later, found while testing on a phone).
  useEffect(() => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (count < 2 || paused || reducedMotion) return;
    const timer = setTimeout(() => setIndex((i) => (i + 1) % count), ROTATE_MS);
    return () => clearTimeout(timer);
  }, [count, paused, index]);

  if (banners.isPending) return <div className={`${styles.banner} ${styles.skeleton}`} />;
  if (banners.isError || count === 0) return null; // a failing block simply doesn't render

  const banner = banners.data[index % count];
  // The image is a real <img>, not a CSS background, because only <img> has
  // onError: if the CDN refuses it, we drop it and the gradient shows instead.
  const showImage = banner.image_url !== null && !failedUrls.has(banner.image_url);
  const imageClass = squareUrls.has(banner.image_url ?? '') ? styles.bannerImageSquare : styles.bannerImage;

  return (
    <section
      className={styles.banner}
      style={{ background: gradientFor(banner.title) }}
      aria-roledescription="carousel"
      aria-label={section.title}
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
    >
      {showImage && banner.image_url && (
        <>
          <img
            key={banner.image_url}
            className={imageClass}
            src={banner.image_url}
            alt="" // decorative: the banner's text says what it is
            decoding="async"
            referrerPolicy="no-referrer"
            onLoad={(e) => {
              // Wide art (Steam heroes, ~3:1) fills the banner. A square-ish
              // product image (a gift card) would be cropped to a blurry
              // strip, so it is shown whole on the right instead.
              const img = e.currentTarget;
              if (img.naturalWidth / img.naturalHeight < 1.5) {
                setSquareUrls((s) => new Set(s).add(banner.image_url!));
              }
            }}
            onError={() => setFailedUrls((s) => new Set(s).add(banner.image_url!))}
          />
          <div className={styles.bannerShade} />
        </>
      )}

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
