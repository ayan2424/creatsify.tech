'use client';

import { useState } from 'react';
import { Download } from 'lucide-react';
import { ChartSwitch, groupViews, useChartView } from './ChartControls';
import { Distribution, availableViews } from './Distribution';
import { Modal } from './Controls';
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
type Row = { label: string; sessions: number; inquiries: number };
export type Groups = Record<Dimension, Row[]>;
export function TrafficBreakdown({ groups, query }: { groups: Groups; query: string }) {
  const { can } = useDesk();
  const [dimension, change] = useState<Dimension>('services');
  const [selected, display] = useChartView('sessions', groupViews);
  const [full, expand] = useState(false);
  const rows = groups[dimension];
  const visible = availableViews(rows.length, groupViews);
  const mode = visible.includes(selected) ? selected : 'horizontal';
  const total = rows.reduce((n, row) => n + Number(row.sessions), 0);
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
        <ChartSwitch
          label="Breakdown"
          choices={visible}
          mode={mode}
          onChange={display}
          onExpand={full ? undefined : () => expand(true)}
        />
      </div>
      <Distribution
        rows={rows.map((r) => ({
          label: r.label,
          value: Number(r.sessions),
          inquiries: Number(r.inquiries),
        }))}
        label="Session breakdown"
        mode={mode}
      />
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
