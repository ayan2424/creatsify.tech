'use client';

import { useEffect, useState, type KeyboardEvent } from 'react';
import {
  createLucideIcon,
  ChartArea,
  ChartBar,
  ChartColumn,
  ChartLine,
  ChartPie,
  ChartScatter,
  CircleGauge,
  Donut,
  Table2,
  Pentagon,
} from 'lucide-react';
import { useDesk } from './client';
import { ChartSwitcher } from './ChartSwitcher';
import styles from './ChartControls.module.css';

const Step = createLucideIcon('Step', [['path', { d: 'M3 19h6v-7h6V5h6', key: 'step' }]]);

const icons = {
  area: ChartArea,
  bars: ChartColumn,
  line: ChartLine,
  step: Step,
  dots: ChartScatter,
  horizontal: ChartBar,
  pie: ChartPie,
  donut: Donut,
  radial: CircleGauge,
  radar: Pentagon,
  table: Table2,
};
export type ChartMode = keyof typeof icons;
const names: Record<ChartMode, string> = {
  area: 'Area',
  bars: 'Columns',
  line: 'Line',
  step: 'Step',
  dots: 'Dots',
  horizontal: 'Horizontal bars',
  pie: 'Pie',
  donut: 'Donut',
  radial: 'Radial bars',
  radar: 'Radar',
  table: 'Data table',
};
export const trendViews = ['area', 'bars', 'line', 'step', 'dots', 'horizontal', 'pie', 'table'] as const;
export const groupViews = ['horizontal', 'bars', 'dots', 'donut', 'pie', 'radial', 'radar', 'table'] as const;
export const comparisonViews = ['horizontal', 'bars', 'dots', 'radial', 'table'] as const;
export const miniViews = ['line', 'bars', 'step', 'dots'] as const;

export function useChartView(id: string, choices: readonly ChartMode[], initial = choices[0]) {
  const { user } = useDesk();
  const key = 'desk-chart-' + user.id + '-' + id;
  const [mode, set] = useState<ChartMode>(initial);
  useEffect(() => {
    try {
      const legacy =
        id === 'sessions' ? localStorage.getItem('desk-breakdown-' + user.id)?.toLowerCase() : null;
      const saved = (localStorage.getItem(key) ?? (legacy === 'bars' ? 'horizontal' : legacy)) as ChartMode;
      set(choices.includes(saved) ? saved : initial);
    } catch {
      set(initial);
    }
  }, [key, choices, initial, id, user.id]);
  function change(next: ChartMode) {
    set(next);
    try {
      localStorage.setItem(key, next);
    } catch {}
  }
  return [mode, change] as const;
}

function navigate(event: KeyboardEvent<HTMLDivElement>) {
  const buttons = Array.from(
    event.currentTarget.querySelectorAll<HTMLButtonElement>('button:not(:disabled)'),
  );
  const count = buttons.length;
  const i = buttons.indexOf(event.target as HTMLButtonElement);
  if (i < 0) return;
  const next = { ArrowLeft: (i + count - 1) % count, ArrowRight: (i + 1) % count, Home: 0, End: count - 1 }[
    event.key
  ];
  if (next === undefined) return;
  event.preventDefault();
  buttons[next].focus();
  buttons[next].click();
}

export function ChartSwitch({
  label,
  mode,
  choices,
  onChange,
  onExpand,
  controlsId,
}: {
  label: string;
  mode: ChartMode;
  choices: readonly ChartMode[];
  onChange: (mode: ChartMode) => void;
  onExpand?: () => void;
  controlsId?: string;
}) {
  return (
    <ChartSwitcher
      label={label + ' options'}
      groupLabel={label + ' views'}
      controlsId={controlsId}
      value={mode}
      onChange={onChange}
      options={choices.map((value) => ({
        value,
        short: names[value],
        icon: icons[value],
        label: value === 'table' ? 'Show data table' : 'Show ' + names[value].toLowerCase() + ' chart',
      }))}
      onExpand={onExpand}
      expandLabel={label === 'Traffic' ? 'Expand chart' : 'Expand breakdown'}
    />
  );
}

export function Choices<T extends string>({
  label,
  options,
  value,
  onChange,
  tabs = false,
}: {
  label: string;
  options: Record<T, string>;
  value: T;
  onChange: (value: T) => void;
  tabs?: boolean;
}) {
  return (
    <div role="group" aria-label={label} className={tabs ? styles.tabs : styles.choices} onKeyDown={navigate}>
      {(Object.keys(options) as T[]).map((key) => (
        <button
          key={key}
          type="button"
          aria-pressed={key === value}
          tabIndex={key === value ? 0 : -1}
          onClick={() => onChange(key)}
        >
          {options[key]}
        </button>
      ))}
    </div>
  );
}

export function ChoiceField({
  label,
  name,
  options,
  initial,
}: {
  label: string;
  name: string;
  options: Record<string, string>;
  initial: string;
}) {
  return (
    <fieldset className={styles.field}>
      <legend>{label}</legend>
      <div className={styles.choices}>
        {Object.entries(options).map(([value, text]) => (
          <label key={value}>
            <input type="radio" name={name} value={value} defaultChecked={initial === value} />
            <span>{text}</span>
          </label>
        ))}
      </div>
    </fieldset>
  );
}
