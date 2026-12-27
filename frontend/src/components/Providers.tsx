'use client';

import React, { createContext, useContext, useEffect, useState, useCallback } from 'react';
import { usePathname } from 'next/navigation';
import { MotionConfig } from 'motion/react';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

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

  // Use native touch scrolling and keep the desktop wheel smoother out of mobile JS.
  useEffect(() => {
    const desktop = matchMedia('(pointer: fine) and (hover: hover) and (prefers-reduced-motion: no-preference)');
    let version = 0;
    let dispose: (() => void) | undefined;
    const sync = async () => {
      const current = ++version;
      dispose?.();
      dispose = undefined;
      if (!desktop.matches) return;
      const { default: Lenis } = await import('lenis');
      if (current !== version) return;
      const lenis = new Lenis({
        duration: 0.92,
        easing: t => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        smoothWheel: true,
        allowNestedScroll: true,
      });
      lenis.on('scroll', ScrollTrigger.update);
      const tick = (time: number) => lenis.raf(time * 1000);
      gsap.ticker.add(tick);
      dispose = () => {
        gsap.ticker.remove(tick);
        lenis.destroy();
      };
    };
    sync();
    desktop.addEventListener('change', sync);
    return () => {
      ++version;
      desktop.removeEventListener('change', sync);
      dispose?.();
    };
  }, []);

  // Scroll to top cleanly on route change & fire live analytics hit to PHP backend
  useEffect(() => {
    if (!pathname) return;
    fetch('/api/v1/analytics/hit', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({
        path: pathname,
        referrer: typeof document !== 'undefined' ? document.referrer : '',
      }),
      keepalive: true,
    }).catch(() => {});
  }, [pathname]);

  return (
    <ThemeContext.Provider value={{ theme, toggleTheme, setTheme }}>
      <MotionConfig reducedMotion="user">{children}</MotionConfig>
    </ThemeContext.Provider>
  );
}
