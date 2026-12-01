import { Link } from 'react-router';

export function NotFoundPage() {
  return (
    <div style={{ padding: 'var(--space-5)', textAlign: 'center' }}>
      <h1>Page not found</h1>
      <Link to="/store" style={{ color: 'var(--color-accent)' }}>
        Go to the store
      </Link>
    </div>
  );
}
