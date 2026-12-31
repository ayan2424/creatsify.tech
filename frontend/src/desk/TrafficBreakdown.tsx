'use client';

import { useEffect, useId, useState } from 'react';
import { ChartBar, ChartPie, CircleGauge, Donut, Download, Table2 } from 'lucide-react';
import { ChartSwitcher, type ChartOption } from './ChartSwitcher';
import { Empty, Modal } from './Controls';
import { useDesk } from './client';

const dimensions = {
  services: 'First service selected',
  countries: 'Countries',
  cities: 'Cities',
  landing: 'Landing pages',
  exit: 'Exit pages',
  depth: 'Pages per session',
  browsers: 'Browsers',
  systems: 'Operating systems',
  returning: 'Repeat visits (estimate)',
  campaigns: 'Campaigns',
  channels: 'UTM sources',
  medium: 'UTM media',
};
type Dimension = keyof typeof dimensions;
type BreakdownMode = 'Bars' | 'Donut' | 'Pie' | 'Radial' | 'Table';
type Row = { label: string; sessions: number; inquiries: number };
export type Groups = Record<Dimension, Row[]>;
const palette = ['#4286ee', '#10ad90', '#9359e6', '#ec8550', '#e0538e', '#8395ae'];
const percent = (part: number, total: number) => (total ? ((100 * part) / total).toFixed(1) + '%' : '—');
const views: readonly ChartOption<BreakdownMode>[] = [
  { value: 'Bars', label: 'Show bar breakdown', short: 'Bars', icon: ChartBar },
  { value: 'Donut', label: 'Show donut breakdown', short: 'Donut', icon: Donut },
  { value: 'Pie', label: 'Show pie breakdown', short: 'Pie', icon: ChartPie },
  { value: 'Radial', label: 'Show radial breakdown', short: 'Radial', icon: CircleGauge },
  { value: 'Table', label: 'Show breakdown table', short: 'Table', icon: Table2 },
];
const validModes = new Set<string>(views.map((v) => v.value));

export function TrafficBreakdown({ groups, query }: { groups: Groups; query: string }) {
  const { can, user } = useDesk();
  const storageKey = 'desk-breakdown-' + user.id;
  const panelId = useId();
  const [dimension, change] = useState<Dimension>('services');
  const [mode, display] = useState<BreakdownMode>('Bars');
  const [ready, setReady] = useState(false);
  const [full, expand] = useState(false);
  useEffect(() => {
    try {
      const saved = localStorage.getItem(storageKey);
      if (saved && validModes.has(saved)) display(saved as BreakdownMode);
    } catch {}
    setReady(true);
  }, [storageKey]);
  useEffect(() => {
    if (!ready) return;
    try {
      localStorage.setItem(storageKey, mode);
    } catch {}
  }, [ready, storageKey, mode]);
  const rows = groups[dimension];
  const total = rows.reduce((n, row) => n + Number(row.sessions), 0);
  const circular = mode === 'Donut' || mode === 'Pie';
  const slices =
    rows.length <= 6
      ? rows
      : [
          ...rows.slice(0, 5),
          rows.slice(5).reduce(
            (sum, r) => ({
              label: 'Other groups',
              sessions: sum.sessions + Number(r.sessions),
              inquiries: sum.inquiries + Number(r.inquiries),
            }),
            { label: 'Other groups', sessions: 0, inquiries: 0 },
          ),
        ];
  let end = 0;
  const fill = slices
    .map((row, i) => {
      const start = end;
      end += (100 * row.sessions) / total;
      return palette[i] + ' ' + start + '% ' + end + '%';
    })
    .join(',');
  const content = (
    <div className="stack">
      <div className="row spread">
        <select
          aria-label="Group sessions by"
          className="field"
          value={dimension}
          onChange={(e) => change(e.target.value as Dimension)}
        >
          {Object.entries(dimensions).map(([id, label]) => (
            <option key={id} value={id}>
              {label}
            </option>
          ))}
        </select>
        <ChartSwitcher
          label="Breakdown chart options"
          controlsId={panelId}
          options={views}
          value={mode}
          onChange={display}
          onExpand={!full ? () => expand(true) : undefined}
          expandLabel="Expand breakdown"
        />
      </div>
      <div id={panelId}>
      {!total ? (
        <Empty>No matching sessions.</Empty>
      ) : mode === 'Table' ? (
        <div className="trend-table" role="region" aria-label="Session breakdown" tabIndex={0}>
          <table>
            <thead>
              <tr>
                <th>Group</th>
                <th>Sessions</th>
                <th>Inquiries</th>
                <th>Rate</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r) => (
                <tr key={r.label}>
                  <td>{r.label}</td>
                  <td>{r.sessions}</td>
                  <td>{r.inquiries}</td>
                  <td>{percent(r.inquiries, r.sessions)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : (
        <div className={circular ? 'distribution' : ''}>
          {circular && (
            <div
              aria-hidden="true"
              className="report-disc"
              style={{ background: 'conic-gradient(' + fill + ')' }}
            >
              {mode === 'Donut' && <b>{total.toLocaleString()}</b>}
            </div>
          )}
          <div className="stack group-list">
            {(circular ? slices : rows).map((r, i) => (
              <div key={r.label} className="group-row">
                <div className="row">
                  {circular && <i aria-hidden="true" style={{ background: palette[i] }} />}
                  {mode === 'Radial' && (
                    <svg aria-hidden="true" viewBox="0 0 40 40" width="42">
                      <circle cx="20" cy="20" r="16" stroke="var(--line)" strokeWidth="4" fill="none" />
                      <circle
                        cx="20"
                        cy="20"
                        r="16"
                        pathLength="100"
                        stroke="var(--accent)"
                        strokeWidth="4"
                        fill="none"
                        transform="rotate(-90 20 20)"
                        strokeDasharray={(100 * r.sessions) / total + ' 100'}
                      />
                    </svg>
                  )}
                  <b>{r.label}</b>
                </div>
                <div>
                  <b>
                    {r.sessions} · {percent(r.sessions, total)}
                  </b>
                  <small>
                    {r.inquiries} {Number(r.inquiries) === 1 ? 'inquiry' : 'inquiries'} ·{' '}
                    {percent(r.inquiries, r.sessions)} conversion
                  </small>
                </div>
                {mode === 'Bars' && <progress value={r.sessions} max={total} aria-label={r.label} />}
              </div>
            ))}
          </div>
        </div>
      )}
      </div>
      <div className="row spread">
        <small>
          {total.toLocaleString()} {total === 1 ? 'session' : 'sessions'} · Conversion counts sessions with an
          accepted inquiry.
        </small>
        {can('analytics.export') && (
          <a className="btn" href={'/api/v1/admin/traffic?' + query + '&format=csv&dimension=' + dimension}>
            <Download size={15} /> Export groups
          </a>
        )}
      </div>
    </div>
  );
  return (
    <section className="panel stack">
      <h2>Session breakdown</h2>
      {full ? (
        <Modal wide title="Session breakdown" close={() => expand(false)}>
          {content}
        </Modal>
      ) : (
        content
      )}
    </section>
  );
}
