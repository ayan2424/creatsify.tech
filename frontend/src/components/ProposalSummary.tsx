import styles from '../desk/Proposals.module.css';
const terms = ['scope', 'exclusions', 'revisions', 'milestones', 'timeline'] as const;
export type Quote = Record<(typeof terms)[number], string> & {
  title: string;
  currency: string;
  subtotal: number;
  tax: number;
  discount: number;
  total: number;
  rate: number;
  lines: { description: string; qty: number; amount: number; price: number; catalogue?: string }[];
};
export const money = (n: number) => Math.floor(n / 100) + '.' + String(n % 100).padStart(2, '0');
export function ProposalSummary({ draft }: { draft: Quote }) {
  return (
    <>
      <div>
        {draft.lines.map((line, i) => (
          <div key={i} className={styles.row}>
            <span>
              {line.description}
              <small>
                {line.qty} × {money(line.price)}
                {line.catalogue ? ' · Catalogue' : ''}
              </small>
            </span>
            <b>{money(line.amount)}</b>
          </div>
        ))}
      </div>
      <div className={styles.summary}>
        <div>
          Subtotal <b>{money(draft.subtotal)}</b>
        </div>
        <div>
          Discount{' '}
          <b>
            {draft.discount ? '−' : ''}
            {money(draft.discount)}
          </b>
        </div>
        <div>
          Tax ({money(draft.rate)}%) <b>{money(draft.tax)}</b>
        </div>
        <div>
          Total{' '}
          <b style={{ color: 'var(--accent)' }}>
            {draft.currency} {money(draft.total)}
          </b>
        </div>
      </div>
      {terms.map(
        (k) =>
          draft[k] && (
            <div key={k}>
              <h3>{k}</h3>
              <p>{draft[k]}</p>
            </div>
          ),
      )}
    </>
  );
}
