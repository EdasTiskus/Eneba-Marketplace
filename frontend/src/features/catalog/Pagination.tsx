import styles from './Pagination.module.css';

type Props = {
  page: number;
  lastPage: number;
  onPageChange: (page: number) => void;
};

export function Pagination({ page, lastPage, onPageChange }: Props) {
  if (lastPage <= 1) return null;

  return (
    <nav className={styles.pagination} aria-label="Pagination">
      <button type="button" disabled={page <= 1} onClick={() => onPageChange(page - 1)}>
        ← Previous
      </button>
      <span>
        Page {page} of {lastPage}
      </span>
      <button type="button" disabled={page >= lastPage} onClick={() => onPageChange(page + 1)}>
        Next →
      </button>
    </nav>
  );
}
