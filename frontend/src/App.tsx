import { useEffect, useState } from 'react';
import { apiGet } from './api/client';
import styles from './App.module.css';

// The JSON shape returned by GET /api/health (see backend/routes/api.php).
type HealthResponse = {
  status: 'ok' | 'degraded';
  database: 'ok' | 'unreachable';
  db_version?: string;
  time?: string;
};

// The page is always in exactly one of these states.
// (A "discriminated union": like a sealed class hierarchy in C#/Java.)
type State =
  | { kind: 'loading'; slow: boolean }
  | { kind: 'ok'; data: HealthResponse }
  | { kind: 'error'; message: string };

function App() {
  const [state, setState] = useState<State>({ kind: 'loading', slow: false });

  // Runs once after the first render ([] = no dependencies to re-run on).
  useEffect(() => {
    let cancelled = false;

    // Render's free tier sleeps when idle; the first request can take ~30-60 s.
    const slowTimer = setTimeout(() => {
      if (!cancelled) setState({ kind: 'loading', slow: true });
    }, 3000);

    apiGet<HealthResponse>('/api/health')
      .then((data) => {
        if (!cancelled) setState({ kind: 'ok', data });
      })
      .catch((err: Error) => {
        if (!cancelled) setState({ kind: 'error', message: err.message });
      })
      .finally(() => clearTimeout(slowTimer));

    // Cleanup: if the component disappears before the request finishes,
    // ignore the late result instead of updating a component that's gone.
    return () => {
      cancelled = true;
      clearTimeout(slowTimer);
    };
  }, []);

  return (
    <main className={styles.page}>
      <h1 className={styles.title}>Eneba Marketplace</h1>
      <p className={styles.subtitle}>Skeleton: frontend → API → database</p>

      <section className={styles.card}>
        {state.kind === 'loading' && (
          <p>{state.slow ? 'Waking up the server, this can take up to a minute…' : 'Checking API…'}</p>
        )}

        {state.kind === 'ok' && (
          <dl className={styles.list}>
            <dt>API</dt>
            <dd className={styles.good}>{state.data.status}</dd>
            <dt>Database</dt>
            <dd className={state.data.database === 'ok' ? styles.good : styles.bad}>
              {state.data.database}
            </dd>
            {state.data.db_version && (
              <>
                <dt>Postgres</dt>
                <dd>{state.data.db_version.split(' on ')[0]}</dd>
              </>
            )}
          </dl>
        )}

        {state.kind === 'error' && (
          <p className={styles.bad}>Could not reach the API: {state.message}</p>
        )}
      </section>
    </main>
  );
}

export default App;
