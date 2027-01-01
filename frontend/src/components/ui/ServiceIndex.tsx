'use client';

import { useEffect, useState } from 'react';
import { ArrowDownRight } from 'lucide-react';

interface Entry { slug: string; title: string }

export function ServiceIndex({ entries }: { entries: Entry[] }) {
  const [current, select] = useState(entries[0]?.slug);
  useEffect(() => {
    const cards = entries.map(item => document.getElementById(item.slug));
    let frame = 0;
    const update = () => {
      frame = 0;
      let active = entries[0]?.slug;
      for (const card of cards) {
        if (card && card.getBoundingClientRect().top <= innerHeight * .42) active = card.id;
      }
      select(active);
    };
    const queue = () => { if (!frame) frame = requestAnimationFrame(update); };
    const desktop = matchMedia('(min-width: 960px) and (min-height: 630px)');
    const observe = () => {
      if (desktop.matches) {
        window.addEventListener('scroll', queue, { passive: true });
        queue();
      } else window.removeEventListener('scroll', queue);
    };
    observe();
    desktop.addEventListener('change', observe);
    return () => {
      cancelAnimationFrame(frame);
      desktop.removeEventListener('change', observe);
      window.removeEventListener('scroll', queue);
    };
  }, [entries]);

  return (
    <nav className="service-index-nav" aria-label="Jump to a service">
      {entries.map(({ slug, title }, i) => (
        <a href={'#' + slug} key={slug} aria-current={current === slug ? 'location' : undefined}
          onClick={() => select(slug)}>
          <span>{String(i + 1).padStart(2, '0')}</span>{title}<ArrowDownRight size={17} aria-hidden />
        </a>
      ))}
    </nav>
  );
}
