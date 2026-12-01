import { useState, type ReactNode } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { ApiError, apiGet, apiPost } from '../../api/client';
import { tokenStorage } from '../../api/tokenStorage';
import type { AuthResponse, User } from '../../api/types';
import { AuthContext, type AuthStatus } from './useAuth';

// Provides auth state to every component (like a service from a DI container).
export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient();
  const [token, setToken] = useState<string | null>(() => tokenStorage.get());

  // Who am I? Only asked when we have a token.
  const me = useQuery({
    queryKey: ['me', token],
    enabled: token !== null,
    staleTime: Infinity, // the user doesn't change by itself during a session
    retry: false,
    queryFn: async () => {
      try {
        return (await apiGet<{ data: User }>('/api/auth/me')).data;
      } catch (error) {
        // Expired or revoked token: forget it, the user is simply a guest now.
        if (error instanceof ApiError && error.status === 401) {
          tokenStorage.clear();
          return null;
        }
        throw error;
      }
    },
  });

  const user = token ? (me.data ?? null) : null;
  const status: AuthStatus = token && me.isPending ? 'loading' : user ? 'authenticated' : 'guest';

  function signIn(response: AuthResponse) {
    const { token: newToken, user: newUser } = response.data;
    tokenStorage.set(newToken);
    queryClient.setQueryData(['me', newToken], newUser); // no extra /me request
    setToken(newToken);
  }

  async function login(email: string, password: string) {
    signIn(await apiPost<AuthResponse>('/api/auth/login', { email, password }));
  }

  async function register(input: { name: string; email: string; password: string; password_confirmation: string }) {
    signIn(await apiPost<AuthResponse>('/api/auth/register', input));
  }

  async function logout() {
    try {
      await apiPost('/api/auth/logout'); // revokes the token on the server
    } finally {
      // Even if the server call fails (offline, already expired), sign out locally.
      tokenStorage.clear();
      setToken(null);
      queryClient.removeQueries({ queryKey: ['me'] });
    }
  }

  return <AuthContext.Provider value={{ user, status, login, register, logout }}>{children}</AuthContext.Provider>;
}
