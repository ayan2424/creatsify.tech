'use client';
import { useEffect, useState } from 'react';
import Link from 'next/link';
import { measurementChoice, track } from '@/lib/traffic';

export function Measurement({ settings = false }: { settings?: boolean }) {
  const [choice, set] = useState<ReturnType<typeof measurementChoice> | 'loading'>('loading');
  useEffect(() => {
    const refresh = () => set(measurementChoice());
    refresh();
    window.addEventListener('measurement-choice', refresh);
    return () => window.removeEventListener('measurement-choice', refresh);
  }, []);
  if (choice === 'loading' || (!settings && choice !== 'ask')) return null;
  if (choice === 'blocked') return <p>Analytics are off because of your browser’s privacy settings.</p>;
  function save(enabled: boolean) {
    const flags = '; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
    document.cookie = 'studio_measure=' + (enabled ? 'yes' : 'no') + '; Max-Age=7776000' + flags;
    if (!enabled) {
      document.cookie = 'studio_seen=; Max-Age=0' + flags;
      if (choice === 'yes') {
        void fetch('/api/v1/analytics/hit', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ event: 'withdraw' }), keepalive: true,
        }).catch(() => {});
      }
    }
    window.dispatchEvent(new Event('measurement-choice'));
    if (enabled && choice !== 'yes') track('pageview');
  }
  return (
    <aside data-consent-banner={settings ? undefined : true} aria-label="Optional analytics" className={settings ? 'mt-4' :
      'fixed bottom-20 sm:bottom-4 left-4 z-[90] w-[min(380px,calc(100vw-2rem))] rounded-3xl border border-white/15 bg-[#101c30] p-5 text-white shadow-2xl'}>
      <div className="text-sm leading-relaxed" aria-live="polite">
        {settings ? 'Optional analytics are ' + (choice === 'yes' ? 'on.' : 'off.') :
          <>May we use analytics cookies to see which pages and services visitors use? <Link className="underline" href="/privacy">Details</Link></>}
      </div>
      <div className="mt-3 flex flex-wrap gap-2 text-sm">
        <button className="min-h-11 rounded-full border border-current px-4" aria-pressed={choice === 'no'} onClick={() => save(false)}>Decline</button>
        <button className="min-h-11 rounded-full border border-current px-4" aria-pressed={choice === 'yes'} onClick={() => save(true)}>Allow analytics</button>
      </div>
    </aside>
  );
}
