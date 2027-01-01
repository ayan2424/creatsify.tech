'use client';

import { ChartSwitch, comparisonViews, groupViews, useChartView, type ChartMode } from './ChartControls';
import { Empty } from './Controls';
import css from './ChartControls.module.css';

export type Category = { label: string; value: number; inquiries?: number };
const colors = ['#4789ef', '#0dae90', '#9862ea', '#e99642', '#de588d', '#7b8da6', '#24adce'];
const percent = (v: number, total: number) => (total ? ((100 * v) / total).toFixed(1) + '%' : '—');

function Radar({ rows, max }: { rows: Category[]; max: number }) {
  function point(i: number, fraction: number) {
    const angle = (i * Math.PI * 2) / rows.length;
    return [110 + Math.sin(angle) * fraction * 82, 110 - Math.cos(angle) * fraction * 82];
  }
  const polygon = (fraction?: number) =>
    rows.map((r, i) => point(i, fraction ?? r.value / max).join(',')).join(' ');
  return (
    <svg className={css.radar} aria-hidden="true" viewBox="0 0 220 220">
      {[0.25, 0.5, 0.75, 1].map((size) => (
        <polygon key={size} points={polygon(size)} fill="none" stroke="var(--line)" />
      ))}
      <polygon
        points={polygon()}
        fill="var(--accent)"
        fillOpacity=".19"
        stroke="var(--accent)"
        strokeWidth="2"
      />
      {rows.map((r, i) => {
        const [x, y] = point(i, r.value / max);
        const [tx, ty] = point(i, 1.2);
        return (
          <g key={i}>
            <circle cx={x} cy={y} r="4" fill={colors[i]} stroke="var(--surface)" />
            <text x={tx} y={ty + 4} fontSize="12" textAnchor="middle" fill="var(--text)">
              {i + 1}
            </text>
          </g>
        );
      })}
    </svg>
  );
}

export function Distribution({
  rows,
  mode,
  label,
  share = true,
}: {
  rows: Category[];
  mode: ChartMode;
  label: string;
  share?: boolean;
}) {
  const total = rows.reduce((n, r) => n + r.value, 0);
  const showInquiries = rows.some((r) => r.inquiries !== undefined);
  if (!rows.length) return <Empty>No records in this period.</Empty>;
  if (mode === 'table')
    return (
      <div className="trend-table" role="region" aria-label={label} tabIndex={0}>
        <table aria-label={label}>
          <thead>
            <tr>
              <th scope="col">Group</th>
              <th scope="col">{showInquiries ? 'Sessions' : 'Count'}</th>
              {showInquiries && (
                <>
                  <th scope="col">Inquiries</th>
                  <th scope="col">Rate</th>
                </>
              )}
            </tr>
          </thead>
          <tbody>
            {rows.map((r, i) => (
              <tr key={i}>
                <th scope="row">{r.label}</th>
                <td>{r.value.toLocaleString()}</td>
                {showInquiries && (
                  <>
                    <td>{r.inquiries}</td>
                    <td>{percent(r.inquiries ?? 0, r.value)}</td>
                  </>
                )}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    );
  const circular = mode === 'donut' || mode === 'pie' || mode === 'radar';
  if (circular && !total) return <Empty>No non-zero values in this period.</Empty>;
  const series =
    circular && rows.length > 7
      ? [
          ...rows.slice(0, 6),
          rows.slice(6).reduce<Category>(
            (rest, r) => ({
              label: 'Other groups',
              value: rest.value + r.value,
              inquiries: (rest.inquiries ?? 0) + (r.inquiries ?? 0),
            }),
            { label: 'Other groups', value: 0 },
          ),
        ]
      : rows;
  const max = Math.max(1, ...series.map((r) => r.value));
  let end = 0;
  const fill = circular
    ? series
        .map((r, i) => {
          const start = end;
          end += (100 * r.value) / total;
          return colors[i] + ' ' + start + '% ' + end + '%';
        })
        .join(',')
    : '';
  const radar = mode === 'radar' && series.length >= 3;
  return (
    <div key={mode} className={css.transition}>
      {mode === 'bars' && (
        <div className={css.columns} aria-hidden="true">
          {series.map((r, i) => (
            <div key={i}>
              <b>{r.value.toLocaleString()}</b>
              <i style={{ height: (70 * r.value) / max + '%' }} />
              <span>{i + 1}</span>
            </div>
          ))}
        </div>
      )}
      {mode === 'radar' && !radar && <small>Radar needs three groups. Showing the available values.</small>}
      <div className={circular && (mode !== 'radar' || radar) ? 'distribution' : ''}>
        {radar && <Radar rows={series} max={max} />}
        {(mode === 'pie' || mode === 'donut') && (
          <div
            className="report-disc"
            aria-hidden="true"
            style={{ background: 'conic-gradient(' + fill + ')' }}
          >
            {mode === 'donut' && <b>{total.toLocaleString()}</b>}
          </div>
        )}
        <div className={'stack group-list ' + css.legend}>
          {series.map((r, i) => (
            <div className="group-row" key={i}>
              <div className="row">
                {circular && <i aria-hidden="true" style={{ background: colors[i] }} />}
                {(mode === 'radar' || mode === 'bars') && <small>{i + 1}.</small>}
                {mode === 'radial' && (
                  <svg aria-hidden="true" viewBox="0 0 40 40" width="36">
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
                      strokeDasharray={(100 * r.value) / ((share ? total : max) || 1) + ' 100'}
                    />
                  </svg>
                )}
                <b>{r.label}</b>
              </div>
              <div>
                <b>
                  {r.value.toLocaleString()}
                  {share && total > 0 ? ' · ' + percent(r.value, total) : ''}
                </b>
                {showInquiries && (
                  <small>
                    {r.inquiries} {r.inquiries === 1 ? 'inquiry' : 'inquiries'} ·{' '}
                    {percent(r.inquiries ?? 0, r.value)} conversion
                  </small>
                )}
              </div>
              {(mode === 'horizontal' || mode === 'dots') && (
                <div className={css.track} aria-hidden="true">
                  <i style={{ width: (100 * r.value) / max + '%' }} data-dots={mode === 'dots'} />
                </div>
              )}
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}

export function availableViews(rows: number, choices: readonly ChartMode[]) {
  return rows < 3 ? choices.filter((c) => c !== 'radar') : choices;
}

export function Ranking({
  label,
  values,
  overlap = false,
}: {
  label: string;
  values: [string, number][];
  overlap?: boolean;
}) {
  const choices = overlap ? comparisonViews : groupViews;
  const [selected, setMode] = useChartView(label, choices);
  const visible = availableViews(values.length, choices);
  const mode = visible.includes(selected) ? selected : 'horizontal';
  return (
    <>
      <ChartSwitch label={label} choices={visible} mode={mode} onChange={setMode} />
      <Distribution
        rows={values.map(([name, value]) => ({ label: name.replaceAll('_', ' '), value: Number(value) }))}
        mode={mode}
        label={label}
        share={!overlap}
      />
    </>
  );
}
