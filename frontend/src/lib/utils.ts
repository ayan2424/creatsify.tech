import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs));
}

export function whatsappLink(phone: string, text: string): string {
  const clean = (phone || '').trim().replace(/^\+/, '');
  if (!/^[1-9]\d{6,14}$/.test(clean) || clean === '923000000000') return '';
  return `https://wa.me/${clean}?text=${encodeURIComponent(text)}`;
}

export function resolveAvatarUrl(id: number): string {
  const num = (Math.max(0, id - 1) % 8) + 1;
  return `/assets/images/avatars/avatar-${num}.jpg?v=2`;
}

export function hasValidLiveUrl(url?: string | null): boolean {
  return Boolean(url && url.trim() !== '' && url.trim() !== '#');
}
