import { useEffect, useRef, useState } from 'react';

// Native scrolling drives the pinned stage. No wheel or touch interception.
export function useWorkReel(count: number, category: string) {
  const section = useRef<HTMLElement>(null);
  const stage = useRef<HTMLDivElement>(null);
  const [index, setIndex] = useState(0);

  function select(next: number) {
    const container = section.current;
    const viewport = stage.current;
    if (!container || !viewport) return;
    setIndex(next);
    const travel = container.offsetHeight - viewport.offsetHeight;
    if (travel <= 0) return;
    const start = container.getBoundingClientRect().top + window.scrollY;
    window.scrollTo({ top: start + travel * next / Math.max(1, count - 1), behavior: 'instant' });
  }

  useEffect(() => {
    const container = section.current!;
    const viewport = stage.current!;
    if (count < 2) {
      setIndex(0);
      return;
    }
    let frame = 0;
    function sync() {
      frame = 0;
      const travel = container.offsetHeight - viewport.offsetHeight;
      if (travel <= 0) return;
      const progress = Math.min(1, Math.max(0, -container.getBoundingClientRect().top / travel));
      setIndex(Math.round(progress * (count - 1)));
    }
    const queue = () => { if (!frame) frame = requestAnimationFrame(sync); };
    const size = new ResizeObserver(queue);
    size.observe(container);
    size.observe(viewport);
    const visibility = new IntersectionObserver(([entry]) => {
      if (entry.isIntersecting) window.addEventListener('scroll', queue, { passive: true });
      else window.removeEventListener('scroll', queue);
      queue();
    });
    visibility.observe(container);
    sync();
    return () => {
      visibility.disconnect();
      size.disconnect();
      cancelAnimationFrame(frame);
      window.removeEventListener('scroll', queue);
    };
  }, [count, category]);

  return { section, stage, index: Math.min(index, Math.max(0, count - 1)), select };
}
