'use client';
import { useState, useEffect } from 'react';
import { Copy, CreditCard, RefreshCw } from 'lucide-react';
import { api, useDesk } from './client';
import { Modal, Skeleton } from './Controls';
import styles from './Payments.module.css';

type Mode = 'off' | 'sandbox' | 'live';
type Settings = {
  revision: number;
  policy: string;
  instructions: string;
  channels: Record<string, Mode>;
  providers: { name: string; label: string; status: Record<'sandbox' | 'live', Record<string, string>> }[];
};
type Invoice = { id: number; client_id: number; currency: string; balance_minor: number };
type Receipt = {
  reference: string;
  mode: string;
  amount_minor: number;
  currency: string;
  created_at: string;
};
type History = {
  token?: string;
  renewed?: number;
  can_schedule: boolean;
  policy: string;
  methods: Record<string, { label: string; mode: string }>;
  links: (Receipt & { id: number; state: string; gateway: string; expires: number })[];
  events: (Receipt & { event_id: string; kind: string; result: string })[];
  cycle: null | {
    kind: string;
    enabled: number;
    months: number;
    next_due: string;
    revision: number;
    last_invoice: number | null;
  };
};
const decimal = (amount: number) => (amount / 100).toFixed(2);
const endpoint = '/payments/';
function usePaymentData<T>(path: string) {
  const [data, set] = useState<T>();
  const [error, fail] = useState('');
  const [busy, wait] = useState(false);
  const [version, retry] = useState(0);
  useEffect(() => {
    let live = true;
    fail('');
    api<T>(endpoint + path)
      .then((v) => {
        if (live) set(v);
      })
      .catch((e) => {
        if (live) fail(e.message);
      });
    return () => {
      live = false;
    };
  }, [path, version]);
  async function save(body: unknown) {
    if (busy) return;
    wait(true);
    fail('');
    try {
      const result = await api<T>(endpoint + path.split('?')[0], body);
      set(result);
      return result;
    } catch (e) {
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  const feedback = error ? (
    <div className={styles.actions}>
      <p role="alert">{error}</p>
      <button className="btn" type="button" onClick={() => retry((v) => v + 1)}>
        <RefreshCw />
        Reload
      </button>
    </div>
  ) : !data ? (
    <Skeleton />
  ) : null;
  return { data, feedback, busy, save };
}

export function PaymentSettings() {
  const { can, confirm, toast } = useDesk();
  const { data, feedback, busy, save } = usePaymentData<Settings>('settings');
  if (!data) return feedback;
  return (
    <section className="panel stack">
      <h2>Invoice payments</h2>
      <small>These settings apply to custom work. Software sales use Gumroad.</small>
      <form
        className={styles.options}
        key={data.revision}
        onSubmit={async (e) => {
          e.preventDefault();
          const form = new FormData(e.currentTarget);
          const channels = Object.fromEntries(data.providers.map((p) => [p.name, form.get(p.name)]));
          const live = Object.values(channels).includes('live');
          if (
            !(await confirm(
              live
                ? 'Confirm merchant eligibility and authorization for live payments. Saving invalidates unstarted links.'
                : 'Save payment settings? Unstarted payment links will expire.',
            ))
          )
            return;
          if (
            await save({
              revision: data.revision,
              channels,
              authorized: live,
              policy: form.get('policy'),
              instructions: form.get('instructions'),
            })
          )
            toast('Payment settings saved.');
        }}
      >
        <label>
          Custom projects
          <select name="policy" className="field" defaultValue={data.policy}>
            <option value="inquiry">Inquiry only · no payment links</option>
            <option value="manual">Manual invoices and transfers</option>
            <option value="online">Allow configured online providers</option>
          </select>
        </label>
        <label>
          Bank transfer instructions
          <textarea
            defaultValue={data.instructions}
            name="instructions"
            className="field"
            maxLength={600}
            rows={3}
          />
        </label>
        <small>Leave empty to disable transfer links. Never enter a password or private key.</small>
        {data.providers.map((p) => (
          <section className={styles.group} key={p.name}>
            <label>
              {p.label}
              <select name={p.name} className="field" defaultValue={data.channels[p.name] ?? 'off'}>
                <option value="off">Off</option>
                <option value="sandbox">Sandbox</option>
                <option value="live">Live</option>
              </select>
            </label>
            <details>
              <summary>Server credentials</summary>
              {(['sandbox', 'live'] as const).map((mode) => (
                <section className={styles.group} key={mode}>
                  <strong>{mode === 'live' ? 'Live' : 'Sandbox'}</strong>
                  {Object.entries(p.status[mode]).map(([key, status]) => (
                    <small key={key}>
                      {key} · {status}
                    </small>
                  ))}
                  <small>
                    Callback /api/webhooks/payments/{p.name}/{mode}
                  </small>
                </section>
              ))}
            </details>
          </section>
        ))}
        {feedback}
        {can('integrations.edit') && (
          <div>
            <button disabled={busy} className="btn primary">
              Save payment settings
            </button>
          </div>
        )}
      </form>
    </section>
  );
}

export function PaymentActions({ invoice }: { invoice: Invoice }) {
  const [open, show] = useState(false);
  return (
    <>
      <button className="btn" type="button" onClick={() => show(true)}>
        <CreditCard />
        Payment options
      </button>
      {open && <PaymentDialog invoice={invoice} close={() => show(false)} />}
    </>
  );
}

function PaymentDialog({ invoice, close }: { invoice: Invoice; close: () => void }) {
  const { can, confirm, toast } = useDesk();
  const { data, feedback, busy, save } = usePaymentData<History>('invoice?invoice=' + invoice.id);
  const [address, share] = useState('');
  const previous = data?.links[0];
  const cycle = data?.cycle;
  async function change(action: string, message: string, body: Record<string, unknown> = {}) {
    if (!(await confirm(message))) return;
    const response = await save({
      action,
      invoice: invoice.id,
      previous: previous?.id ?? 0,
      revision: cycle?.revision ?? 0,
      ...body,
    });
    if (!response) return;
    share(response.token ? location.origin + '/pay#' + response.token : '');
    if (response.renewed) toast('Invoice #' + response.renewed + ' issued. Refresh billing to see it.');
  }
  return (
    <Modal
      title="Payment options"
      close={() => {
        if (!busy) close();
      }}
    >
      <div className={styles.options}>
        {feedback}
        {data && (
          <>
            <section className="stack">
              <h3>Invoice links</h3>
              {data.policy === 'inquiry' ? (
                <small>Inquiry only. Links are disabled.</small>
              ) : invoice.balance_minor <= 0 ? (
                <small>No open balance.</small>
              ) : !Object.keys(data.methods).length ? (
                <small>No payment method is enabled for this currency.</small>
              ) : (
                can('billing.send') && (
                  <>
                    <small>Links expire after 24 hours. Each new link replaces the previous one.</small>
                    <div className={styles.actions}>
                      {Object.entries(data.methods).map(([name, method]) => {
                        const label = method.label + (method.mode === 'sandbox' ? ' · Sandbox' : '');
                        return (
                          <button
                            className="btn"
                            type="button"
                            disabled={busy || previous?.state === 'started'}
                            key={name}
                            onClick={() =>
                              change(
                                'issue',
                                'Create a ' +
                                  label +
                                  ' link for ' +
                                  invoice.currency +
                                  ' ' +
                                  decimal(invoice.balance_minor) +
                                  '? This replaces any open link.',
                                { amount: invoice.balance_minor, gateway: name, mode: method.mode },
                              )
                            }
                          >
                            {label}
                          </button>
                        );
                      })}
                    </div>
                  </>
                )
              )}
              {previous?.state === 'started' && (
                <small>
                  Checkout in progress. Reserved until {new Date(previous.expires * 1000).toLocaleString()}.
                </small>
              )}
              {address && (
                <>
                  <label>
                    Copy now and share privately
                    <input
                      className="field"
                      readOnly
                      value={address}
                      onFocus={(e) => e.currentTarget.select()}
                    />
                  </label>
                  <div>
                    <button
                      className="btn"
                      type="button"
                      onClick={async () => {
                        try {
                          await navigator.clipboard.writeText(address);
                          toast('Payment link copied.');
                        } catch {
                          toast('Select the link to copy it manually.');
                        }
                      }}
                    >
                      <Copy />
                      Copy link
                    </button>
                  </div>
                </>
              )}
              {can('billing.send') && previous?.state === 'issued' && (
                <div>
                  <button
                    className="btn"
                    type="button"
                    disabled={busy}
                    onClick={() => change('revoke', 'Revoke this payment link?')}
                  >
                    Revoke link
                  </button>
                </div>
              )}
            </section>
            {can('billing.create') && (cycle || data.can_schedule) && (
              <section className={styles.group}>
                <h3>Recurring invoices</h3>
                <small>Each renewal requires staff approval. No automatic charge or email.</small>
                {cycle ? (
                  <>
                    <p>
                      {cycle.kind === 'maintenance' ? 'Maintenance retainer' : 'Subscription'} · Every{' '}
                      {cycle.months} {cycle.months === 1 ? 'month' : 'months'}
                    </p>
                    <small>
                      {cycle.enabled ? 'Next due' : 'Paused'} · {cycle.next_due}
                      {cycle.last_invoice ? ' · Last invoice #' + cycle.last_invoice : ''}
                    </small>
                    <div className={styles.actions}>
                      {!!cycle.enabled && (
                        <button
                          disabled={busy}
                          className="btn"
                          type="button"
                          onClick={() =>
                            change(
                              'renew',
                              'Issue another invoice with the original amount and tax due ' +
                                cycle.next_due +
                                '?',
                            )
                          }
                        >
                          Issue renewal
                        </button>
                      )}
                      <button
                        disabled={busy}
                        className="btn"
                        type="button"
                        onClick={() => change('toggle', 'Change this renewal schedule?')}
                      >
                        {cycle.enabled ? 'Pause' : 'Resume'}
                      </button>
                    </div>
                  </>
                ) : (
                  <form
                    className="stack"
                    onSubmit={(e) => {
                      e.preventDefault();
                      const form = new FormData(e.currentTarget);
                      void change(
                        'schedule',
                        'Use this invoice’s due date and terms as the recurring baseline?',
                        { kind: form.get('kind'), months: Number(form.get('months')) },
                      );
                    }}
                  >
                    <label>
                      Agreement
                      <select className="field" name="kind">
                        <option value="subscription">Subscription</option>
                        <option value="maintenance">Maintenance retainer</option>
                      </select>
                    </label>
                    <label>
                      Interval
                      <select className="field" name="months">
                        <option value="1">Monthly</option>
                        <option value="3">Quarterly</option>
                        <option value="12">Yearly</option>
                      </select>
                    </label>
                    <div>
                      <button disabled={busy} className="btn">
                        Start schedule
                      </button>
                    </div>
                  </form>
                )}
              </section>
            )}
            <section className={styles.group}>
              <h3>Reconciliation history</h3>
              {!data.events.length && <small>No provider events yet.</small>}
              {data.events.map((e, i) => (
                <div key={i} className={styles.entry}>
                  <div>
                    {e.kind} · {e.result}
                    <small>
                      {e.event_id} · {e.reference}
                    </small>
                  </div>
                  <div className={styles.amount}>
                    {e.currency} {decimal(e.amount_minor)}
                    <small>
                      {e.mode} · {e.created_at}
                    </small>
                  </div>
                </div>
              ))}
              {!!data.links.length && (
                <details>
                  <summary>Recent links</summary>
                  {data.links.map((link) => (
                    <div className={styles.entry} key={link.id}>
                      <div>
                        {link.gateway} · {link.state}
                        <small>
                          {link.reference} · {link.mode}
                        </small>
                      </div>
                      <div className={styles.amount}>
                        {link.currency} {decimal(link.amount_minor)}
                        <small>{link.created_at}</small>
                      </div>
                    </div>
                  ))}
                </details>
              )}
            </section>
          </>
        )}
      </div>
    </Modal>
  );
}
