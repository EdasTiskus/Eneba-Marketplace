import { useState } from 'react';
import { gradientFor } from '../lib/colors';
import styles from './ProductCover.module.css';

type Props = {
  title: string;
  platform: string;
  imageUrl: string | null;
  size?: 'card' | 'large';
  showPlatform?: boolean; // cards draw their own platform strip instead
};

// Shows the real cover if there is one and it loads; otherwise a generated
// placeholder. So the catalog never depends on a third-party image CDN
// (covers come from Steam's and eneba's CDNs, see ImageSeeder).
export function ProductCover({ title, platform, imageUrl, size = 'card', showPlatform = true }: Props) {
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
        className={`${className} ${boxArt ? styles.anchorTop : ''} ${imageUrl === wideUrl ? styles.wide : ''}`}
        onLoad={(e) => {
          if (e.currentTarget.naturalWidth > e.currentTarget.naturalHeight) setWideUrl(imageUrl);
        }}
        src={imageUrl}
        alt={title}
        // Only download covers when they scroll near the screen.
        loading={size === 'large' ? 'eager' : 'lazy'}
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
