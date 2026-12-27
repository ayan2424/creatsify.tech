'use client';

import { usePathname } from 'next/navigation';
import { useLayoutEffect, useRef } from 'react';

// Route changes, including browser history, never block navigation or trap focus.
export function PageMotion() {
  const path = usePathname();
  const previous = useRef(path);
  const sweep = useRef<HTMLDivElement>(null);
  useLayoutEffect(() => {
    if (previous.current === path) return;
    previous.current = path;
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const transition = sweep.current?.animate([
      { transform:'translateY(-100%)', opacity:0 },
      { transform:'translateY(-28%)', opacity:.8, offset:.36 },
      { transform:'translateY(100%)', opacity:0 }
    ], {duration:560, easing:'cubic-bezier(.23,.68,.25,1)'});
    const content = document.querySelector('main')?.animate([
      { opacity:.24, translate:'0 14px' }, { opacity:1, translate:'0 0' }
    ], {duration:440, easing:'cubic-bezier(.18,.78,.24,1)'});
    return () => { transition?.cancel(); content?.cancel(); };
  }, [path]);
  return <div ref={sweep} className="route-sweep" aria-hidden="true" />;
}
