// The single place that knows where the backend lives.
// Vite replaces import.meta.env.VITE_API_URL at build time:
//   - local dev:  .env.development  -> http://localhost:8000
//   - production: set in Vercel's project settings -> the Render URL
const API_URL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000';

// Thrown for any non-2xx response, so callers can react to the status code.
export class ApiError extends Error {
  status: number;

  constructor(status: number, message: string) {
    super(message);
    this.status = status;
  }
}

export type QueryParams = Record<string, string | number | boolean | string[] | undefined | null>;

// Builds "?platform=steam,xbox&page=2". Empty values are left out; arrays
// become comma lists (the format the backend's FormRequest accepts).
function toQueryString(params: QueryParams = {}): string {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) {
    if (value === undefined || value === null || value === '' || value === false) continue;
    if (Array.isArray(value)) {
      if (value.length > 0) search.set(key, value.join(','));
    } else {
      search.set(key, value === true ? '1' : String(value));
    }
  }
  const query = search.toString();
  return query ? `?${query}` : '';
}

// Generic GET helper: apiGet<Product>('/api/products/elden-ring', { page: 2 }).
// <T> works like generics in C#/Java: the caller states what shape it expects.
export async function apiGet<T>(path: string, params?: QueryParams): Promise<T> {
  const response = await fetch(`${API_URL}${path}${toQueryString(params)}`, {
    headers: { Accept: 'application/json' },
  });

  if (!response.ok) {
    throw new ApiError(response.status, `GET ${path} failed with ${response.status}`);
  }

  return (await response.json()) as T;
}
