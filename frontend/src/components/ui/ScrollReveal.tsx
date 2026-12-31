'use client';

import React, { useRef } from 'react';
import { useReveal } from '@/components/ui/useReveal';


interface ScrollRevealProps {
  children: React.ReactNode;
  className?: string;
  y?: number;
  x?: number;
  delay?: number;
  duration?: number;
  staggerSelector?: string;
  stagger?: number;
}

export function ScrollReveal({
  children,
  className = '',
  y = 24,
  x = 0,
  delay = 0,
  duration = 0.65,
  staggerSelector,
  stagger = 0.08,
}: ScrollRevealProps) {
  const containerRef = useRef<HTMLDivElement>(null);

  useReveal(containerRef, staggerSelector, x, y, duration, stagger, delay);

  return (
    <div ref={containerRef} className={className}>
      {children}
    </div>
  );
}
