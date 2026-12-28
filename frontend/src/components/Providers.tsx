'use client';
import { track } from '@/lib/traffic';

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

export function Providers({ children }: { children: React.ReactNode }) {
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
      if (event.target instanceof Element && event.target.closest('a[href^="https://wa.me/"]')) track('whatsapp');
    };
    document.addEventListener('click', outbound);
    return () => document.removeEventListener('click', outbound);
  }, [pathname]);

  return (
    <ThemeContext.Provider value={{ theme, toggleTheme, setTheme }}>
      <MotionConfig reducedMotion="user">{children}</MotionConfig>
    </ThemeContext.Provider>
  );
}
