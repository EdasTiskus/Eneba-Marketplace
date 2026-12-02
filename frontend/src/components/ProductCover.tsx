import { useState } from 'react';
import { gradientFor } from '../lib/colors';
import styles from './ProductCover.module.css';

type Props = {
  title: string;
  platform: string;
  imageUrl: string | null;
  size?: 'card' | 'large';
  showPlatform?: boolean; // cards draw their own platform strip instead
  priority?: boolean; // visible right away (first row): load now, not lazily
};

// Shows the real cover if there is one and it loads; otherwise a generated
// placeholder. So the catalog never depends on a third-party image CDN
// (covers come from Steam's and eneba's CDNs, see ImageSeeder).
export function ProductCover({ title, platform, imageUrl, size = 'card', showPlatform = true, priority = false }: Props) {
  // Until the image has loaded, the <img> shows a shimmer (its CSS
  // background) instead of an empty dark box. Per URL, like failedUrl below.
  const [loadedUrl, setLoadedUrl] = useState<string | null>(null);
  // Remember WHICH url failed, not just "failed": if React reuses this
  // component for another product (e.g. navigating between product pages),
  // the new product's image still gets its own chance to load.
  const [failedUrl, setFailedUrl] = useState<string | null>(null);
  // Same idea for landscape art (e.g. Steam's 616x353 capsule, used where no
  // portrait cover exists): cropping it to 3:4 would cut the title off, so
  // it's shown whole, centred on the card's dark background.
  const [wideUrl, setWideUrl] = useState<string | null>(null);
  const className = `${styles.cover} ${size === 'large' ? styles.large : ''}`;

  if (imageUrl && imageUrl !== failedUrl) {
    // eneba's images are box art: platform bar at the top, age rating at the
    // bottom. Cropped from the bottom, the top bar stays whole. Steam's library
    // art is made to be cropped evenly, so it stays centred.
    const boxArt = imageUrl.startsWith('https://imgproxy.eneba.games/');
    return (
      <img
        className={`${className} ${boxArt ? styles.anchorTop : ''} ${imageUrl === wideUrl ? styles.wide : ''} ${imageUrl !== loadedUrl ? styles.loading : ''}`}
        onLoad={(e) => {
          setLoadedUrl(imageUrl);
          if (e.currentTarget.naturalWidth > e.currentTarget.naturalHeight) setWideUrl(imageUrl);
        }}
        src={imageUrl}
        alt={title}
        // Covers below the fold download only when they scroll near the
        // screen; the first row (priority) and the big product cover load at
        // once, with high network priority.
        loading={size === 'large' || priority ? 'eager' : 'lazy'}
        fetchPriority={size === 'large' || priority ? 'high' : 'auto'}
        decoding="async"
        // Don't tell the image CDNs which page the visitor is on. Both CDNs
        // were tested to serve images without a Referer too.
        referrerPolicy="no-referrer"
        onError={() => setFailedUrl(imageUrl)}
      />
    );
  }

  return (
    <div
      className={`${className} ${styles.placeholder}`}
      style={{ background: gradientFor(title) }}
      role="img"
      aria-label={title}
    >
      {showPlatform ? <span className={styles.platform}>{platform}</span> : <span />}
      <span className={styles.title}>{title}</span>
    </div>
  );
}
