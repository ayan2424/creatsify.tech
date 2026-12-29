'use client';
import { createContext, useContext } from 'react';

export type Staff = { id: number; name: string; email: string; role: string };
export type Session = { user: Staff | null; permissions: string[]; csrf: string; requiresCode?: boolean };
let csrf = '';
export class DeskError extends Error {
  constructor(
    message: string,
    public status: number,
  ) {
    super(message);
  }
}
export async function api<T = any>(path: string, payload?: unknown): Promise<T> {
  const form = payload instanceof FormData;
  const response = await fetch('/api/v1/admin' + path, {
    method: payload === undefined ? 'GET' : 'POST',
    credentials: 'same-origin',
    cache: 'no-store',
    headers: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-Token': csrf,
      ...(!form && payload !== undefined ? { 'Content-Type': 'application/json' } : {}),
    },
    body: form ? payload : JSON.stringify(payload),
  });
  const data = await response.json().catch(() => null);
  if (data?.csrf) csrf = data.csrf;
  if (!response.ok || !data || data.success === false) {
    if (response.status === 419 || (response.status === 401 && !['/login', '/session'].includes(path)))
      window.dispatchEvent(new Event('desk-expired'));
    throw new DeskError(data?.error || 'Unable to complete this request. Please retry.', response.status);
  }
  return data as T;
}
export const DeskContext = createContext<{
  user: Staff;
  can: (permission: string) => boolean;
  toast: (message: string) => void;
  confirm: (message: string) => Promise<boolean>;
  refresh: () => Promise<void>;
} | null>(null);
export function useDesk() {
  const ctx = useContext(DeskContext);
  if (!ctx) throw new Error('Sign in to use the studio.');
  return ctx;
}
