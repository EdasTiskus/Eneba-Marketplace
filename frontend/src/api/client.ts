import { tokenStorage } from './tokenStorage';

// The single place that knows where the backend lives.
// Vite replaces import.meta.env.VITE_API_URL at build time:
//   - local dev:  .env.development  -> http://localhost:8000
//   - production: set in Vercel's project settings -> the Render URL
const API_URL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000';

// Thrown for any non-2xx response. For 422 (validation) it carries Laravel's
// per-field messages, e.g. { email: ['The email has already been taken.'] }.
export class ApiError extends Error {
  status: number;
  fieldErrors: Record<string, string[]>;
  // The full JSON body, for errors that carry more than a message
  // (e.g. 409 { code: 'insufficient_stock', problems: [...] }).
  body: Record<string, unknown>;

  constructor(status: number, message: string, fieldErrors: Record<string, string[]> = {}, body: Record<string, unknown> = {}) {
    super(message);
    this.status = status;
    this.fieldErrors = fieldErrors;
    this.body = body;
  }

  /** Machine-readable error code from the API, if any. */
  get code(): string | undefined {
    return typeof this.body.code === 'string' ? this.body.code : undefined;
  }

  /** First message for a field, or undefined. */
  field(name: string): string | undefined {
    return this.fieldErrors[name]?.[0];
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

type RequestOptions = {
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
  params?: QueryParams;
  body?: unknown;
  headers?: Record<string, string>; // e.g. { 'Idempotency-Key': '…' }
};

// Generic request helper. <T> works like generics in C#/Java: the caller
// states what shape it expects back. Sends the bearer token when signed in.
export async function apiRequest<T>(path: string, { method = 'GET', params, body, headers: extra = {} }: RequestOptions = {}): Promise<T> {
  const headers: Record<string, string> = { Accept: 'application/json', ...extra };
  const token = tokenStorage.get();
  if (token) headers.Authorization = `Bearer ${token}`;
  if (body !== undefined) headers['Content-Type'] = 'application/json';

  const response = await fetch(`${API_URL}${path}${toQueryString(params)}`, {
    method,
    headers,
    body: body !== undefined ? JSON.stringify(body) : undefined,
  });

  if (!response.ok) {
    // Laravel error bodies look like { message, errors? }; tolerate non-JSON too.
    const data = await response.json().catch(() => ({}));
    throw new ApiError(response.status, data.message ?? `${method} ${path} failed with ${response.status}`, data.errors ?? {}, data);
  }

  return response.status === 204 ? (undefined as T) : ((await response.json()) as T);
}

export function apiGet<T>(path: string, params?: QueryParams): Promise<T> {
  return apiRequest<T>(path, { params });
}

export function apiPost<T>(path: string, body?: unknown, headers?: Record<string, string>): Promise<T> {
  return apiRequest<T>(path, { method: 'POST', body, headers });
}
