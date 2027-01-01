import { useEffect, useRef, useState } from 'react';
import { AppWindow, Boxes, CodeXml, Layers, LayoutGrid, Megaphone, PenTool, Search, Smartphone, type LucideIcon } from 'lucide-react';

const symbols: Record<string, LucideIcon> = {
  all: LayoutGrid, 'web-dev': AppWindow, 'mobile-app': Smartphone, 'saas-crm': Layers,
  'software-eng': CodeXml, 'seo-geo': Search, 'digital-marketing': Megaphone, 'ui-ux-branding': PenTool,
};

export const twoDigits = (value: number) => String(value).padStart(2, '0');

type RailProps = {
  kind: 'Category' | 'Project';
  items: [string, string][];
  active: string;
  choose: (index: number) => void;
};

export function WorkRail({ kind, items, active, choose }: RailProps) {
  const rail = useRef<HTMLDivElement>(null);
  const [hint, setHint] = useState('');
  const categories = kind === 'Category';
  useEffect(() => {
    const list = rail.current;
    const item = list?.querySelector<HTMLButtonElement>('[aria-pressed=true]');
    if (!list || !item || list.scrollHeight <= list.clientHeight) return;
    list.scrollTop = item.offsetTop - (list.clientHeight - item.offsetHeight) / 2;
  }, [active]);
  return (
    <div className="work-rail" data-kind={kind} onPointerLeave={() => setHint('')} onBlur={() => setHint('')}>
      {hint && <span className="rail-hint" aria-hidden>{hint}</span>}
      <div ref={rail} role="group" aria-label={categories ? 'Choose a service' : 'Choose a project'}
        onKeyDown={event => {
          const i = items.findIndex(([id]) => id === active);
          if (event.key === 'Escape') setHint('');
          const target = { ArrowUp: i - 1, ArrowDown: i + 1, Home: 0, End: items.length - 1 }[event.key];
          if (target === undefined) return;
          event.preventDefault();
          const next = Math.min(items.length - 1, Math.max(0, target));
          rail.current?.querySelectorAll('button')[next]?.focus({ preventScroll: true });
          choose(next);
        }}>
        {items.map(([key, label], index) => {
          const Icon = Object.hasOwn(symbols, key) ? symbols[key] : Boxes;
          return <button key={key} type="button" aria-label={kind + ' · ' + label}
            onPointerEnter={e => { if (e.pointerType === 'mouse') setHint(label); }}
            onFocus={e => { if (e.currentTarget.matches(':focus-visible')) setHint(label); }}
            aria-pressed={key === active} onClick={() => choose(index)}>
            {categories ? <Icon size={18} aria-hidden /> : twoDigits(index + 1)}
          </button>;
        })}
      </div>
    </div>
  );
}
