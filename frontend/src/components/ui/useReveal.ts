import { useEffect, type RefObject } from 'react';

// Leave server content visible. Animate each item once, as it enters the viewport.
export function useReveal(ref: RefObject<HTMLElement | null>, selector?: string,
  x = 0, y = 24, duration = .6, stagger = .08, delay = 0) {
  useEffect(() => {
    const root = ref.current;
    if (!root || !root.animate || !window.IntersectionObserver) return;
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    if (motion.matches) return;
    const playing = new Set<Animation>();
    const observer = new IntersectionObserver(entries => {
      let order = 0;
      for (const { target, isIntersecting } of entries) {
        if (!isIntersecting) continue;
        observer.unobserve(target);
        if (target.contains(document.activeElement)) continue;
        const a = target.animate([
          { transform: `translate(${x}px,${y}px)`, opacity: .6 },
          { transform: 'none', opacity: 1 }
        ], { duration: duration * 1000, delay: 1000 * (delay + Math.min(order++, 4) * stagger),
          easing: 'cubic-bezier(.16,1,.3,1)', fill: 'backwards' });
        playing.add(a);
        a.onfinish = () => playing.delete(a);
      }
    });
    (selector ? root.querySelectorAll(selector) : [root]).forEach(node => observer.observe(node));
    const cancel = () => { observer.disconnect(); playing.forEach(a => a.cancel()); playing.clear(); };
    motion.addEventListener('change', cancel);
    return () => { motion.removeEventListener('change', cancel); cancel(); };
  }, [ref, selector, x, y, duration, stagger, delay]);
}
