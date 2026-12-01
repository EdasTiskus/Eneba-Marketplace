import { useState } from 'react';
import styles from './ProductCover.module.css';

type Props = {
  title: string;
  platform: string;
  imageUrl: string | null;
  size?: 'card' | 'large';
};

// Small deterministic string hash -> the same title always gets the same color.
function hueFor(text: string): number {
  let hash = 0;
  for (const char of text) {
    hash = (hash * 31 + char.charCodeAt(0)) | 0; // | 0 keeps it a 32-bit integer
  }
  return Math.abs(hash) % 360;
}

// Shows the real cover if there is one and it loads; otherwise a generated
// placeholder. So the catalog never depends on a third-party image CDN.
export function ProductCover({ title, platform, imageUrl, size = 'card' }: Props) {
  const [imageFailed, setImageFailed] = useState(false);
  const className = `${styles.cover} ${size === 'large' ? styles.large : ''}`;

  if (imageUrl && !imageFailed) {
    return <img className={className} src={imageUrl} alt={title} onError={() => setImageFailed(true)} />;
  }

  const hue = hueFor(title);
  return (
    <div
      className={`${className} ${styles.placeholder}`}
      style={{ background: `linear-gradient(160deg, hsl(${hue} 70% 45%), hsl(${(hue + 50) % 360} 65% 22%))` }}
      role="img"
      aria-label={title}
    >
      <span className={styles.platform}>{platform}</span>
      <span className={styles.title}>{title}</span>
    </div>
  );
}
