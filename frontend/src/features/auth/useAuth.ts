import { createContext, useContext } from 'react';
import type { User } from '../../api/types';

// Shared auth types, context object and hook. The provider component lives in
// AuthContext.tsx (component files should only export components, so Vite's
// hot reload keeps working).

export type AuthStatus = 'loading' | 'authenticated' | 'guest';

export type AuthContextValue = {
  user: User | null;
  status: AuthStatus;
  login: (email: string, password: string) => Promise<void>;
  register: (input: { name: string; email: string; password: string; password_confirmation: string }) => Promise<void>;
  logout: () => Promise<void>;
};

export const AuthContext = createContext<AuthContextValue | null>(null);

export function useAuth(): AuthContextValue {
  const value = useContext(AuthContext);
  if (!value) throw new Error('useAuth must be used inside <AuthProvider>');
  return value;
}
