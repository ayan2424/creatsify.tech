'use client';
import { Measurement } from './Measurement';
import { useReportWebVitals } from 'next/web-vitals';
import { measurementChoice, track } from '@/lib/traffic';

import React, { createContext, useContext, useEffect, useState, useCallback } from 'react';
import { usePathname } from 'next/navigation';
import { MotionConfig } from 'motion/react';
type Theme = 'dark' | 'light';

interface ThemeContextValue {
  theme: Theme;
  toggleTheme: () => void;
  setTheme: (next: Theme) => void;
}

const ThemeContext = createContext<ThemeContextValue>({
  theme: 'dark',
  toggleTheme: () => {},
  setTheme: () => {},
});

export function useTheme() {
  return useContext(ThemeContext);
}

function reportVital({ name, value }: { name: string; value: number }) {
  if (!['LCP', 'INP', 'CLS'].includes(name) || measurementChoice() !== 'yes') return;
  void fetch('/api/v1/analytics/hit', {
    method: 'POST', keepalive: true, headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ event: 'vital', name, value }),
  }).catch(() => {});
}

export function Providers({ children }: { children: React.ReactNode }) {
  useReportWebVitals(reportVital);
  const [theme, setThemeState] = useState<Theme>('dark');
  const pathname = usePathname();

  useEffect(() => {
    try {
      const stored =
        (localStorage.getItem('creatsify-theme') as Theme | null) ||
        (localStorage.getItem('creatsify_theme') as Theme | null);
      const initial: Theme =
        stored === 'light' || stored === 'dark'
          ? stored
          : window.matchMedia('(prefers-color-scheme: light)').matches
          ? 'light'
          : 'dark';
      setThemeState(initial);
      document.documentElement.dataset.theme = initial;
      document.documentElement.setAttribute('data-theme', initial);
    } catch {
      document.documentElement.dataset.theme = 'dark';
    }
  }, []);

  const setTheme = useCallback((next: Theme) => {
    setThemeState(next);
    document.documentElement.dataset.theme = next;
    document.documentElement.setAttribute('data-theme', next);
    try {
      localStorage.setItem('creatsify-theme', next);
      localStorage.setItem('creatsify_theme', next);
    } catch {
      // Storage unavailable
    }
  }, []);

  const toggleTheme = useCallback(() => {
    setThemeState((prev) => {
      const next: Theme = prev === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.theme = next;
      document.documentElement.setAttribute('data-theme', next);
      try {
        localStorage.setItem('creatsify-theme', next);
        localStorage.setItem('creatsify_theme', next);
      } catch {
        // Storage unavailable
      }
      return next;
    });
  }, []);

  // Keep wheel and touch input on the browser compositor even while a
  // character is decoding. The effects observe native scroll positions.
  useEffect(() => {
    if (!pathname || window.parent !== window) return;
    track('pageview');
    const outbound = (event: MouseEvent) => {
      if (!(event.target instanceof Element)) return;
      if (event.target.closest('[data-package-choice]')) track('package');
      const link = event.target.closest('a');
      if (link?.hostname === 'wa.me') track('whatsapp');
      if (link && /(^|\.)gumroad\.com$/i.test(link.hostname) && link.pathname.startsWith('/l/')) track('checkout');
    };
    document.addEventListener('click', outbound);
    return () => document.removeEventListener('click', outbound);
  }, [pathname]);

  return (
    <ThemeContext.Provider value={{ theme, toggleTheme, setTheme }}>
      <MotionConfig reducedMotion="user">{children}</MotionConfig>
      {pathname !== '/privacy' && <Measurement />}
    </ThemeContext.Provider>
  );
}
