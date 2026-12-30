'use client';
import { useEffect, useRef, useState } from 'react';
import { ArrowUpRight, Landmark, LockKeyhole } from 'lucide-react';
import styles from '../proposal-review/review.module.css';

type Preview = {
  amount: number;
  currency: string;
  reference: string;
  label: string;
  instructions?: string;
  mode: string;
};
type Destination = { url: string; fields?: Record<string, string> };

async function request<T>(action: 'preview' | 'start', token: string, trap = ''): Promise<T> {
  const { csrf_token } = await fetch('/api/v1/csrf', { cache: 'no-store' }).then((r) => r.json());
  const response = await fetch('/api/v1/payments/' + action, {
    method: 'POST',
    cache: 'no-store',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf_token },
    body: JSON.stringify({ token, _hp_check: trap }),
  });
  if (!response.ok)
    throw new Error('This link is unavailable. Please contact the studio before making another payment.');
  return response.json();
}

export default function Checkout() {
  const token = useRef('');
  const [preview, set] = useState<Preview>();
  const [message, show] = useState('Loading payment details…');
  const [busy, wait] = useState(false);
  useEffect(() => {
    let current = true;
    const hash = location.hash.slice(1);
    if (/^[a-f0-9]{64}$/.test(hash)) token.current = hash;
    if (location.hash) history.replaceState(history.state, '', location.pathname);
    function clear() {
      token.current = '';
      set(undefined);
      show('Reopen the link shared by the studio.');
    }
    window.addEventListener('pagehide', clear);
    if (token.current)
      request<Preview>('preview', token.current)
        .then((data) => {
          if (current) set(data);
        })
        .catch((e) => {
          if (current) show(e.message);
        });
    else
      show(
        new URLSearchParams(location.search).has('returned')
          ? 'Check with the studio for payment confirmation. A return from checkout does not confirm a charge.'
          : 'Open the full payment link shared by the studio.',
      );
    return () => {
      current = false;
      window.removeEventListener('pagehide', clear);
    };
  }, []);
  async function start(trap: string) {
    if (busy) return;
    wait(true);
    try {
      const result = await request<Destination>('start', token.current, trap);
      const destination = new URL(result.url);
      if (destination.protocol !== 'https:') throw new Error();
      if (!result.fields) {
        location.assign(destination.href);
        return;
      }
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = destination.href;
      for (const [name, value] of Object.entries(result.fields)) {
        const input = document.createElement('input');
        input.name = name;
        input.value = value;
        input.type = 'hidden';
        form.append(input);
      }
      document.body.append(form);
      HTMLFormElement.prototype.submit.call(form);
    } catch {
      set(undefined);
      show(
        'We could not open checkout. Contact the studio to verify the payment status before trying again.',
      );
    }
  }
  return (
    <main className={styles.page}>
      <header>
        <img src="/assets/brand/creatsify-logo-light.svg" alt="Creatsify" width={142} height={48} />
        <span>
          <LockKeyhole size={15} /> Private payment
        </span>
      </header>
      <section className={styles.gate}>
        {preview ? (
          <>
            <Landmark size={30} />
            <p>{preview.mode === 'sandbox' ? 'Test payment · No real funds' : 'Invoice balance'}</p>
            <h1>
              {preview.currency} {(preview.amount / 100).toFixed(2)}
            </h1>
            <p>Reference {preview.reference}</p>
            {preview.instructions ? (
              <>
                <h2>Bank transfer</h2>
                <p style={{whiteSpace: 'pre-wrap'}}>{preview.instructions}</p>
                <small>
                  Include this reference with your transfer. The studio confirms payment after reconciliation.
                </small>
              </>
            ) : (
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  void start(String(new FormData(e.currentTarget).get('_hp_check') ?? ''));
                }}
              >
                <input type="text" hidden tabIndex={-1} autoComplete="off" name="_hp_check" />
                <button disabled={busy}>
                  {busy ? 'Opening checkout…' : 'Continue to ' + preview.label}
                  <ArrowUpRight size={18} />
                </button>
                <small>Enter your payment details only on the provider’s secure page.</small>
              </form>
            )}
          </>
        ) : (
          <>
            <h1>Invoice payment</h1>
            <p role="status">{message}</p>
          </>
        )}
      </section>
    </main>
  );
}
