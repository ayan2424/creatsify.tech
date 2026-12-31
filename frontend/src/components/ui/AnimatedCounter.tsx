'use client';

import React, { useEffect, useRef, useState } from 'react';
interface AnimatedCounterProps {
  value: number;
  decimals?: number;
  prefix?: string;
  suffix?: string;
  mode?: 'scroll' | 'reactive';
  duration?: number;
  formatLocale?: boolean;
  className?: string;
}

export function AnimatedCounter({
  value,
  decimals = 0,
  prefix = '',
  suffix = '',
  mode = 'scroll',
  duration = 1.1,
  formatLocale = false,
  className = '',
}: AnimatedCounterProps) {
  const spanRef = useRef<HTMLSpanElement>(null);
  const proxyRef = useRef({ n: mode === 'reactive' ? value : 0 });
  const [display, setDisplay] = useState<string>(() => {
    const formatted = formatLocale
      ? value.toLocaleString(undefined, {
          minimumFractionDigits: decimals,
          maximumFractionDigits: decimals,
        })
      : value.toFixed(decimals);
    return `${prefix}${formatted}${suffix}`;
  });

  const formatNum = (n: number) => {
    const rounded = decimals > 0 ? Number(n.toFixed(decimals)) : Math.round(n);
    const body = formatLocale
      ? rounded.toLocaleString(undefined, {
          minimumFractionDigits: decimals,
          maximumFractionDigits: decimals,
        })
      : rounded.toFixed(decimals);
    return `${prefix}${body}${suffix}`;
  };

  useEffect(() => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced) {
      proxyRef.current.n = value;
      setDisplay(formatNum(value));
      return;
    }

    const start = mode === 'reactive' ? proxyRef.current.n : 0;
    if (start === value) { setDisplay(formatNum(value)); return; }
    let frame = 0;
    const play = () => {
      const begin = performance.now();
      const step = (now: number) => {
        const t = Math.min(1, Math.max(0, now - begin) / (mode === 'reactive' ? 420 : Math.max(1, duration * 1000)));
        proxyRef.current.n = value + (start - value) * (1 - t) ** 4;
        setDisplay(formatNum(proxyRef.current.n));
        if (t < 1) frame = requestAnimationFrame(step);
      };
      frame = requestAnimationFrame(step);
    };
    const observer = new IntersectionObserver(([entry]) => {
      if (entry.isIntersecting) { observer.disconnect(); play(); }
    });
    if (mode === 'scroll' && spanRef.current) observer.observe(spanRef.current);
    else play();
    return () => { observer.disconnect(); cancelAnimationFrame(frame); };
  }, [value, decimals, prefix, suffix, mode, duration, formatLocale]);

  return (
    <span><span className="sr-only">{formatNum(value)}</span><span aria-hidden="true" ref={spanRef} className={`tabular-nums ${className}`}>
      {display}
    </span></span>
  );
}
