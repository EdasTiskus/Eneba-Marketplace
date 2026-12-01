// The only place that reads/writes the auth token in localStorage.
// (Trade-off from docs/ARCHITECTURE.md: tokens in localStorage are readable by
// XSS, so the app never renders raw HTML; the token also expires after 7 days.)
const KEY = 'eneba.authToken';

export const tokenStorage = {
  get(): string | null {
    return localStorage.getItem(KEY);
  },
  set(token: string): void {
    localStorage.setItem(KEY, token);
  },
  clear(): void {
    localStorage.removeItem(KEY);
  },
};
