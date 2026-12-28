'use client';

import { createContext, useContext } from 'react';
import type { HomeBlock } from '@/types/creatsify';

export const LayoutContext = createContext<HomeBlock[] | null>(null);

export function useHomeBlock(key: string) {
  return useContext(LayoutContext)?.find(block => block.key === key);
}

export function useHomeLink() {
  const layout = useContext(LayoutContext);
  return (key: string, fallback: string) =>
    layout && !layout.some(item => item.key === key && item.active) ? fallback : '#' + key;
}
