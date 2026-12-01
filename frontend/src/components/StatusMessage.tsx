import { useSlowFlag } from '../lib/useSlowFlag';
import styles from './StatusMessage.module.css';

type Props =
  | { kind: 'loading' }
  | { kind: 'error'; message?: string; onRetry?: () => void };

// Shared loading/error display for pages that fetch data.
export function StatusMessage(props: Props) {
  const slow = useSlowFlag(props.kind === 'loading');

  if (props.kind === 'loading') {
    return (
      <p className={styles.message}>
        {slow ? 'Waking up the server, this can take up to a minute on the free hosting tier…' : 'Loading…'}
      </p>
    );
  }

  return (
    <div className={`${styles.message} ${styles.error}`}>
      <p>{props.message ?? 'Something went wrong while loading this page.'}</p>
      {props.onRetry && (
        <button type="button" className={styles.retry} onClick={props.onRetry}>
          Try again
        </button>
      )}
    </div>
  );
}
