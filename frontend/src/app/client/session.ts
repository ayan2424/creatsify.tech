export type User = {
  id: number;
  email: string;
  name: string;
  company: string;
  mfa: number;
  available: boolean;
  welcome: number;
  devices: { id: number; agent: string; seen: number; current: number }[];
};
export type Session = { user: User | null; csrf: string; registration: string };
let token = '';
export const endpoint = '/api/v1/client/';
export async function request<T = any>(path: string, data?: FormData | Record<string, unknown>): Promise<T> {
  const form = data instanceof FormData;
  const res = await fetch(endpoint + path, {
    method: data ? 'POST' : 'GET',
    cache: 'no-store',
    headers: {
      Accept: 'application/json',
      'X-CSRF-Token': token,
      ...(!form && data ? { 'Content-Type': 'application/json' } : {}),
    },
    body: form ? data : data ? JSON.stringify(data) : undefined,
  });
  const result = await res.json();
  if (!res.ok) {
    if (res.status === 419 || (res.status === 401 && path !== 'login')) location.replace('/client');
    throw Error(result.error || 'Try again.');
  }
  if (result.csrf) token = result.csrf;
  return result;
}
