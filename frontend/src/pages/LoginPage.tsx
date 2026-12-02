import { useRef, useState, type FormEvent } from 'react';
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router';
import { ApiError } from '../api/client';
import { useDemoAccount, type DemoAccount } from '../api/demo';
import { useAuth } from '../features/auth/useAuth';
import { safeRedirect } from '../features/auth/safeRedirect';
import styles from './AuthPage.module.css';

export function LoginPage() {
  const { login, status } = useAuth();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const redirectParam = searchParams.get('redirect');
  const redirectTo = safeRedirect(redirectParam);

  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<ApiError | null>(null);
  const [submitting, setSubmitting] = useState(false);
  // Direct handle on the password <input>, to move the cursor back into it.
  const passwordRef = useRef<HTMLInputElement>(null);

  const demo = useDemoAccount();

  // Fills both fields; the reviewer still clicks "Sign in" themselves.
  function fillDemo(account: DemoAccount) {
    setEmail(account.email);
    setPassword(account.password);
    setError(null);
  }

  // Already signed in (e.g. opened /login in a new tab): go straight on.
  if (status === 'authenticated') return <Navigate to={redirectTo} replace />;

  async function submit(event: FormEvent) {
    event.preventDefault();
    setSubmitting(true);
    setError(null);
    try {
      await login(email, password);
      navigate(redirectTo, { replace: true }); // back to where the user was (e.g. checkout)
    } catch (err) {
      setError(err instanceof ApiError ? err : new ApiError(0, 'Could not reach the server. Please try again.'));
      // Failed attempt: clear the password (keep the email) and put the cursor
      // back in the password field, ready for the next try.
      setPassword('');
      passwordRef.current?.focus();
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className={styles.page}>
      <form className={styles.card} onSubmit={submit} noValidate>
        <h1>Sign in</h1>
        {redirectParam && <p className={styles.hint}>Sign in to continue.</p>}

        {/* For reviewers: the shared demo account, straight from the API
            (only shown when the server has one configured). */}
        {demo.data && (
          <div className={styles.demo}>
            <p>
              Demo account: <strong>{demo.data.email}</strong> / <strong>{demo.data.password}</strong>
            </p>
            <button type="button" onClick={() => fillDemo(demo.data)}>
              Use demo account
            </button>
          </div>
        )}

        {error && error.status === 429 && <p className={styles.formError}>Too many attempts. Please wait a minute and try again.</p>}
        {error && error.status !== 422 && error.status !== 429 && <p className={styles.formError}>{error.message}</p>}

        <label className={styles.field}>
          Email
          <input type="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} required />
          {error?.field('email') && <span className={styles.fieldError}>{error.field('email')}</span>}
        </label>

        <label className={styles.field}>
          Password
          <input
            ref={passwordRef}
            type="password"
            autoComplete="current-password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            required
          />
          {error?.field('password') && <span className={styles.fieldError}>{error.field('password')}</span>}
        </label>

        <button type="submit" className={styles.submit} disabled={submitting}>
          {submitting ? 'Signing in…' : 'Sign in'}
        </button>

        <p className={styles.switch}>
          No account yet?{' '}
          <Link to={redirectParam ? `/register?redirect=${encodeURIComponent(redirectTo)}` : '/register'}>Create one</Link>
        </p>
      </form>
    </div>
  );
}
