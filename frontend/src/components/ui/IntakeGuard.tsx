'use client';

import Script from 'next/script';
import { useEffect, useRef, useState } from 'react';

const sitekey = process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY?.trim();
type Widget = {
  render: (host: HTMLElement, options: Record<string, unknown>) => string;
  remove: (id: string) => void;
};

export function useIntakeGuard() {
  const nonce = useRef('');
  const host = useRef<HTMLDivElement>(null);
  const [ready, setReady] = useState(false);
  const [failed, setFailed] = useState(false);
  const [token, setToken] = useState('');
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    const widget = (window as Window & { turnstile?: Widget }).turnstile;
    if (!sitekey || !ready || !widget || !host.current) return;
    const id = widget.render(host.current, {
      sitekey, size: 'flexible', callback: (value: string) => { setToken(value); setFailed(false); },
      'expired-callback': () => setToken(''),
      'error-callback': () => { setToken(''); setFailed(true); },
    });
    return () => widget.remove(id);
  }, [ready, attempt]);

  return {
    blocked: Boolean(sitekey && !token),
    fields() {
      nonce.current ||= crypto.randomUUID();
      return { request_id: nonce.current, turnstile_token: token };
    },
    accepted() { nonce.current = ''; },
    reset() { if (sitekey) { setToken(''); setAttempt(n => n + 1); } },
    widget: sitekey ? <>
      <Script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit"
        onReady={() => setReady(true)} onError={() => setFailed(true)} />
      <div ref={host} />
      {failed && <p role="alert">Verification unavailable. Check your connection and retry.</p>}
    </> : null,
  };
}
