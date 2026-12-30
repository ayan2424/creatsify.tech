import { useState } from 'react';
import { Feed, money } from './Shared';
import { endpoint } from './session';
import { ProposalSummary, type Quote } from '../../components/ProposalSummary';
type Ledger = {
  pages: number;
  page: number;
  cycles: { kind: string; title: string; next_due: string; enabled: number; months: number }[];
  documents: ({ title: string; revision: number; signer: string; closed: number } & (
    { type: 'contract'; terms: string; renewal: string } | ({ type: 'proposal' } & Quote)
  ))[];
  items: {
    id: number;
    number: string;
    title: string;
    total_minor: number;
    paid_minor: number;
    credit_minor: number;
    balance_minor: number;
    due_date: string;
    cancelled: number;
    currency: string;
    methods: string[];
    entries: { kind: string; id: number; amount_minor: number; created_at: string }[];
  }[];
};
export function Billing() {
  const [page, go] = useState(1);
  return (
    <Feed<Ledger> path={'billing?page=' + page}>
      {(d) => (
        <div className="grid">
          <section className="card stack">
            <h2>Invoices & receipts</h2>
            {!d.items.length && <p>No invoices issued yet.</p>}
            {d.items.map((i) => (
              <article key={i.id}>
                <small>
                  {i.number} · {i.cancelled ? 'Cancelled' : i.balance_minor ? 'Due ' + i.due_date : 'Settled'}
                </small>
                <h3>{i.title}</h3>
                <p>
                  Total {money(i.currency, i.total_minor)} · Net paid {money(i.currency, i.paid_minor)} ·
                  Credit {money(i.currency, i.credit_minor)}
                </p>
                <strong>Balance {money(i.currency, i.balance_minor)}</strong>
                <a download href={endpoint + 'billing?pdf=' + i.id}>
                  Download invoice
                </a>
                {i.entries.map((e) => (
                  <div key={e.id}>
                    {e.created_at.slice(0, 10)} · {e.kind} {money(i.currency, e.amount_minor)}{' '}
                    {e.kind !== 'credit' && (
                      <a download href={endpoint + 'billing?pdf=' + i.id + '&receipt=' + e.id}>
                        Receipt
                      </a>
                    )}
                  </div>
                ))}
                {i.methods.length > 0 && (
                  <p>
                    Available · {i.methods.join(', ')}. Use the private payment link sent by the studio or
                    request a fresh link through support.
                  </p>
                )}
              </article>
            ))}
            {d.pages > 1 && (
              <div className="row">
                <button disabled={page === 1} onClick={() => go(page - 1)}>
                  Previous
                </button>
                {d.page} / {d.pages}
                <button disabled={page === d.pages} onClick={() => go(page + 1)}>
                  Next
                </button>
              </div>
            )}
          </section>
          <div className="stack">
            <section className="card stack">
              <h2>Approved documents</h2>
              {!d.documents.length && <p>Accepted quotes and contracts will appear here.</p>}
              {d.documents.map((doc, index) => (
                <details key={index}>
                  <summary>
                    {doc.title} · v{doc.revision}
                  </summary>
                  <article>
                    <small>
                      Approved by {doc.signer} · {new Date(doc.closed * 1000).toLocaleDateString()}
                    </small>
                    {doc.type === 'contract' ? (
                      <>
                        <p>{doc.terms}</p>
                        {doc.renewal && <p>Renewal · {doc.renewal}</p>}
                      </>
                    ) : (
                      <ProposalSummary draft={doc} />
                    )}
                  </article>
                </details>
              ))}
            </section>
            <section className="card stack">
              <h2>Subscriptions & renewals</h2>
              {!d.cycles.length && <p>No recurring invoices scheduled.</p>}
              {d.cycles.map((c, i) => (
                <article key={i}>
                  <strong>
                    {c.title} · {c.kind}
                  </strong>
                  <p>
                    {c.months === 1 ? 'Monthly' : c.months === 3 ? 'Quarterly' : 'Annual'} ·{' '}
                    {c.enabled ? 'Next invoice ' + c.next_due : 'Paused'}
                  </p>
                  <small>Staff approval required. No automatic debit.</small>
                </article>
              ))}
            </section>
          </div>
        </div>
      )}
    </Feed>
  );
}
