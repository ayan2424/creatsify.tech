'use client';
import { useState, useEffect, useRef, type FormEvent } from 'react';
import { LockKeyhole, ArrowRight, CircleCheck, ShieldCheck } from 'lucide-react';
import { ProposalSummary, type Quote } from '../../components/ProposalSummary';
import styles from './review.module.css';

type Verified = {
  version: number;
  revision: number;
  proof: string;
  expires: number;
  proposal: Quote & {
    terms?: string;
    renewal?: string;
    signature?: boolean;
    kind?: string;
    client: { name: string; company?: string };
  };
};
const actions = { accepted: 'Accept proposal', changes: 'Request changes', declined: 'Decline proposal' };
type Choice = keyof typeof actions;
const receipts = {
  accepted: 'Proposal accepted',
  changes: 'Changes requested',
  declined: 'Proposal declined',
};

export default function Review({ contract = false }: { contract?: boolean }) {
  const noun = contract ? 'agreement' : 'proposal';
  const token = useRef('');
  const [ready, start] = useState(false),
    [busy, wait] = useState(false),
    [error, fail] = useState('');
  const [sent, mark] = useState(false),
    [verified, show] = useState<Verified>(),
    [receipt, finish] = useState<Choice>();
  const [decision, choose] = useState<Choice>(),
    [cooldown, count] = useState(0);
  const [note, write] = useState(''),
    [name, sign] = useState('');
  useEffect(() => {
    if (!token.current) {
      const fragment = location.hash.slice(1);
      if (/^[0-9a-f]{64}$/.test(fragment)) token.current = fragment;
      if (location.hash) history.replaceState(history.state, '', location.pathname);
    }
    start(true);
    const clear = () => {
      token.current = '';
      show(undefined);
      sign('');
      write('');
      choose(undefined);
    };
    window.addEventListener('pagehide', clear);
    return () => window.removeEventListener('pagehide', clear);
  }, []);
  useEffect(() => {
    if (!cooldown) return;
    const timer = setTimeout(() => count((n) => n - 1), 1000);
    return () => clearTimeout(timer);
  }, [cooldown]);
  useEffect(() => {
    if (!verified) return;
    const timer = setTimeout(
      () => {
        show(undefined);
        choose(undefined);
        mark(false);
        fail('This session expired. Verify your email again.');
      },
      Math.max(0, verified.expires * 1000 - Date.now()),
    );
    return () => clearTimeout(timer);
  }, [verified]);

  async function send(action: 'code' | 'verify' | 'decide', event?: FormEvent<HTMLFormElement>) {
    event?.preventDefault();
    if (busy) return;
    const form = event && new FormData(event.currentTarget);
    const body =
      action === 'decide'
        ? {
            version: verified?.version,
            proof: verified?.proof,
            decision,
            name,
            feedback: note,
            confirmed: form?.has('confirm'),
            signature: form?.has('signature'),
          }
        : action === 'verify'
          ? { code: form?.get('code') }
          : {};
    wait(true);
    fail('');
    try {
      const { csrf_token } = await fetch('/api/v1/csrf', { cache: 'no-store' }).then((r) => r.json());
      const response = await fetch('/api/v1/' + (contract ? 'contract' : 'proposal') + '-review/' + action, {
        method: 'POST',
        cache: 'no-store',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf_token },
        body: JSON.stringify({ ...body, token: token.current }),
      });
      const data = await response.json();
      if (!response.ok) {
        if (response.status === 410) {
          token.current = '';
          show(undefined);
          mark(false);
        }
        if (response.status === 403) {
          show(undefined);
          mark(false);
          choose(undefined);
        }
        fail(data.error || 'Unable to continue. Please try again.');
        return;
      }
      if (action === 'code') {
        mark(true);
        count(60);
      }
      if (action === 'verify') {
        show(data);
        choose(undefined);
        window.scrollTo(0, 0);
      }
      if (action === 'decide') {
        finish(data.decision);
        show(undefined);
        token.current = '';
        window.scrollTo(0, 0);
      }
    } catch {
      fail('Unable to confirm the request. Check your connection and try again.');
    } finally {
      wait(false);
    }
  }
  const alert = error && <p role="alert">{error}</p>;
  return (
    <main className={styles.page}>
      <header>
        <img src="/assets/brand/creatsify-logo-light.svg" alt="Creatsify" width={142} height={48} />
        <span>
          <LockKeyhole size={15} />
          Private review
        </span>
      </header>
      {verified ? (
        <div className={styles.columns}>
          <article>
            <small>
              {contract ? verified.proposal.kind : 'Proposal'} #{verified.version} · Revision{' '}
              {verified.revision}
            </small>
            <h1>{verified.proposal.title}</h1>
            <p>
              Prepared for{' '}
              {[verified.proposal.client.name, verified.proposal.client.company].filter(Boolean).join(' · ')}
            </p>
            {contract ? (
              <>
                {verified.proposal.renewal && <p>Renewal · {verified.proposal.renewal}</p>}
                <p style={{ whiteSpace: 'pre-wrap', overflowWrap: 'anywhere' }}>{verified.proposal.terms}</p>
              </>
            ) : (
              <ProposalSummary draft={verified.proposal} />
            )}
          </article>
          <form onSubmit={(e) => send('decide', e)}>
            <span>
              <ShieldCheck size={18} />
              Email verified
            </span>
            <h2>Your decision</h2>
            <fieldset disabled={busy}>
              {Object.entries(actions).map(([key, label]) => (
                <label className={styles.choice} key={key}>
                  <input
                    type="radio"
                    name="decision"
                    value={key}
                    onChange={() => choose(key as Choice)}
                    required
                  />
                  {label.replace('proposal', noun)}
                </label>
              ))}
            </fieldset>
            <label>
              Full name
              <input
                type="text"
                autoComplete="name"
                maxLength={150}
                required
                value={name}
                onChange={(e) => sign(e.target.value)}
              />
            </label>
            <label>
              {decision === 'changes' ? 'Requested changes' : 'Comments (optional)'}
              <textarea
                rows={3}
                maxLength={2000}
                required={decision === 'changes'}
                value={note}
                onChange={(e) => write(e.target.value)}
              />
            </label>
            {decision && (
              <label key={decision} className={styles.check}>
                <input type="checkbox" name="confirm" required />
                I’m authorized to{' '}
                {decision === 'accepted'
                  ? 'accept'
                  : decision === 'declined'
                    ? 'decline'
                    : 'request changes to'}{' '}
                revision {verified.revision} and confirm this decision.
              </label>
            )}
            {verified.proposal.signature && decision === 'accepted' && (
              <label className={styles.check}>
                <input type="checkbox" name="signature" required />I agree to sign revision{' '}
                {verified.revision} electronically using my full name above.
              </label>
            )}
            {alert}
            <button disabled={busy || !decision}>
              {busy ? 'Submitting…' : 'Submit decision'}
              <ArrowRight size={18} />
            </button>
            <small>Each revision allows one decision. No payment will be taken.</small>
          </form>
        </div>
      ) : (
        <section className={styles.gate}>
          {receipt ? (
            <>
              <CircleCheck size={34} />
              <h1>{receipts[receipt].replace('Proposal', contract ? 'Agreement' : 'Proposal')}</h1>
              <p>Your decision has been recorded. You can close this page.</p>
            </>
          ) : !ready ? (
            <p role="status">Opening review…</p>
          ) : !token.current ? (
            <>
              <h1>Open your private link</h1>
              {alert || <p>Use the complete link shared by Creatsify to open your {noun}.</p>}
            </>
          ) : sent ? (
            <form onSubmit={(e) => send('verify', e)}>
              <h1>Check your email</h1>
              <p>Enter the six-digit code sent to the client email. It expires in ten minutes.</p>
              <label>
                Verification code
                <input
                  autoComplete="one-time-code"
                  name="code"
                  inputMode="numeric"
                  pattern="[0-9]{6}"
                  maxLength={6}
                  required
                />
              </label>
              {alert}
              <button disabled={busy}>
                View {noun} <ArrowRight size={18} />
              </button>
              <button
                type="button"
                className={styles.secondary}
                onClick={() => send('code')}
                disabled={busy || cooldown > 0}
              >
                Resend code{cooldown ? ' in ' + cooldown + 's' : ''}
              </button>
            </form>
          ) : (
            <>
              <ShieldCheck size={36} />
              <h1>Review your {noun}</h1>
              <p>
                Verify your email to read the {noun}. We’ll send a code to the address on the {noun}.
              </p>
              {alert}
              <button disabled={busy} onClick={() => send('code')}>
                {busy ? 'Sending…' : 'Send verification code'}
                <ArrowRight size={18} />
              </button>
              <small>Only request a code if you were expecting this {noun}.</small>
            </>
          )}
        </section>
      )}
    </main>
  );
}
