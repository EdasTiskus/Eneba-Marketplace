import type { ReactNode } from 'react';
import { Navigate, useLocation } from 'react-router';
import { StatusMessage } from '../../components/StatusMessage';
import { useAuth } from './useAuth';
import { loginUrlFor } from './safeRedirect';

// Wraps pages that need a signed-in user (checkout, order history).
// Guests are sent to /login?redirect=<this page> and come back after signing in.
// Note: this is only UX. The real protection is the API ('auth:sanctum').
export function RequireAuth({ children }: { children: ReactNode }) {
  const { status } = useAuth();
  const location = useLocation();

  if (status === 'loading') return <StatusMessage kind="loading" />;
  if (status === 'guest') return <Navigate to={loginUrlFor(location.pathname + location.search)} replace />;
  return children;
}
