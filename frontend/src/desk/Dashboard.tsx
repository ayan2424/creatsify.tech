'use client';
import { WorkspaceArt } from '@/components/ui/WorkspaceArt';
import Link from 'next/link';
import { useEffect, useId, useState } from 'react';
import {
  Activity,
  ArrowDownToLine,
  ArrowUpRight,
  SlidersHorizontal,
  CheckSquare,
  Folder,
  Inbox,
  MessagesSquare,
  Ticket,
  Users,
} from 'lucide-react';
import { ChartSwitch, Choices, miniViews, trendViews, useChartView, type ChartMode } from './ChartControls';
import { Distribution, Ranking } from './Distribution';
import css from './ChartControls.module.css';
import { ActionQueue } from './ActionQueue';
import { BusinessSummary } from './BusinessSummary';
import { TrafficBreakdown, type Groups } from './TrafficBreakdown';
import { api, useDesk } from './client';
import { Modal, Failure, Skeleton, Empty } from './Controls';

const labels = {
  sessions: 'Sessions',
  views: 'Page views',
  inquiries: 'Inquiries',
  whatsapp: 'WhatsApp clicks',
};
type Metric = keyof typeof labels;
type Point = Record<Metric, number> & { day: string; observed: number };
type OutcomeKey = 'first_staff_reply' | 'purchase_verified' | 'project_won';
const outcomeLabels: Record<OutcomeKey, string> = {
  first_staff_reply: 'First staff replies',
  purchase_verified: 'Verified purchases',
  project_won: 'Projects won',
};
type Traffic = {
  journey?: { starts: number; completions: number; inquiries: number; bookings: number };
  outcomes?: Partial<Record<OutcomeKey, number>>;
  groups?: Groups;
  intent?: Record<string, number | null>;
  daysList: Point[];
  totals: Point;
  previous: Point;
  recent: number;
  sources: { source: string; sessions: number }[];
  devices: { device: string; sessions: number }[];
};
const cards = [
  ['inbox', 'New inquiries', 'inquiries', Inbox],
  ['ticket', 'Open tickets', 'crm/tickets', Ticket],
  ['tasks', 'Open tasks', 'agency-projects', CheckSquare],
  ['clients', 'Clients', 'crm/clients', Users],
  ['project', 'Active projects', 'agency-projects', Folder],
  ['discuss', 'Waiting chats', 'chat', MessagesSquare],
] as const;
const when = (day: string) =>
  new Date(day + 'T12:00:00').toLocaleDateString('en-GB', { month: 'short', day: 'numeric' });
const num = (x: number) => Number(x).toLocaleString('en-US');
function Trend({ data, metric, mode }: { data: Point[]; metric: Metric; mode: string }) {
  const gradient = useId();
  const [at, pick] = useState<number | null>(null);
  const max = Math.max(4, ...data.map((r) => r[metric]));
  const step = Math.ceil(max / 4);
  const x = (i: number) => ((i + 0.5) * 700) / data.length;
  const y = (i: number) => 210 - (200 * data[i][metric]) / (4 * step);
  // Start a separate path after every missing day so the fill never bridges gaps.
  const segments: { start: number; end: number; path: string }[] = [];
  data.forEach((point, i) => {
    if (!point.observed) return;
    if (!data[i - 1]?.observed) {
      segments.push({ start: i, end: i, path: 'M' + x(i) + ' ' + y(i) });
      return;
    }
    const segment = segments[segments.length - 1];
    const mid = (x(i) + x(i - 1)) / 2;
    segment.path +=
      mode === 'step' ? ' H' + x(i) + ' V' + y(i) : ' C' + [mid, y(i - 1), mid, y(i), x(i), y(i)].join(' ');
    segment.end = i;
  });
  const active = at !== null && data[at] ? at : null;
  if (mode === 'horizontal' || mode === 'pie') {
    const observed = data.filter((p) => p.observed);
    if (mode === 'horizontal')
      return (
        <Distribution
          label={labels[metric]}
          rows={observed.map((p) => ({
            label: when(p.day),
            value: Number(p[metric]),
          }))}
          share={false}
          mode="horizontal"
        />
      );
    const byDay = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((label) => ({ label, value: 0 }));
    observed.forEach((p) => {
      byDay[(new Date(p.day + 'T12:00:00').getDay() + 6) % 7].value += Number(p[metric]);
    });
    return (
      <>
        <small>{labels[metric]} by weekday · recorded days only</small>
        <Distribution label={labels[metric]} rows={byDay} mode="pie" />
      </>
    );
  }
  if (mode === 'table')
    return (
      <div className="trend-table" role="region" tabIndex={0} aria-label={labels[metric] + ' by date'}>
        <table aria-label={'Daily ' + labels[metric]}>
          <thead>
            <tr>
              <th scope="col">Day</th>
              <th scope="col">{labels[metric]}</th>
            </tr>
          </thead>
          <tbody>
            {data.map((p) => (
              <tr key={p.day}>
                <th scope="row">{p.day}</th>
                <td>{p.observed ? num(p[metric]) : 'No observations'}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    );
  return (
    <div
      className="plot"
      role="group"
      tabIndex={0}
      aria-label={labels[metric] + '. Use arrow keys for daily totals.'}
      onPointerMove={(e) => {
        const r = e.currentTarget.getBoundingClientRect();
        pick(
          Math.min(data.length - 1, Math.max(0, Math.floor(((e.clientX - r.left) / r.width) * data.length))),
        );
      }}
      onPointerLeave={() => pick(null)}
      onBlur={() => pick(null)}
      onKeyDown={(e) => {
        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
          e.preventDefault();
          const forward = e.key === 'ArrowRight';
          pick(
            active === null
              ? forward
                ? 0
                : data.length - 1
              : Math.min(data.length - 1, Math.max(0, active + (forward ? 1 : -1))),
          );
        }
      }}
    >
      {[4, 3, 2, 1, 0].map((v) => (
        <span className="gridline" style={{ top: (210 - v * 50) / 2.2 + '%' }} key={v}>
          <small>{num(v * step)}</small>
        </span>
      ))}
      <svg viewBox="0 0 700 220" preserveAspectRatio="none" aria-hidden="true">
        <defs>
          <linearGradient id={gradient} x1="0" y1="0" x2="0" y2="1">
            <stop stopColor="currentColor" stopOpacity=".42" />
            <stop offset="1" stopColor="currentColor" stopOpacity="0" />
          </linearGradient>
        </defs>
        {mode === 'bars' ? (
          data.map(
            (p, i) =>
              !!p.observed && (
                <rect
                  key={p.day}
                  x={x(i) - 210 / data.length}
                  y={y(i)}
                  width={420 / data.length}
                  height={210 - y(i)}
                  rx={4}
                  fill="currentColor"
                />
              ),
          )
        ) : (
          <>
            {mode !== 'dots' &&
              segments.map(({ start, end, path }) => (
                <g key={start}>
                  {mode === 'area' && (
                    <path
                      d={path + ' L' + x(end) + ' 210 L' + x(start) + ' 210 Z'}
                      fill={'url(#' + gradient + ')'}
                    />
                  )}
                  <path
                    d={path}
                    stroke="currentColor"
                    strokeWidth="3"
                    fill="none"
                    vectorEffect="non-scaling-stroke"
                  />
                </g>
              ))}
          </>
        )}
      </svg>
      {mode !== 'bars' &&
        data.map(
          (p, i) =>
            !!p.observed &&
            (mode === 'dots' || data.length < 16 || !data[i - 1]?.observed || !data[i + 1]?.observed) && (
              <span
                aria-hidden="true"
                className={css.point}
                key={p.day}
                style={{ left: x(i) / 7 + '%', top: y(i) / 2.2 + '%' }}
              />
            ),
        )}
      {data.map(
        (p, i) =>
          i % Math.ceil(data.length / 5) === 0 && (
            <small className="x-label" key={p.day} style={{ left: x(i) / 7 + '%' }}>
              {when(p.day)}
            </small>
          ),
      )}
      <span className="sr-only" role="status" aria-atomic="true">
        {active !== null &&
          when(data[active].day) +
            ', ' +
            (data[active].observed ? num(data[active][metric]) : 'No observations')}
      </span>
      {active !== null && (
        <b
          className="plot-tip"
          aria-hidden="true"
          style={{ left: Math.max(18, Math.min(82, x(active) / 7)) + '%' }}
        >
          {when(data[active].day)} · {data[active].observed ? num(data[active][metric]) : 'No observations'}
        </b>
      )}
    </div>
  );
}

function Analytics({ detail }: { detail: boolean }) {
  const { can, user } = useDesk();
  const trendId = useId();
  const key = 'desk-traffic-' + user.id;
  const [ready, setReady] = useState(false);
  const [days, setDays] = useState('7'),
    [source, setSource] = useState(''),
    [device, setDevice] = useState('');
  const [dates, setDates] = useState({ from: '', to: '' });
  const [filters, showFilters] = useState(false);
  const [metric, setMetric] = useState<Metric>('sessions'),
    [mode, setMode] = useState<ChartMode>('area'),
    [full, expand] = useState(false);
  const [traffic, load] = useState<Traffic>(),
    [error, fail] = useState(''),
    [version, refresh] = useState(0);
  useEffect(() => {
    try {
      const saved = JSON.parse(localStorage.getItem(key) || '{}');
      if (['7', '14', '30'].includes(saved.days)) setDays(saved.days);
      if (Object.hasOwn(labels, saved.metric)) setMetric(saved.metric);
      if (trendViews.includes(saved.mode)) setMode(saved.mode);
    } catch {}
    setReady(true);
  }, [key]);
  useEffect(() => {
    if (!ready) return;
    try {
      localStorage.setItem(key, JSON.stringify({ days, metric, mode }));
    } catch {}
  }, [ready, key, days, metric, mode]);
  const incomplete = days === 'custom' && (!dates.from || !dates.to);
  const query = new URLSearchParams({
    days,
    source,
    device,
    detail: detail ? '1' : '0',
    ...(days === 'custom' ? dates : {}),
  }).toString();
  useEffect(() => {
    if (!ready) return;
    load(undefined);
    fail('');
    if (incomplete) return;
    let live = true;
    const path = '/traffic?' + query;
    api<Traffic>(path)
      .then((t) => {
        if (live) load(t);
      })
      .catch((e) => {
        if (live) fail(e.message);
      });
    const timer = setInterval(() => {
      if (!document.hidden)
        api<{ recent: number }>(path + '&pulse=1')
          .then(({ recent }) => {
            if (live) load((t) => (t ? { ...t, recent } : t));
          })
          .catch(() => {});
    }, 30000);
    return () => {
      live = false;
      clearInterval(timer);
    };
  }, [query, incomplete, ready, version]);
  const total = Number(traffic?.totals[metric]),
    prev = Number(traffic?.previous[metric]);
  const change = prev > 0 ? Math.round((100 * (total - prev)) / prev) : null;
  const chart = traffic && (
    <>
      <div className="row spread report-tools">
        <Choices label="Chart metric" options={labels} value={metric} onChange={setMetric} tabs />
        <ChartSwitch
          label="Traffic"
          controlsId={trendId}
          mode={mode}
          choices={trendViews}
          onChange={setMode}
          onExpand={full ? undefined : () => expand(true)}
        />
      </div>
      <div className="row">
        <strong className="metric-total">{num(total)}</strong>
        <small className={change !== null && change < 0 ? 'negative' : 'positive'}>
          {change !== null ? (change > 0 ? '+' : '') + change + '%' : num(prev)}
        </small>
        <small>{change === null ? 'in previous period' : 'vs previous period'}</small>
      </div>
      <div id={trendId} className={css.transition} key={metric + mode}>
        <Trend data={traffic.daysList} metric={metric} mode={mode} />
      </div>
      {traffic.daysList.some((day) => !day.observed) && (
        <small>Gaps indicate days with no recorded sessions.</small>
      )}
    </>
  );
  return (
    <>
      <div className="row spread workspace-banner report-banner">
        <WorkspaceArt />
        <div>
          <h1>{detail ? 'Visitor analytics' : 'Studio overview'}</h1>
          <p>
            {traffic
              ? when(traffic.daysList[0].day) +
                ' – ' +
                when(traffic.daysList.at(-1)!.day) +
                ' · Website activity'
              : 'Website activity'}
          </p>
        </div>
        <div className="row">
          <Choices
            label="Date range"
            value={days}
            onChange={setDays}
            options={{ '7': '7 days', '14': '14 days', '30': '30 days', custom: 'Custom' }}
          />
          <button
            type="button"
            className="btn"
            aria-expanded={filters}
            aria-controls="traffic-options"
            onClick={() => showFilters(!filters)}
          >
            <SlidersHorizontal size={16} />
            {[source, device].filter(Boolean).join(' · ') || 'Filters'}
          </button>
          {can('analytics.export') && traffic && !incomplete && (
            <a className="btn" href={'/api/v1/admin/traffic?' + query + '&format=csv'}>
              <ArrowDownToLine size={16} />
              Export CSV
            </a>
          )}
        </div>
      </div>
      <div id="traffic-options" hidden={!filters}>
        <div className={css.filterPanel}>
          <div>
            <small>Source</small>
            <Choices
              label="Source"
              value={source}
              onChange={setSource}
              tabs
              options={{
                '': 'All',
                direct: 'Direct',
                search: 'Search',
                social: 'Social',
                referral: 'Referral',
                campaign: 'Campaign',
              }}
            />
          </div>
          <div>
            <small>Device</small>
            <Choices
              label="Device"
              value={device}
              onChange={setDevice}
              tabs
              options={{ '': 'All', desktop: 'Desktop', tablet: 'Tablet', mobile: 'Mobile' }}
            />
          </div>
          {(source || device) && (
            <button
              className="btn"
              onClick={() => {
                setDevice('');
                setSource('');
              }}
            >
              Reset filters
            </button>
          )}
        </div>
      </div>
      {days === 'custom' && (
        <div className="row">
          {(['from', 'to'] as const).map((k) => (
            <label key={k}>
              {k}{' '}
              <input
                className="field"
                type="date"
                value={dates[k]}
                onChange={(e) => setDates({ ...dates, [k]: e.target.value })}
              />
            </label>
          ))}
        </div>
      )}
      {incomplete ? (
        <Empty>Select both dates to view activity.</Empty>
      ) : error ? (
        <Failure message={error} retry={() => refresh((v) => v + 1)} />
      ) : !traffic ? (
        <Skeleton />
      ) : (
        <>
          <div className="traffic-grid">
            <section className="panel stack traffic-plot">{!full && chart}</section>
            <section className="panel stack live-panel">
              <div className="row spread">
                <h2>Live traffic</h2>
                <Activity size={20} className="positive" />
              </div>
              <div className="row">
                <b className="metric-total">{traffic.recent}</b>
                <small>Active in the last 5 minutes</small>
              </div>
              <h3>Traffic sources</h3>
              <Ranking label="Traffic sources" values={traffic.sources.map((s) => [s.source, +s.sessions])} />
              {!detail && (
                <Link className="row accent" href="/admin/analytics">
                  View analytics <ArrowUpRight size={16} />
                </Link>
              )}
            </section>
          </div>
          {detail && traffic.groups && <TrafficBreakdown groups={traffic.groups} query={query} />}
          {detail && (
            <div className="dashboard-pair">
              <div className="panel stack">
                <h2>Devices</h2>
                <Ranking label="Devices" values={traffic.devices.map((d) => [d.device, +d.sessions])} />
              </div>
              <div className="panel stack">
                <h2>Ordered inquiry funnel</h2>
                <small>Only sessions completing each step in order count here.</small>
                <Ranking
                  label="Inquiry funnel"
                  overlap
                  values={['service', 'work', 'brief', 'completed'].map((s) => [
                    s,
                    +(traffic.totals as any)[s],
                  ])}
                />
              </div>
            </div>
          )}
          {detail && traffic.journey && (
            <section className="panel stack" aria-label="Conversion stages">
              <h2>Conversion stages</h2>
              <small>Each stage counts a session once. Visitors can skip steps or book in a later session.</small>
              <Ranking
                label="Conversion stages"
                overlap
                values={[
                  ['Estimates started', traffic.journey.starts],
                  ['Estimates completed', traffic.journey.completions],
                  ['Inquiries accepted', traffic.journey.inquiries],
                  ['Discovery calls booked', traffic.journey.bookings],
                ]}
              />
              <small>
                {traffic.journey.starts > 0 && (
                  <strong>{Math.round(100 * traffic.journey.completions / traffic.journey.starts)}% of starts completed. </strong>
                )}
                An estimate is complete when a PDF is generated or an estimate brief is accepted.
                Bookings count confirmed reservations, including later cancellations.
              </small>
            </section>
          )}
          {detail && (traffic.intent || (traffic.outcomes && Object.keys(traffic.outcomes).length > 0)) && (
            <div
              className={traffic.outcomes && Object.keys(traffic.outcomes).length > 0 ? 'dashboard-pair' : ''}
            >
              {traffic.intent && (
                <section className="panel stack">
                  <h2>Engaged sessions</h2>
                  <Ranking
                    label="Engaged sessions"
                    overlap
                    values={Object.entries(traffic.intent)
                      .filter(([, value]) => value !== null)
                      .map(([key, v]) => [key, Number(v)])}
                  />
                  <small>Checkout clicks show intent. Sales and project wins are verified separately.</small>
                </section>
              )}
              {traffic.outcomes && Object.keys(traffic.outcomes).length > 0 && (
                <section className="panel stack">
                  <h2>Verified outcomes</h2>
                  <Ranking
                    label="Verified outcomes"
                    overlap
                    values={(Object.keys(outcomeLabels) as OutcomeKey[])
                      .filter((key) => typeof traffic.outcomes?.[key] === 'number')
                      .map((key) => [outcomeLabels[key], Number(traffic.outcomes?.[key] ?? 0)])}
                  />
                  <small>
                    Server-confirmed records for these dates, kept separate from visitor source or device
                    attribution.
                  </small>
                </section>
              )}
            </div>
          )}
          {full && (
            <Modal title="Traffic report" wide close={() => expand(false)}>
              <div className="stack">{chart}</div>
            </Modal>
          )}
        </>
      )}
    </>
  );
}
export default function Dashboard({ detail }: { detail: boolean }) {
  const [spark, changeSpark] = useChartView('workload', miniViews);
  const [data, set] = useState<any>(),
    [error, fail] = useState(''),
    [version, retry] = useState(0),
    [due, filter] = useState('all'),
    [page, move] = useState(1);
  useEffect(() => {
    if (detail) return;
    fail('');
    let live = true;
    api('/overview?size=10&due=' + due + '&page=' + page)
      .then((d) => {
        if (live) set(d);
      })
      .catch((e) => {
        if (live) fail(e.message);
      });
    return () => {
      live = false;
    };
  }, [detail, due, page, version]);
  return (
    <div className="stack">
      <Analytics detail={detail} />
      {!detail && <ActionQueue />}
      {!detail &&
        (error ? (
          <Failure message={error} retry={() => retry(version + 1)} />
        ) : !data ? (
          <Skeleton />
        ) : (
          <>
            <div className="row spread">
              <h2>Studio workload</h2>
              <ChartSwitch label="Workload" choices={miniViews} mode={spark} onChange={changeSpark} />
            </div>
            <section className="stat-grid">
              {cards.map(([key, title, href, Icon]) => {
                const points: number[] = data.trends[key] || [];
                return (
                  <Link href={'/admin/' + href} key={key} className={'stat ' + key}>
                    <div className="row spread">
                      <Icon />
                      <ArrowUpRight size={17} />
                    </div>
                    <strong>{num(data.cards[key])}</strong>
                    <span>{title}</span>
                    {!!points.length && (
                      <small>{num(points.reduce((sum, value) => sum + Number(value), 0))} new in 7d</small>
                    )}
                    {!!points.length && (
                      <svg
                        viewBox="0 0 120 34"
                        role="img"
                        aria-label={'Daily new records: ' + points.join(', ')}
                      >
                        {points.map((v, i) => {
                          const x = 4 + (i * 112) / Math.max(points.length - 1, 1),
                            h = (27 * v) / Math.max(...points, 1);
                          if (spark === 'bars')
                            return (
                              <rect key={i} x={x - 4} y={31 - h} width={8} height={h} rx={2} fill="white" />
                            );
                          if (spark === 'dots')
                            return <circle key={i} cx={x} cy={31 - h} r={2.7} fill="white" />;
                          if (!i) return null;
                          const prev = 31 - (27 * points[i - 1]) / Math.max(...points, 1);
                          return (
                            <path
                              key={i}
                              d={
                                'M' +
                                (x - 112 / (points.length - 1)) +
                                ' ' +
                                prev +
                                (spark === 'step' ? ' H' + x + ' V' : ' L' + x + ' ') +
                                (31 - h)
                              }
                              stroke="white"
                              strokeWidth="2.5"
                              strokeLinecap="round"
                              fill="none"
                            />
                          );
                        })}
                      </svg>
                    )}
                  </Link>
                );
              })}
            </section>
            <section className="panel stack">
              <div className="row spread">
                <div>
                  <h2>Today’s priorities</h2>
                  <small className={data.priorities.overdue ? 'negative' : ''}>
                    {data.priorities.overdue} overdue
                  </small>
                  <small> · {data.priorities.todayCount} due today</small>
                </div>
                <Choices
                  label="Filter priorities"
                  options={{ all: 'All due', late: 'Overdue', today: 'Today' }}
                  value={due}
                  onChange={(next) => {
                    filter(next);
                    move(1);
                  }}
                />
              </div>
              {data.priorities.items.map((i: any) => (
                <Link className="row spread" key={i.kind + i.id} href={i.path}>
                  <strong>{i.title}</strong>
                  {i.context}
                  <small>{i.due}</small>
                </Link>
              ))}
              {!data.priorities.items.length && <Empty>No open tasks or follow-ups due.</Empty>}
              {data.priorities.page.pages > 1 && (
                <div className="row">
                  <button className="btn" disabled={page <= 1} onClick={() => move(page - 1)}>
                    Previous
                  </button>
                  {page}
                  <button
                    className="btn"
                    disabled={page >= data.priorities.page.pages}
                    onClick={() => move(page + 1)}
                  >
                    Next
                  </button>
                </div>
              )}
            </section>
            <BusinessSummary />
            <div className="dashboard-pair">
              {['projects', 'clients'].map((k) => (
                <section key={k} className="panel stack">
                  <h2>{k === 'projects' ? 'Project status' : 'Client pipeline'}</h2>
                  <Ranking
                    label={k === 'projects' ? 'Project status' : 'Client pipeline'}
                    values={Object.entries(data[k] as Record<string, number>).filter(
                      ([key]) => key !== 'all',
                    )}
                  />
                </section>
              ))}
              <section className="panel stack">
                <h2>Delivery capacity</h2>
                <Link href="/admin/agency-projects" className="row spread">
                  Assigned to active projects <b>{data.capacity.members}</b>
                </Link>
                <div className="row spread">
                  People allocated above 100% <b>{data.capacity.overloaded}</b>
                </div>
                <div className="row spread">
                  Blocked tasks <b>{data.capacity.blocked}</b>
                </div>
              </section>
              <section className="panel stack">
                <h2>Team alerts</h2>
                {data.notifications.slice(0, 3).map((a: { id: number; title: string }) => (
                  <div key={a.id}>{a.title}</div>
                ))}
                {!data.notifications.length && <Empty>No unread notifications.</Empty>}
                <Link className="row spread accent" href="/admin/chat">
                  Chats awaiting handoff <b>{data.cards.discuss}</b>
                </Link>
              </section>
              {data.activity && (
                <section className="panel stack">
                  <h2>Recent activity</h2>
                  {data.activity.map((item: { id: number; action: string; created_at: string }) => (
                    <div key={item.id} className="row spread">
                      {item.action.replaceAll('_', ' ')} <small>{item.created_at}</small>
                    </div>
                  ))}
                  {!data.activity.length && <Empty>No activity recorded.</Empty>}
                  <Link href="/admin/audit-logs" className="accent">
                    View activity log
                  </Link>
                </section>
              )}
              {data.health && (
                <section className="panel stack">
                  <h2>Alert delivery</h2>
                  <div className="row spread">
                    Worker <b>{data.health.enabled ? 'Enabled' : 'Disabled'}</b>
                  </div>
                  <div className="row spread">
                    Last heartbeat <b>{data.health.heartbeat || 'No signal yet'}</b>
                  </div>
                  <Link className="row spread accent" href="/admin/jobs">
                    Jobs needing review <b>{data.health.review}</b>
                  </Link>
                </section>
              )}
            </div>
          </>
        ))}
    </div>
  );
}
