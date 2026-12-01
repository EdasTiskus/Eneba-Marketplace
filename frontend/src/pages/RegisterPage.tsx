import { useState, type ChangeEvent, type FormEvent } from 'react';
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router';
import { ApiError } from '../api/client';
import { useAuth } from '../features/auth/useAuth';
import { safeRedirect } from '../features/auth/safeRedirect';
import styles from './AuthPage.module.css';

export function RegisterPage() {
  const { register, status } = useAuth();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const redirectParam = searchParams.get('redirect');
  const redirectTo = safeRedirect(redirectParam);

  const [form, setForm] = useState({ name: '', email: '', password: '', password_confirmation: '' });
  const [error, setError] = useState<ApiError | null>(null);
  const [submitting, setSubmitting] = useState(false);

  if (status === 'authenticated') return <Navigate to={redirectTo} replace />;

  // One change handler for all inputs: the input's name picks the field.
  const set = (field: keyof typeof form) => (e: ChangeEvent<HTMLInputElement>) =>
    setForm((f) => ({ ...f, [field]: e.target.value }));

  async function submit(event: FormEvent) {
    event.preventDefault();
    setSubmitting(true);
    setError(null);
    try {
      await register(form);
      navigate(redirectTo, { replace: true });
    } catch (err) {
      setError(err instanceof ApiError ? err : new ApiError(0, 'Could not reach the server. Please try again.'));
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className={styles.page}>
      <form className={styles.card} onSubmit={submit} noValidate>
        <h1>Create account</h1>

        {error && error.status === 429 && <p className={styles.formError}>Too many sign-ups from this network. Please try again later.</p>}
        {error && error.status !== 422 && error.status !== 429 && <p className={styles.formError}>{error.message}</p>}

        <label className={styles.field}>
          Name
          <input autoComplete="name" value={form.name} onChange={set('name')} required />
          {error?.field('name') && <span className={styles.fieldError}>{error.field('name')}</span>}
        </label>

        <label className={styles.field}>
          Email
          <input type="email" autoComplete="email" value={form.email} onChange={set('email')} required />
          {error?.field('email') && <span className={styles.fieldError}>{error.field('email')}</span>}
        </label>

        <label className={styles.field}>
          Password <span className={styles.note}>(at least 8 characters)</span>
          <input type="password" autoComplete="new-password" value={form.password} onChange={set('password')} required />
          {error?.field('password') && <span className={styles.fieldError}>{error.field('password')}</span>}
        </label>

        <label className={styles.field}>
          Repeat password
          <input type="password" autoComplete="new-password" value={form.password_confirmation} onChange={set('password_confirmation')} required />
        </label>

        <button type="submit" className={styles.submit} disabled={submitting}>
          {submitting ? 'Creating account…' : 'Create account'}
        </button>

        <p className={styles.switch}>
          Already have an account?{' '}
          <Link to={redirectParam ? `/login?redirect=${encodeURIComponent(redirectTo)}` : '/login'}>Sign in</Link>
        </p>
      </form>
    </div>
  );
}
