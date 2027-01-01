'use client';

import { useEffect, useId, useRef } from 'react';
import { Maximize2, type LucideIcon } from 'lucide-react';

export type ChartOption<T extends string = string> = {
  value: T;
  label: string;
  short: string;
  icon: LucideIcon;
};

type Props<T extends string> = {
  label: string;
  groupLabel?: string;
  controlsId?: string;
  options: readonly ChartOption<T>[];
  value: T;
  onChange: (value: T) => void;
  onExpand?: () => void;
  expandLabel?: string;
};

export function ChartSwitcher<T extends string>({
  label,
  groupLabel = 'Chart style',
  controlsId,
  options,
  value,
  onChange,
  onExpand,
  expandLabel = 'Expand chart',
}: Props<T>) {
  const barRef = useRef<HTMLDivElement>(null);
  const tipPrefix = useId();

  // Roving tabindex & arrow-key navigation fallback only where native focusgroup is unsupported.
  useEffect(() => {
    const bar = barRef.current;
    if (!bar || 'focusGroup' in HTMLElement.prototype) return;

    const getItems = () => Array.from(bar.querySelectorAll<HTMLButtonElement>('button'));
    const syncInitial = () => {
      const items = getItems();
      const current = items.findIndex((b) => b.getAttribute('aria-pressed') === 'true');
      const activeIdx = current >= 0 ? current : 0;
      items.forEach((b, i) => {
        b.tabIndex = i === activeIdx ? 0 : -1;
      });
    };
    syncInitial();

    const onFocusIn = (event: FocusEvent) => {
      const target = event.target;
      const items = getItems();
      if (!(target instanceof HTMLButtonElement) || !items.includes(target)) return;
      items.forEach((b) => {
        b.tabIndex = b === target ? 0 : -1;
      });
    };

    const onKeyDown = (event: KeyboardEvent) => {
      const items = getItems();
      const target = event.target;
      if (!(target instanceof HTMLButtonElement)) return;
      const index = items.indexOf(target);
      if (index < 0) return;

      const rtl = getComputedStyle(bar).direction === 'rtl';
      let next = -1;
      if (event.key === 'ArrowRight') next = (index + (rtl ? -1 : 1) + items.length) % items.length;
      else if (event.key === 'ArrowLeft') next = (index + (rtl ? 1 : -1) + items.length) % items.length;
      else if (event.key === 'Home') next = 0;
      else if (event.key === 'End') next = items.length - 1;
      else return;

      event.preventDefault();
      items.forEach((b, i) => {
        b.tabIndex = i === next ? 0 : -1;
      });
      items[next].focus();
    };

    bar.addEventListener('focusin', onFocusIn);
    bar.addEventListener('keydown', onKeyDown);
    return () => {
      bar.removeEventListener('focusin', onFocusIn);
      bar.removeEventListener('keydown', onKeyDown);
    };
  }, [options.length, Boolean(onExpand)]);

  // Upgrade native title tooltips to popover="hint" interest invokers only when both APIs are supported.
  useEffect(() => {
    const bar = barRef.current;
    if (
      !bar ||
      !('interestForElement' in HTMLButtonElement.prototype) ||
      !CSS.supports('position-area', 'block-end')
    ) {
      return;
    }

    const upgraded: { button: HTMLButtonElement; tip: HTMLDivElement; title: string }[] = [];
    bar.querySelectorAll<HTMLButtonElement>('button[title]').forEach((button, index) => {
      const title = button.getAttribute('title');
      if (!title) return;
      const tip = document.createElement('div');
      tip.id = `${tipPrefix}-tip-${index}`;
      tip.className = 'chart-tip';
      tip.setAttribute('popover', 'hint');
      tip.textContent = title;
      button.setAttribute('interestfor', tip.id);
      button.removeAttribute('title');
      document.body.append(tip);
      upgraded.push({ button, tip, title });
    });

    return () => {
      for (const { button, tip, title } of upgraded) {
        button.removeAttribute('interestfor');
        button.setAttribute('title', title);
        tip.remove();
      }
    };
  }, [tipPrefix, options.length, Boolean(onExpand)]);

  return (
    <div
      ref={barRef}
      className="chart-switcher"
      role="toolbar"
      aria-label={label}
      aria-controls={controlsId}
      {...({ focusgroup: 'toolbar wrap' } as Record<string, string>)}
    >
      <div className="chart-switcher-group" role="group" aria-label={groupLabel}>
        {options.map(({ value: key, label: ariaLabel, short, icon: Icon }) => (
          <button
            key={key}
            type="button"
            className="chart-switcher-btn"
            data-view={key}
            aria-label={ariaLabel}
            aria-pressed={value === key}
            title={short}
            onClick={() => onChange(key)}
          >
            <Icon aria-hidden="true" />
          </button>
        ))}
      </div>
      {onExpand && (
        <>
          <span className="chart-switcher-sep" role="separator" aria-orientation="vertical" />
          <button
            type="button"
            className="chart-switcher-btn"
            aria-label={expandLabel}
            title="Expand"
            onClick={onExpand}
          >
            <Maximize2 aria-hidden="true" />
          </button>
        </>
      )}
    </div>
  );
}
