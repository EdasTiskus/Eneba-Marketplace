import { useState } from 'react';
import { gradientFor } from '../lib/colors';
import styles from './ProductCover.module.css';

type Props = {
  title: string;
  platform: string;
  imageUrl: string | null;
  size?: 'card' | 'large';
};

// Shows the real cover if there is one and it loads; otherwise a generated
// placeholder. So the catalog never depends on a third-party image CDN.
export function ProductCover({ title, platform, imageUrl, size = 'card' }: Props) {
  const [imageFailed, setImageFailed] = useState(false);
  const className = `${styles.cover} ${size === 'large' ? styles.large : ''}`;

  if (imageUrl && !imageFailed) {
    return <img className={className} src={imageUrl} alt={title} onError={() => setImageFailed(true)} />;
  }

  return (
    <div
      className={`${className} ${styles.placeholder}`}
      style={{ background: gradientFor(title) }}
      role="img"
      aria-label={title}
    >
      <span className={styles.platform}>{platform}</span>
      <span className={styles.title}>{title}</span>
    </div>
  );
}
