'use client';
import { useState } from 'react';
import { Link2, Copy } from 'lucide-react';
import { api, useDesk } from './client';
import styles from './Proposals.module.css';

const states = {
  pending: 'Awaiting decision',
  accepted: 'Accepted',
  declined: 'Declined',
  changes: 'Changes requested',
  expired: 'Expired',
  revoked: 'Revoked',
  superseded: 'Superseded',
};
export type Review = {
  id: number;
  state: keyof typeof states;
  expires: number;
  closed: number | null;
  signer: string | null;
  feedback: string | null;
  verified: number | null;
};
export function stateLabel(state: Review['state']) {
  return states[state];
}
const date = (time: number) => new Date(time * 1000).toLocaleString();

export function ReviewLink({
  client,
  contract = false,
  version,
  latest,
  review,
  update,
}: {
  client: number;
  contract?: boolean;
  version: number;
  latest: boolean;
  review?: Review | null;
  update: (r: Review) => void;
}) {
  const { can, confirm, toast } = useDesk();
  const [link, show] = useState(''),
    [days, expiry] = useState(7),
    [error, fail] = useState(''),
    [busy, wait] = useState(false);
  const pending = review?.state === 'pending';
  const allowed =
    latest &&
    can(contract ? 'contracts.send' : 'proposals.send') &&
    (!review || ['pending', 'revoked', 'expired'].includes(review.state));
  if (!allowed && !review) return null;
  async function manage(action: 'issue' | 'revoke') {
    if (busy) return;
    if (
      pending &&
      !(await confirm(
        action === 'issue'
          ? 'Replace the current link? The previous link will stop working.'
          : 'Revoke access to this proposal?',
      ))
    )
      return;
    fail('');
    wait(true);
    try {
      const data = await api<{ token?: string; review: Review }>(
        contract ? '/contracts/review' : '/proposals/review',
        {
          client,
          version,
          days,
          action,
          previous: review?.id ?? 0,
        },
      );
      show(
        data.token
          ? location.origin + (contract ? '/contract-review#' : '/proposal-review#') + data.token
          : '',
      );
      update(data.review);
      if (!data.token) toast('Link revoked.');
    } catch (e) {
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <section className={'stack ' + styles.review}>
      <div>
        <h3>{review ? stateLabel(review.state) : 'Client review'}</h3>
        {review && (
          <small>
            {pending
              ? 'Expires ' + date(review.expires)
              : review.closed
                ? date(review.closed)
                : 'Expired ' + date(review.expires)}
          </small>
        )}
      </div>
      {review?.signer && (
        <div>
          <strong>{review.signer}</strong>
          {review.verified && <small> · Email verified {date(review.verified)}</small>}
          {review.feedback && <p>{review.feedback}</p>}
        </div>
      )}
      {allowed && (
        <>
          <small>Share the link yourself. The client must verify the email on this revision.</small>
          <div className="row">
            <select
              aria-label="Link validity"
              value={days}
              className="field"
              onChange={(e) => expiry(+e.target.value)}
            >
              {[1, 3, 7, 14, 30].map((n) => (
                <option key={n} value={n}>
                  {n} {n === 1 ? 'day' : 'days'}
                </option>
              ))}
            </select>
            <button className="btn primary" disabled={busy} onClick={() => manage('issue')}>
              <Link2 />
              {pending ? 'Replace link' : 'Create review link'}
            </button>
            {pending && (
              <button className="btn negative" disabled={busy} onClick={() => manage('revoke')}>
                Revoke link
              </button>
            )}
          </div>
          {link && (
            <>
              <div className={'row ' + styles.library}>
                <input
                  readOnly
                  className="field"
                  aria-label="Private review link"
                  value={link}
                  onFocus={(e) => e.target.select()}
                />
                <button
                  className="btn"
                  onClick={async () => {
                    try {
                      await navigator.clipboard.writeText(link);
                      toast('Link copied.');
                    } catch {
                      fail('Select and copy the private link manually.');
                    }
                  }}
                >
                  <Copy />
                  Copy link
                </button>
              </div>
              <small>Copy before closing. You can replace this link later.</small>
            </>
          )}
          {error && <p role="alert">{error}</p>}
        </>
      )}
    </section>
  );
}
