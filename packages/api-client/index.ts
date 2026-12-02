export type ApiError = { status: number; code?: string; message: string };
export type ApiClientOptions = { baseUrl?: string; token?: string; timeoutMs?: number; onUnauthorized?: () => void };

export class ApiRequestError extends Error {
  constructor(public readonly details: ApiError) { super(details.message); this.name = 'ApiRequestError'; }
}

export function createApiClient(options: ApiClientOptions = {}) {
  const baseUrl = (options.baseUrl ?? 'http://localhost:3006/api/v1').replace(/\/$/, '');
  return async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), options.timeoutMs ?? 8000);
    try {
      const headers = new Headers(init.headers);
      headers.set('Accept', 'application/json');
      if (init.body && !headers.has('Content-Type')) headers.set('Content-Type', 'application/json');
      if (options.token) headers.set('Authorization', `Bearer ${options.token}`);
      const response = await fetch(`${baseUrl}${path.startsWith('/') ? path : `/${path}`}`, { ...init, headers, signal: controller.signal });
      const body = await response.json().catch(() => undefined);
      if (response.status === 401) options.onUnauthorized?.();
      if (!response.ok) throw new ApiRequestError({ status: response.status, code: body?.code, message: body?.message ?? `Request failed (${response.status})` });
      return body as T;
    } finally { clearTimeout(timer); }
  };
}
