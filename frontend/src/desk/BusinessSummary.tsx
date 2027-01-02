'use client';
import { useEffect, useState } from 'react';
import { Download } from 'lucide-react';
import { Choices, ChartSwitch, comparisonViews, useChartView } from './ChartControls';
import { Distribution } from './Distribution';
import { api } from './client';
import { Failure, Skeleton } from './Controls';
import styles from './BusinessSummary.module.css';

const baseColumns = {
  leads: 'Inquiries',
  transfers: 'CRM transfers',
  started: 'Projects added',
  delivered: 'Delivered',
  replies: 'First staff replies',
};

type Period = { from: string; to: string } & Record<keyof typeof baseColumns, number>;
type ProposalAverage = {
  currency: string;
  deals: number;
  total: string;
  average: string;
};
type ProposalSummary = {
  won: number;
  lost: number;
  changes: number;
  win_rate: number | null;
  averages: ProposalAverage[];
  periods: { from: string; to: string; won: number; lost: number }[];
};
type CurrencySummary = {
  currency: string;
  invoice_net_minor: number;
  invoice_net: string;
  software_net_minor: number;
  software_net: string;
  received_minor: number;
  received: string;
  recurring_minor: number;
  recurring: string;
  recurring_schedules: number;
  mrr: string;
  renewal_forecast: string;
  outstanding_minor: number;
  outstanding: string;
  overdue_minor: number;
  overdue: string;
  open_invoices: number;
  expenses_minor: number;
  expenses: string;
  paid_orders: number;
  average_order: string | null;
  labor_cost_minor: number | null;
  labor_cost: string | null;
  unpriced_entries: number | null;
  gross_margin_minor: number | null;
  gross_margin: string | null;
  margin_rate: number | null;
};
type BreakdownRow = {
  label: string;
  currency: string;
  amount_minor: number;
  amount: string;
};
type ProjectRow = {
  id: number;
  title: string;
  currency: string;
  received: string;
  expenses: string;
  labor_cost: string;
  unpriced_entries: number;
  margin_minor: number | null;
  margin: string | null;
  margin_rate: number | null;
};
type FinanceSummary = {
  currencies: string[];
  summary: CurrencySummary[];
  by_client: BreakdownRow[];
  by_service: BreakdownRow[];
  by_source: BreakdownRow[];
  projects: ProjectRow[];
  can_cost: boolean;
};
type Report = {
  window?: { interval: string; from: string; to: string };
  periods: Period[];
  proposals?: ProposalSummary | null;
  finance?: FinanceSummary | null;
  can_export?: boolean;
};
type TabKey = 'by_client' | 'by_service' | 'by_source' | 'projects';

const baseKeys = Object.keys(baseColumns) as (keyof typeof baseColumns)[];
const formatDate = new Intl.DateTimeFormat('en-GB', { month: 'short', day: 'numeric', year: '2-digit' });
const shortDate = (value: string) => formatDate.format(new Date(value + 'T12:00:00'));

function formatMoney(currency: string, decimal: string): string {
  const numeric = Number(decimal);
  if (!Number.isFinite(numeric)) return `${currency} ${decimal}`;
  const sign = numeric < 0 ? '-' : '';
  return `${sign}${currency} ${Math.abs(numeric).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;
}

export function BusinessSummary() {
  const [mode, changeMode] = useChartView('activity', comparisonViews, 'table');
  const [metric, setMetric] = useState<keyof typeof baseColumns>('leads');
  const [period, select] = useState('week');
  const [currency, setCurrency] = useState('');
  const [tab, setTab] = useState<TabKey>('by_client');
  const [report, setReport] = useState<Report>();
  const [error, fail] = useState('');
  const [version, refresh] = useState(0);

  useEffect(() => {
    let active = true;
    fail('');
    setReport(undefined);
    api<Report>('/business?period=' + period)
      .then((result) => {
        if (!active) return;
        setReport(result);
        const list = result.finance?.currencies ?? [];
        setCurrency((prev) => (prev && list.includes(prev) ? prev : (list[0] ?? '')));
      })
      .catch((err) => {
        if (active) fail(err.message);
      });
    return () => {
      active = false;
    };
  }, [period, version]);

  const finance = report?.finance ?? null;
  const proposals = report?.proposals ?? null;
  const currencies = finance?.currencies ?? [];
  const activeCurrency = currency && currencies.includes(currency) ? currency : (currencies[0] ?? '');
  const ledgerRow = finance?.summary.find((item) => item.currency === activeCurrency) ?? null;

  const proposalPeriodMap = new Map((proposals?.periods ?? []).map((p) => [p.from, p]));
  const hasProposalActivity = Boolean(
    proposals && (proposals.won > 0 || proposals.lost > 0 || proposals.changes > 0),
  );

  const matchCurrency = <T extends { currency: string }>(items: T[]) =>
    activeCurrency ? items.filter((item) => item.currency === activeCurrency) : items;

  const clientRows = finance ? matchCurrency(finance.by_client) : [];
  const serviceRows = finance ? matchCurrency(finance.by_service) : [];
  const sourceRows = finance ? matchCurrency(finance.by_source) : [];
  const projectRows = finance ? matchCurrency(finance.projects) : [];

  const tabs: { key: TabKey; label: string; count: number }[] = [
    { key: 'by_client' as const, label: 'By client', count: clientRows.length },
    { key: 'by_service' as const, label: 'By service', count: serviceRows.length },
    { key: 'by_source' as const, label: 'By source', count: sourceRows.length },
    { key: 'projects' as const, label: 'Project margin', count: projectRows.length },
  ].filter((item) => item.count > 0);

  const activeTab = tabs.some((t) => t.key === tab) ? tab : (tabs[0]?.key ?? 'by_client');
  const breakdownRows: BreakdownRow[] =
    activeTab === 'by_client'
      ? clientRows
      : activeTab === 'by_service'
        ? serviceRows
        : activeTab === 'by_source'
          ? sourceRows
          : [];

  return (
    <section className="panel stack">
      <div className="row spread">
        <div>
          <h2>Business performance</h2>
          {report?.window && (
            <small>
              {shortDate(report.window.from)} – {shortDate(report.window.to)} · Six{' '}
              {period === 'month' ? 'monthly' : 'weekly'} periods
            </small>
          )}
        </div>
        <div className="row">
          {currencies.length > 1 && currencies.length <= 4 && (
            <Choices
              label="Ledger currency"
              options={Object.fromEntries(currencies.map((c) => [c, c]))}
              value={activeCurrency}
              onChange={setCurrency}
            />
          )}
          {currencies.length > 4 && (
            <select
              className="field"
              aria-label="Ledger currency"
              value={activeCurrency}
              onChange={(e) => setCurrency(e.target.value)}
            >
              {currencies.map((code) => (
                <option key={code} value={code}>
                  {code}
                </option>
              ))}
            </select>
          )}
          <Choices
            label="Activity period"
            value={period}
            onChange={select}
            options={{ week: 'Weekly', month: 'Monthly' }}
          />
          {report?.can_export && (
            <a className="btn" href={`/api/v1/admin/business?period=${period}&format=csv`}>
              <Download size={15} /> Export CSV
            </a>
          )}
        </div>
      </div>

      {error ? (
        <Failure message={error} retry={() => refresh((v) => v + 1)} />
      ) : !report ? (
        <Skeleton rows={2} />
      ) : (
        <>
          {ledgerRow && (
            <div
              className={styles.metrics}
              role="region"
              aria-label={`Ledger summary in ${ledgerRow.currency}`}
            >
              <div className={styles.card}>
                <span>Net received</span>
                <strong>{formatMoney(ledgerRow.currency, ledgerRow.received)}</strong>
                <small>
                  {ledgerRow.invoice_net_minor !== 0 && ledgerRow.software_net_minor > 0
                    ? `Invoices ${formatMoney(ledgerRow.currency, ledgerRow.invoice_net)} · Gumroad ${formatMoney(ledgerRow.currency, ledgerRow.software_net)}`
                    : ledgerRow.software_net_minor > 0
                      ? 'Verified Gumroad sales'
                      : `${ledgerRow.paid_orders} settled ${ledgerRow.paid_orders === 1 ? 'order' : 'orders'}`}
                </small>
              </div>

              <div className={styles.card}>
                <span>Outstanding</span>
                <strong>{formatMoney(ledgerRow.currency, ledgerRow.outstanding)}</strong>
                <small className={ledgerRow.overdue_minor > 0 ? 'negative' : ''}>
                  {ledgerRow.overdue_minor > 0
                    ? `${formatMoney(ledgerRow.currency, ledgerRow.overdue)} overdue · ${ledgerRow.open_invoices} open`
                    : `${ledgerRow.open_invoices} open ${ledgerRow.open_invoices === 1 ? 'invoice' : 'invoices'}`}
                </small>
              </div>

              {(ledgerRow.recurring_minor !== 0 || ledgerRow.recurring_schedules > 0) && (
                <>
                <div className={styles.card}>
                  <span>Monthly recurring revenue</span>
                  <strong>{formatMoney(ledgerRow.currency, ledgerRow.mrr)}</strong>
                  <small>
                    {ledgerRow.recurring_schedules} active{' '}
                    {ledgerRow.recurring_schedules === 1 ? 'schedule' : 'schedules'}
                  </small>
                </div>
                <div className={styles.card}>
                  <span>Recurring receipts</span>
                  <strong>{formatMoney(ledgerRow.currency, ledgerRow.recurring)}</strong>
                  <small>Net of refunds in this report</small>
                </div>
                <div className={styles.card}>
                  <span>Upcoming renewals</span>
                  <strong>{formatMoney(ledgerRow.currency, ledgerRow.renewal_forecast)}</strong>
                  <small>Next invoice per schedule due in 30 days · includes tax</small>
                </div>
                </>
              )}

              {ledgerRow.average_order && (
                <div className={styles.card}>
                  <span>Average order</span>
                  <strong>{formatMoney(ledgerRow.currency, ledgerRow.average_order)}</strong>
                  <small>Across {ledgerRow.paid_orders} paid orders</small>
                </div>
              )}

              {(ledgerRow.expenses_minor > 0 || ledgerRow.labor_cost_minor !== null) && (
                <div className={styles.card}>
                  <span>Recorded costs</span>
                  <strong>
                    {formatMoney(
                      ledgerRow.currency,
                      ((ledgerRow.expenses_minor + (ledgerRow.labor_cost_minor ?? 0)) / 100).toFixed(2),
                    )}
                  </strong>
                  <small>
                    Expenses {formatMoney(ledgerRow.currency, ledgerRow.expenses)}
                    {ledgerRow.labor_cost !== null
                      ? ` · Labor ${formatMoney(ledgerRow.currency, ledgerRow.labor_cost)}`
                      : ''}
                  </small>
                </div>
              )}

              {ledgerRow.gross_margin !== null && (
                <div className={styles.card}>
                  <span>Gross margin</span>
                  <strong className={ledgerRow.gross_margin_minor! < 0 ? 'negative' : 'positive'}>
                    {formatMoney(ledgerRow.currency, ledgerRow.gross_margin)}
                  </strong>
                  <small>
                    {ledgerRow.margin_rate !== null
                      ? `${ledgerRow.margin_rate}% of net receipts`
                      : 'After recorded costs'}
                  </small>
                </div>
              )}
            </div>
          )}

          {hasProposalActivity && proposals && (
            <div className={styles.metrics} role="region" aria-label="Proposal outcomes">
              <div className={styles.card}>
                <span>Proposals won</span>
                <strong className="positive">{proposals.won.toLocaleString()}</strong>
                <small>Verified client approvals</small>
              </div>
              <div className={styles.card}>
                <span>Proposals lost</span>
                <strong>{proposals.lost.toLocaleString()}</strong>
                <small>
                  {proposals.changes > 0 ? `${proposals.changes} change requests` : 'Verified declines'}
                </small>
              </div>
              {proposals.win_rate !== null && (
                <div className={styles.card}>
                  <span>Win rate</span>
                  <strong>{proposals.win_rate}%</strong>
                  <small>Of decided proposals</small>
                </div>
              )}
              {proposals.averages
                .filter((avg) => !activeCurrency || avg.currency === activeCurrency)
                .map((avg) => (
                  <div className={styles.card} key={avg.currency}>
                    <span>Average proposal</span>
                    <strong>{formatMoney(avg.currency, avg.average)}</strong>
                    <small>
                      {avg.deals} approved in {avg.currency}
                    </small>
                  </div>
                ))}
            </div>
          )}

          {tabs.length > 0 && (
            <div className="stack">
              <div className={styles.subhead}>
                <h3>Revenue breakdown{activeCurrency ? ` (${activeCurrency})` : ''}</h3>
                <div className={styles.tabs} role="group" aria-label="Revenue breakdown view">
                  {tabs.map((item) => (
                    <button
                      key={item.key}
                      type="button"
                      className={styles.tab}
                      aria-pressed={activeTab === item.key}
                      onClick={() => setTab(item.key)}
                    >
                      {item.label}
                    </button>
                  ))}
                </div>
              </div>
              <div className={styles.wrap} role="region" tabIndex={0} aria-label="Revenue breakdown table">
                {activeTab === 'projects' ? (
                  <table
                    className={`${styles.summary} ${styles.breakdown}`}
                    aria-label="Project profitability"
                  >
                    <thead>
                      <tr>
                        <th scope="col">Project</th>
                        <th scope="col">Received</th>
                        <th scope="col">Expenses</th>
                        <th scope="col">Labor</th>
                        <th scope="col">Margin</th>
                      </tr>
                    </thead>
                    <tbody>
                      {projectRows.map((row) => (
                        <tr key={row.id}>
                          <th scope="row">{row.title}</th>
                          <td data-label="Received">{formatMoney(row.currency, row.received)}</td>
                          <td data-label="Expenses">{formatMoney(row.currency, row.expenses)}</td>
                          <td data-label="Labor">{formatMoney(row.currency, row.labor_cost)}</td>
                          <td
                            data-label="Margin"
                            className={
                              row.margin_minor !== null && row.margin_minor < 0 ? 'negative' : undefined
                            }
                          >
                            {row.margin !== null
                              ? `${formatMoney(row.currency, row.margin)}${row.margin_rate !== null ? ` (${row.margin_rate}%)` : ''}`
                              : row.unpriced_entries > 0
                                ? 'Unpriced time'
                                : '—'}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                ) : (
                  <table className={`${styles.summary} ${styles.breakdown}`} aria-label="Revenue breakdown">
                    <thead>
                      <tr>
                        <th scope="col">Group</th>
                        <th scope="col">Verified net revenue</th>
                      </tr>
                    </thead>
                    <tbody>
                      {breakdownRows.map((row) => (
                        <tr key={`${row.currency}-${row.label}`}>
                          <th scope="row">{row.label}</th>
                          <td data-label="Verified net revenue">{formatMoney(row.currency, row.amount)}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                )}
              </div>
            </div>
          )}

          <div className="row spread">
            <h3>Agency activity</h3>
            <ChartSwitch
              label="Agency activity"
              mode={mode}
              choices={comparisonViews}
              onChange={changeMode}
            />
          </div>
          {mode !== 'table' ? (
            <>
              <Choices
                label="Activity metric"
                value={metric}
                options={baseColumns}
                onChange={setMetric}
                tabs
              />
              <Distribution
                label={baseColumns[metric]}
                rows={report.periods.map((row) => ({ label: shortDate(row.from), value: row[metric] }))}
                mode={mode}
                share={false}
              />
            </>
          ) : (
            <div className={styles.wrap} role="region" tabIndex={0} aria-label="Agency activity">
              <table className={styles.summary} aria-label="Agency activity">
                <thead>
                  <tr>
                    <th scope="col">Period</th>
                    {baseKeys.map((key) => (
                      <th scope="col" key={key}>
                        {baseColumns[key]}
                      </th>
                    ))}
                    {proposals && (
                      <>
                        <th scope="col">Won</th>
                        <th scope="col">Lost</th>
                      </>
                    )}
                  </tr>
                </thead>
                <tbody>
                  {report.periods.map((row) => {
                    const decision = proposalPeriodMap.get(row.from);
                    return (
                      <tr key={row.from}>
                        <th scope="row">
                          {shortDate(row.from)} – {shortDate(row.to)}
                        </th>
                        {baseKeys.map((key) => (
                          <td key={key} data-label={baseColumns[key]}>
                            {row[key].toLocaleString()}
                          </td>
                        ))}
                        {proposals && (
                          <>
                            <td data-label="Won">{(decision?.won ?? 0).toLocaleString()}</td>
                            <td data-label="Lost">{(decision?.lost ?? 0).toLocaleString()}</td>
                          </>
                        )}
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          )}
        </>
      )}

      <small>
        Current period through today. Inquiries exclude archived records. Financial totals use confirmed P2
        ledger entries and verified sales separated by currency; deal estimates and unrecorded ad-spend ROI
        are excluded.
      </small>
    </section>
  );
}
