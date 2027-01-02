'use client';

import { useEffect, useState } from 'react';
import { ArrowRight, CalendarCheck, CalendarDays, Clock3, Download, RefreshCw } from 'lucide-react';
import { fetchClientCsrfToken } from '@/lib/api';
import styles from './Discovery.module.css';

type Capacity = { openings: number; start_day: string; expires: number };
type Status = { ready: boolean; capacity: Capacity | null };
type Calendar = {
  revision: number;
  access: string;
  slots: { starts: number }[];
  event: { starts: number; cancelled: boolean; ics: string } | null;
};
const endpoint = '/api/v1/discovery';
const local = (time: number) => new Date(time * 1000).toLocaleString(undefined, {
  dateStyle: 'medium', timeStyle: 'short',
});

function useStatus() {
  const [state, set] = useState<Status>();
  useEffect(() => {
    const controller = new AbortController();
    fetch(endpoint, { cache: 'no-store', signal: controller.signal })
      .then(r => r.ok ? r.json() : Promise.reject())
      .then(set).catch(() => { if (!controller.signal.aborted) set({ ready: false, capacity: null }); });
    return () => controller.abort();
  }, []);
  const expiry = state?.capacity?.expires;
  useEffect(() => {
    if (!expiry) return;
    let timer: number;
    function update() {
      const delay = Number(expiry) * 1000 - Date.now();
      if (delay <= 0) set(s => s && { ...s, capacity: null });
      else timer = window.setTimeout(update, Math.min(delay, 86400000));
    }
    update();
    return () => clearTimeout(timer);
  }, [expiry]);
  return state;
}

export function DiscoveryLink() {
  const status = useStatus();
  if (!status?.ready) return null;
  return <a className={styles.link} href="/discovery">Book or manage a discovery call <ArrowRight size={17} /></a>;
}

export function ProjectCapacity() {
  const capacity = useStatus()?.capacity;
  if (!capacity || capacity.expires * 1000 <= Date.now()) return null;
  return <p className={styles.capacity}><CalendarDays size={18} aria-hidden />
    {capacity.openings} project {capacity.openings === 1 ? 'start' : 'starts'} available from{' '}
    {new Date(capacity.start_day + 'T00:00:00').toLocaleDateString(undefined, { dateStyle: 'medium' })}
  </p>;
}

export function Discovery() {
  const status = useStatus();
  const [token, setToken] = useState('');
  const [calendar, setCalendar] = useState<Calendar>();
  const [selected, select] = useState(0);
  const [sent, setSent] = useState(false);
  const [busy, wait] = useState(false);
  const [note, report] = useState('');
  const [cancelling, cancel] = useState(false);
  const event = calendar?.event;
  const active = event && !event.cancelled;

  useEffect(() => {
    const fragment = location.hash;
    if (!fragment.startsWith('#confirm=')) return;
    history.replaceState(history.state, '', location.pathname);
    setToken(fragment.slice(9));
  }, []);

  async function update(action: string, form?: FormData) {
    if (busy) return;
    wait(true);
    report('');
    try {
      const csrf = await fetchClientCsrfToken();
      if (!csrf) throw new Error('Please refresh to start a new session.');
      const response = await fetch(endpoint, {
        method: 'POST', credentials: 'same-origin', cache: 'no-store',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({
          action, token, email: form?.get('email'), _hp_check: form?.get('_hp_check') || '',
          access: calendar?.access, revision: calendar?.revision, starts: selected,
        }),
      });
      const result = await response.json();
      if (response.status === 403) {
        setToken('');
        setCalendar(undefined);
      }
      if (!response.ok) throw new Error(result.error || 'Please try again later.');
      if (action === 'request') setSent(true);
      else {
        setCalendar(result);
        setToken('');
        select(0);
        cancel(false);
      }
    } catch (e) {
      report(e instanceof Error ? e.message : 'Check your connection and try again.');
    } finally { wait(false); }
  }

  return <section className={styles.layout} aria-label="Schedule a call">
    <aside>
      <h2>Call details</h2>
      <p><Clock3 size={18} />30 minutes</p>
      {calendar && <p><CalendarDays size={18} />{Intl.DateTimeFormat().resolvedOptions().timeZone}</p>}
      <p>We’ll use your inquiry email to arrange how to connect.</p>
      <a href="/contact" className={styles.link}>Send a new brief <ArrowRight size={16} /></a>
    </aside>
    <div className={styles.panel}>
      {calendar ? <>
        {event && <div className={styles.event} role="status">
          <h2><CalendarCheck size={23} /> {event.cancelled ? 'Call cancelled' : 'Call confirmed'}</h2>
          <strong>{local(event.starts)}</strong>
          <div className={styles.row}>
            <a href={'data:text/calendar;charset=utf-8,' + encodeURIComponent(event.ics)} download="creatsify-discovery.ics">
              <Download size={16} />{event.cancelled ? 'Cancellation file' : 'Add to calendar'}
            </a>
            {active && !cancelling && <button disabled={busy} onClick={() => cancel(true)}>Cancel call</button>}
          </div>
          {cancelling && <div className={styles.row}>
            <button disabled={busy} onClick={() => cancel(false)}>Keep time</button>
            <button disabled={busy} onClick={() => update('cancel')}>Confirm cancellation</button>
          </div>}
        </div>}
        {!cancelling && <>
          <div className={styles.row}>
            <h2>{active ? 'Change time' : 'Choose a time'}</h2>
            <button disabled={busy} onClick={() => update('view')}><RefreshCw size={15} />Refresh</button>
          </div>
          {calendar.slots.length ? <>
            <div className={styles.slots}>{calendar.slots.map(({ starts }) =>
              <button key={starts} disabled={busy} aria-pressed={selected === starts} onClick={() => select(starts)}>
                {local(starts)}
              </button>)}</div>
            <button className={styles.primary} disabled={!selected || busy} onClick={() => update(active ? 'move' : 'book')}>
              {active ? 'Confirm new time' : 'Confirm booking'} <ArrowRight size={17} />
            </button>
          </> : <p>No times available for this inquiry. Please contact the studio.</p>}
        </>}
        <p>To return later, request a new link at <a href="/discovery">this page</a>.</p>
      </> : token ? <>
        <h2>Verify your email</h2>
        <p>Confirm to see available times and manage your call.</p>
        <button className={styles.primary} disabled={busy} onClick={() => update('confirm')}>Open calendar <ArrowRight size={17} /></button>
      </> : !status ? <p>Checking availability…</p> : !status.ready ? <>
        <h2>Scheduling paused</h2>
        <p>For new calls or booking changes, please <a href="/contact">contact the studio</a>.</p>
      </> : sent ? <>
        <h2>Check your email</h2>
        <p>If your address matches an open inquiry or booking, you’ll receive a link valid for 15 minutes.</p>
        <button onClick={() => setSent(false)}>Try another address</button>
      </> : <form onSubmit={e => { e.preventDefault(); update('request', new FormData(e.currentTarget)); }}>
        <h2>Find your inquiry</h2>
        <p>Use the email from your brief to book or manage a call.</p>
        <input hidden tabIndex={-1} name="_hp_check" autoComplete="off" />
        <label>Email address<input required type="email" name="email" autoComplete="email" maxLength={150} /></label>
        <button className={styles.primary} disabled={busy}>Email a private link <ArrowRight size={17} /></button>
      </form>}
      {note && <p role="alert">{note}</p>}
    </div>
  </section>;
}
