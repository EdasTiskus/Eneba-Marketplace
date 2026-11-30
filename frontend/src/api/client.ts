// The single place that knows where the backend lives.
// Vite replaces import.meta.env.VITE_API_URL at build time:
//   - local dev:  .env.development  -> http://localhost:8000
//   - production: set in Vercel's project settings -> the Render URL
const API_URL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000';

// Thrown for any non-2xx response, so callers can show the status code.
export class ApiError extends Error {
  status: number;

  constructor(status: number, message: string) {
    super(message);
    this.status = status;
  }
}

// Generic GET helper: apiGet<HealthResponse>('/api/health').
// <T> works like generics in C#/Java: the caller states what shape it expects.
export async function apiGet<T>(path: string): Promise<T> {
  const response = await fetch(`${API_URL}${path}`, {
    headers: { Accept: 'application/json' },
  });

  if (!response.ok) {
    throw new ApiError(response.status, `GET ${path} failed with ${response.status}`);
  }

  return (await response.json()) as T;
}
