'use client';

import { useState, useEffect, type ReactNode, type FormEvent } from 'react';
import { FileDown, Plus, Receipt, Mail, ArrowUpRight } from 'lucide-react';
import { usd, type IdentityPilot } from '@/lib/identityPilot';
import { api, useDesk, DeskError } from './client';
import { Modal, Empty, Failure, Skeleton } from './Controls';
import { money, ProposalSummary, type Quote } from '../components/ProposalSummary';
import shared from './Proposals.module.css';
import styles from './Billing.module.css';

type Invoice = {
  id: number;
  number: string;
  title: string;
  currency: string;
  client_id: number;
  due_date: string;
  status: string;
  total_minor: number;
  credit_minor: number;
  paid_minor: number;
  balance_minor: number;
  cancelled: number;
};
type Entry = {
  id: number;
  kind: Action;
  reference: string;
  amount_minor: number;
  payment_id: number | null;
  provider: number;
  created_at: string;
};
type Detail = Invoice & {
  document: Quote & { pilot?: { terms: string; total: number; deposit: number }; source: string; client: { name: string; email: string | null } };
  entries: Entry[];
};
type Ledger = {
  rows: Invoice[];
  totals: { currency: string; due: string; received: string }[];
  page: number;
  pages: number;
};
type Sources = {
  pilot?: IdentityPilot | null;
  currencies: string[];
  versions: { id: number; title: string; total_minor: number; currency: string; revision: number }[];
  projects: { id: number; title: string; currency: string }[];
  milestones: { id: number; title: string; amount: string; project_id: number }[];
};
type Props = {
  client: number;
  paymentActions?: (invoice: Invoice) => ReactNode;
};
const actions = {
  payment: 'Record payment',
  refund: 'Record refund',
  credit: 'Add credit',
  cancel: 'Cancel invoice',
  expense: 'Log expense',
  reminder: 'Email reminder',
};
type Action = keyof typeof actions;
const descriptions = {
  payment: 'Record funds already received outside the platform.',
  refund: 'Record a completed refund. This reopens the balance unless you add a credit.',
  credit: 'Reduce the remaining amount without recording a payment.',
  cancel: 'Close this invoice permanently without collecting payment.',
  expense: 'This cost stays private and does not change the client balance.',
  reminder: 'Send the current balance and due date to the billing address.',
};
const path = (client: number, invoice?: number) =>
  '/billing?client=' + client + (invoice ? '&invoice=' + invoice : '');
const pdf = (client: number, invoice?: number, receipt?: number) =>
  '/api/v1/admin' + path(client, invoice) + '&format=pdf' + (receipt ? '&receipt=' + receipt : '');
const nonce = () =>
  Array.from(crypto.getRandomValues(new Uint8Array(16)), (v) => v.toString(16).padStart(2, '0')).join('');

function useBook<T>(url: string, revision = 0) {
  const [result, set] = useState<{ key: string; data?: T; error?: DeskError }>();
  const [attempt, retry] = useState(0);
  const key = [url, revision, attempt].join('/');
  useEffect(() => {
    let alive = true;
    api<T>(url)
      .then((data) => {
        if (alive) set({ key, data });
      })
      .catch((error) => {
        if (alive) set({ key, error });
      });
    return () => {
      alive = false;
    };
  }, [key, url]);
  const current = result?.key === key ? result : undefined;
  const loading = current?.error ? (
    <Failure message={current.error.message} retry={() => retry((n) => n + 1)} />
  ) : (
    <Skeleton rows={2} />
  );
  return { loading, data: current?.data, error: current?.error };
}

function paymentBalance(entries: Entry[], payment: Entry) {
  return (
    payment.amount_minor -
    entries
      .filter((e) => e.kind === 'refund' && e.payment_id === payment.id)
      .reduce((total, e) => total + e.amount_minor, 0)
  );
}

function IssueFields({ sources }: { sources: Sources }) {
  const [variant, selectVariant] = useState(0);
  const [source, setSource] = useState('direct');
  const [project, setProject] = useState('');
  const [milestone, setMilestone] = useState('');
  const pilot = source === 'pilot' ? sources.pilot : null;
  const version = sources.versions.find((v) => String(v.id) === source);
  const linked = sources.projects.find((p) => String(p.id) === project);
  const stage = sources.milestones.find((m) => String(m.id) === milestone);
  return (
    <>
      {(sources.pilot || sources.versions.length > 0) && (
        <label>
          Invoice source
          <select className="field" value={source} onChange={(e) => setSource(e.target.value)}>
            <option value="direct">Manual or milestone</option>
            {sources.pilot && <option value="pilot">{sources.pilot.title} · Deposit</option>}
            {sources.versions.map((v) => (
              <option key={v.id} value={v.id}>
                Approved #{v.id} · {v.title} · {v.currency} {money(v.total_minor)}
              </option>
            ))}
          </select>
        </label>
      )}
      {pilot ? (
        <div className={styles.metric}>
          <input type="hidden" name="pilot" value={pilot.revision} />
          <input type="hidden" name="title" value={pilot.title + ' · Deposit ' + usd(pilot.options[variant].deposit)} />
          <label>
            Agreed add-ons
            <select className="field" name="variant" value={variant} onChange={e => selectVariant(Number(e.target.value))}>
              {pilot.options.map((option, index) => (
                <option key={index} value={index}>
                  {option.selected.map(key => pilot.extras[key].label).join(' + ') || 'Base pack only'}
                </option>
              ))}
            </select>
          </label>
          <small>{pilot.features.join(' · ')}</small>
          <strong>{usd(pilot.options[variant].total)} total · {pilot.rate}% deposit</strong>
          <b>Invoice {usd(pilot.options[variant].deposit)}</b>
          <small>{pilot.terms}</small>
          <label>
            Client approval
            <select className="field" key={variant} name="approved" defaultValue="" required>
              <option value="">Check the recorded agreement</option>
              <option value="yes">Scope, price and cancellation terms confirmed</option>
            </select>
          </label>
        </div>
      ) : version ? (
        <>
          <input type="hidden" name="version_id" value={version.id} />
          <div className={styles.metric}>
            <small>Approved revision {version.revision}</small>
            <b>{version.title}</b>
            {version.currency} {money(version.total_minor)}
          </div>
        </>
      ) : (
        <>
          {sources.projects.length > 0 && (
            <label>
              Delivery project
              <select
                className="field"
                value={project}
                name="project_id"
                onChange={(e) => {
                  setProject(e.target.value);
                  setMilestone('');
                }}
              >
                <option value="">No project</option>
                {sources.projects.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.title} · {p.currency}
                  </option>
                ))}
              </select>
            </label>
          )}
          {linked && (
            <label>
              Milestone
              <select
                className="field"
                name="milestone_id"
                value={milestone}
                onChange={(e) => setMilestone(e.target.value)}
              >
                <option value="">Custom amount</option>
                {sources.milestones
                  .filter((m) => m.project_id === linked.id)
                  .map((m) => (
                    <option key={m.id} value={m.id}>
                      {m.title} · {m.amount}
                    </option>
                  ))}
              </select>
            </label>
          )}
          <label>
            Invoice title
            <input
              className="field"
              name="title"
              key={'title' + milestone}
              defaultValue={stage?.title}
              readOnly={!!stage}
              maxLength={200}
            />
          </label>
          <div className={styles.grid}>
            <label>
              Amount before tax
              <input
                className="field"
                name="amount"
                key={'amount' + milestone}
                defaultValue={stage?.amount}
                readOnly={!!stage}
                inputMode="decimal"
              />
            </label>
            <label>
              Currency
              <select className="field" name="currency" key={project}>
                {(linked ? [linked.currency] : sources.currencies).map((c) => (
                  <option key={c}>{c}</option>
                ))}
              </select>
            </label>
          </div>
          <label>
            Tax (%)
            <input className="field" name="tax" defaultValue="0" inputMode="decimal" />
          </label>
        </>
      )}
      <label>
        Due date
        <input className="field" name="due_date" placeholder="YYYY-MM-DD" maxLength={10} />
      </label>
      <small>Issuing fixes the terms and assigns an invoice number. No email is sent.</small>
    </>
  );
}

function EntryFields({ action, detail }: { action: Action; detail: Detail }) {
  const available = detail.entries.filter(
    (e) => e.kind === 'payment' && !e.provider && paymentBalance(detail.entries, e) > 0,
  );
  return (
    <>
      <p>{descriptions[action]}</p>
      {action === 'reminder' ? (
        <strong>{detail.document.client.email}</strong>
      ) : (
        <>
          {action === 'refund' && (
            <label>
              Original payment
              <select className="field" name="payment_id">
                {available.map((e) => (
                  <option key={e.id} value={e.id}>
                    #{e.id} · {e.reference} · {money(paymentBalance(detail.entries, e))} refundable
                  </option>
                ))}
              </select>
            </label>
          )}
          {action !== 'cancel' && (
            <label>
              Amount ({detail.currency})
              <input
                className="field"
                name="amount"
                inputMode="decimal"
                defaultValue={action === 'payment' ? money(detail.balance_minor) : ''}
              />
            </label>
          )}
          <label>
            {action === 'payment' || action === 'refund' ? 'Transaction reference' : 'Reason'}
            <input className="field" name="reference" maxLength={180} />
          </label>
        </>
      )}
    </>
  );
}

function BillingForm({
  client,
  detail,
  action,
  close,
  saved,
}: {
  client: number;
  detail?: Detail;
  action?: Action;
  close: () => void;
  saved: (invoice: number) => void;
}) {
  const { confirm } = useDesk();
  const [key] = useState(nonce);
  const [busy, wait] = useState(false);
  const [error, fail] = useState('');
  const title = action ? actions[action] : 'Issue invoice';
  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const values = Object.fromEntries([...new FormData(e.currentTarget)].filter(([, value]) => value !== ''));
    if (busy) return;
    if (values.pilot && values.approved !== 'yes') {
      fail('Confirm the recorded agreement before issuing this invoice.');
      return;
    }
    const reference = detail?.number || (values.version_id ? 'proposal #' + values.version_id : values.title);
    const description = values.amount
      ? ' for ' + (detail?.currency || values.currency) + ' ' + values.amount + (action ? '' : ' before tax')
      : '';
    if (!(await confirm(title + ' · ' + (reference || 'New invoice') + description + '?'))) return;
    wait(true);
    fail('');
    try {
      const data = await api<{ id: number }>('/billing', {
        ...values,
        client,
        invoice: detail?.id,
        currency: detail?.currency ?? values.currency,
        kind: action || 'issue',
        nonce: key,
      });
      saved(data.id);
    } catch (err) {
      fail((err as Error).message);
      wait(false);
    }
  }
  return (
    <Modal
      title={action ? title : 'New invoice'}
      close={() => {
        if (!busy) close();
      }}
    >
      <form className={'stack ' + styles.form} noValidate onSubmit={submit}>
        {action && detail ? <EntryFields action={action} detail={detail} /> : <SourceForm client={client} />}
        {error && <p role="alert">{error}</p>}
        <button disabled={busy} className="btn primary">
          {busy ? 'Saving…' : title}
        </button>
      </form>
    </Modal>
  );
}

function SourceForm({ client }: { client: number }) {
  const { data, loading } = useBook<Sources>(path(client) + '&sources=1');
  return data ? <IssueFields sources={data} /> : loading;
}

export function InvoiceView({
  client,
  id,
  close,
  revision,
  changed,
  paymentActions,
}: Props & { id: number; close: () => void; revision: number; changed: () => void }) {
  const { can } = useDesk();
  const [action, start] = useState<Action>();
  const { data: d, loading } = useBook<Detail>(path(client, id), revision);
  const [limit, more] = useState(10);
  const edit = can('billing.edit');
  const download = can('billing.export');
  const button = (key: Action) => (
    <button className={'btn' + (key === 'payment' ? ' primary' : '')} onClick={() => start(key)}>
      {key === 'reminder' && <Mail />}
      {actions[key]}
    </button>
  );
  return (
    <Modal wide title={d?.number || 'Invoice details'} close={close}>
      {!d ? (
        loading
      ) : (
        <div className={'stack ' + shared.detail}>
          <div className="row spread">
            <h2>{d.title}</h2>
            {download && (
              <a className="btn" href={pdf(client, id)} download>
                <FileDown />
                Invoice PDF
              </a>
            )}
          </div>
          <small>
            {d.document.source} · {d.status} · Due {d.due_date}
          </small>
          <div className={styles.grid}>
            <div className={styles.metric}>
              <small>Outstanding</small>
              <strong>
                {d.currency} {money(d.balance_minor)}
              </strong>
            </div>
            <div className={styles.metric}>
              <small>Net paid · Credits</small>
              <strong>
                {money(d.paid_minor)} · {money(d.credit_minor)}
              </strong>
            </div>
          </div>
          {d.document.pilot && (
            <div className={styles.metric}>
              <b>Pack total {usd(d.document.pilot.total)} · Deposit {usd(d.document.pilot.deposit)}</b>
              <small>Cancellation terms</small>
              {d.document.pilot.terms}
            </div>
          )}
          {!d.cancelled && (
            <div className="row">
              {edit && d.balance_minor > 0 && button('payment')}
              {edit &&
                d.entries.some(
                  (e) => e.kind === 'payment' && !e.provider && paymentBalance(d.entries, e) > 0,
                ) &&
                button('refund')}
              {edit && d.balance_minor > 0 && button('credit')}
              {edit && button('expense')}
              {can('billing.send') && d.balance_minor > 0 && button('reminder')}
              {edit && !d.paid_minor && !d.credit_minor && button('cancel')}
            </div>
          )}
          {paymentActions?.(d)}
          {d.entries.length > 0 && (
            <section>
              <h3>Ledger history</h3>
              {d.entries.slice(0, limit).map((e) => (
                <div key={e.id} className={shared.row}>
                  <span>
                    #{e.id} · {e.kind}
                    {e.provider ? ' · Provider' : ''}
                    <small>
                      {e.created_at} · {e.reference}
                      {e.payment_id ? ' · Payment #' + e.payment_id : ''}
                    </small>
                  </span>
                  <div className="row">
                    {e.amount_minor > 0 && (
                      <b>
                        {d.currency} {money(e.amount_minor)}
                      </b>
                    )}
                    {download && ['payment', 'refund'].includes(e.kind) && (
                      <a className="btn" href={pdf(client, id, e.id)} download>
                        <Receipt />
                        Receipt
                      </a>
                    )}
                  </div>
                </div>
              ))}
              {limit < d.entries.length && (
                <button className="btn" onClick={() => more(limit + 10)}>
                  Show older entries
                </button>
              )}
            </section>
          )}
          <ProposalSummary draft={d.document} />
          {action && (
            <BillingForm
              client={client}
              action={action}
              detail={d}
              close={() => start(undefined)}
              saved={() => {
                start(undefined);
                changed();
              }}
            />
          )}
        </div>
      )}
    </Modal>
  );
}

export function Billing({ client, paymentActions, onChange }: Props & { onChange: () => void }) {
  const { can, toast } = useDesk();
  const [page, go] = useState(1);
  const [revision, refresh] = useState(0);
  const [active, open] = useState<number | 'create'>();
  const { data, loading, error } = useBook<Ledger>(path(client) + '&page=' + page, revision);
  if (error?.status === 403 || error?.status === 404) return null;
  function changed() {
    refresh((n) => n + 1);
    onChange();
    toast('Billing updated.');
  }
  return (
    <section className="panel stack">
      <div className="row spread">
        <h2>Billing ledger</h2>
        <div className="row">
          {can('billing.export') && !!data?.rows.length && (
            <a className="btn" href={pdf(client)} download>
              <FileDown />
              Statement
            </a>
          )}
          {can('billing.create') && data && (
            <button className="btn" onClick={() => open('create')}>
              <Plus />
              New invoice
            </button>
          )}
        </div>
      </div>
      {!data ? (
        loading
      ) : !data.rows.length ? (
        <Empty>No invoices for this client.</Empty>
      ) : (
        <>
          <div className={styles.grid}>
            {data.totals.map((t) => (
              <div key={t.currency} className={styles.metric}>
                <small>Outstanding · {t.currency}</small>
                <strong>{t.due}</strong>
                <small>{t.received} received after refunds</small>
              </div>
            ))}
          </div>
          <div>
            {data.rows.map((i) => (
              <button className={shared.row} key={i.id} onClick={() => open(i.id)}>
                <span>
                  {i.number} · {i.title}
                  <small>
                    {i.status} · Due {i.due_date}
                  </small>
                </span>
                <b className="row">
                  {i.currency} {money(i.total_minor)}
                  <ArrowUpRight size={16} />
                </b>
              </button>
            ))}
          </div>
          {data.pages > 1 && (
            <div className="row spread">
              <button className="btn" disabled={data.page <= 1} onClick={() => go(data.page - 1)}>
                Previous
              </button>
              <small>
                {data.page} / {data.pages}
              </small>
              <button className="btn" disabled={data.page >= data.pages} onClick={() => go(data.page + 1)}>
                Next
              </button>
            </div>
          )}
        </>
      )}
      {active === 'create' && (
        <BillingForm
          client={client}
          close={() => open(undefined)}
          saved={(id) => {
            go(1);
            open(id);
            changed();
          }}
        />
      )}
      {typeof active === 'number' && (
        <InvoiceView
          client={client}
          paymentActions={paymentActions}
          id={active}
          close={() => open(undefined)}
          revision={revision}
          changed={changed}
        />
      )}
    </section>
  );
}
