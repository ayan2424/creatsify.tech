'use client';

import { measurementChoice, track } from '@/lib/traffic';
import { useEffect, useRef, useState } from 'react';
import { Download, Send, ChevronRight } from 'lucide-react';
import { fetchClientCsrfToken } from '@/lib/api';
import { useIntakeGuard } from './ui/IntakeGuard';
import { DiscoveryLink } from './Discovery';
import type { PackageItem } from '@/types/creatsify';
import styles from './ScopeEstimator.module.css';

type Catalogue = {
  packages: PackageItem[];
  extras: Record<string, { label: string; price: number; days: number }>;
};
type Estimate = {
  issued: string; expires: string; revision: string; total: string; exclusions: string; delivery: string;
  features: string[]; lines: { label: string; amount: string }[];
};
type Props = { selection?: { id: number }; draft?: string; timing?: string; compact?: boolean };

async function post(url: string, body: object, signal?: AbortSignal) {
  const csrf = await fetchClientCsrfToken();
  if (!csrf) throw new Error();
  return fetch(url, {
    method: 'POST', cache: 'no-store', signal: signal ? AbortSignal.any([signal, AbortSignal.timeout(12000)]) : AbortSignal.timeout(30000),
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
    body: JSON.stringify({ _csrf_token: csrf, ...body }),
  });
}

export default function ScopeEstimator({ selection, draft = '', timing = '', compact }: Props) {
  const started = useRef(false);
  function start() {
    if (started.current || measurementChoice() !== 'yes') return;
    started.current = true;
    track('estimate_started');
  }
  const [catalogue, setCatalogue] = useState<Catalogue>();
  const [id, setId] = useState(selection?.id ?? 0);
  const [extras, setExtras] = useState<string[]>(selection || compact ? [] : ['web','brand']);
  const [scope, setScope] = useState(draft);
  const [timeline, setTimeline] = useState(timing);
  const [estimate, setEstimate] = useState<Estimate>();
  const [error, setError] = useState('');
  const [attempt, refresh] = useState(0);
  const [contact, setContact] = useState(false);
  const [sent, setSent] = useState(false);
  const [busy, setBusy] = useState('');
  const guard = useIntakeGuard();
  const empty = !id && !extras.length;

  useEffect(() => {
    if (selection) {
      setId(Number(selection.id));
      setExtras([]);
      setSent(false);
      setError('');
    }
  }, [selection]);

  useEffect(() => {
    const controller = new AbortController();
    const { signal } = controller;
    async function load() {
      try {
        const res = await fetch('/api/v1/packages', { cache:'no-store', signal:AbortSignal.any([signal, AbortSignal.timeout(12000)]) });
        if (!res.ok) throw new Error();
        const result = await res.json();
        if (!result.extras || !Array.isArray(result.packages)) throw new Error();
        if (!signal.aborted) setCatalogue(result);
      } catch {
        if (!signal.aborted) setError('Could not load the current services. Check your connection.');
      }
    }
    load();
    return () => controller.abort();
  }, [attempt]);

  useEffect(() => {
    setEstimate(undefined);
    setError('');
    if (!catalogue || empty) return;
    const controller = new AbortController();
    const { signal } = controller;
    async function preview() {
      try {
        const res = await post('/api/v1/estimate', { estimate:{ package:id, extras }, _hp_check:'' }, signal);
        const data = await res.json();
        if (signal.aborted) return;
        if (res.ok && data.estimate) setEstimate(data.estimate);
        else setError(data.error || 'Could not verify these rates.');
      } catch {
        if (!signal.aborted) setError('Check your connection and retry. Your selections are still here.');
      }
    }
    const timer = setTimeout(preview, 180);
    return () => { clearTimeout(timer); controller.abort(); };
  }, [catalogue, id, extras, empty]);

  async function finish(form: HTMLFormElement, pdf: boolean) {
    if (!estimate || busy || (!pdf && guard.blocked)) return;
    start();
    setBusy(pdf ? 'pdf' : 'send');
    setError('');
    const fields = new FormData(form);
    try {
      const res = await post(pdf ? '/api/v1/estimate' : '/api/contact', {
        ...(!pdf ? { ...guard.fields(), name:fields.get('name'), email:fields.get('email') } : {}),
        _hp_check:fields.get('_hp_check') ?? '', message:scope, timeline, pdf,
        estimate: { package:id, extras, issued:estimate.issued, revision:estimate.revision },
      });
      if (!res.ok) {
        const data = await res.json();
        if (res.status === 409) setEstimate(undefined);
        setError(data.error || 'Please try again.');
        return;
      }
      if (pdf) {
        const blob = await res.blob();
        if (blob.type !== 'application/pdf') throw new Error();
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'Creatsify-estimate-' + estimate.issued + '.pdf';
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(link.href), 60000);
      } else {
        if (!(await res.json()).success) throw new Error();
        guard.accepted();
        setSent(true);
        setContact(false);
      }
    } catch {
      setError('Your brief is still here. Check your connection and retry.');
    } finally {
      if (!pdf) guard.reset();
      setBusy('');
    }
  }

  return (
    <form className={styles.panel} data-compact={compact} aria-label="Project estimate"
      onSubmit={e => { e.preventDefault(); if (contact) finish(e.currentTarget, false); }}>
      <input name="_hp_check" autoComplete="off" hidden tabIndex={-1} />
      <fieldset disabled={!!busy} className={styles.scope} onChange={() => { start(); setSent(false); }}>
        <h3>Project scope</h3>
        <label className={styles.field}>Starting package
          <select value={id} onChange={e => setId(Number(e.target.value))}>
            <option value={0}>Build from individual services</option>
            {catalogue && id > 0 && !catalogue.packages.some(p => Number(p.id) === id) &&
              <option value={id} disabled>Package unavailable</option>}
            {catalogue?.packages.map(p => <option key={p.id} value={p.id}>
              {p.title} · {p.price_label} / {p.billing_cycle}
            </option>)}
          </select>
        </label>
        <fieldset className={styles.options}>
          <legend>{id ? 'One-time add-ons' : 'Individual services'}</legend>
          <p>Save 15% on two or more individual services. Package rates stay the same.</p>
          {Object.entries(catalogue?.extras ?? {}).map(([key, item]) =>
            <label key={key}>
              <input type="checkbox" checked={extras.includes(key)}
                onChange={e => setExtras(e.target.checked ? [...extras,key] : extras.filter(k => k !== key))} />
              <span>{item.label}</span><b>+${item.price}</b>
            </label>)}
        </fieldset>
        <label className={styles.field}>What should we build?{!contact && ' (optional)'}
          <textarea maxLength={1200} rows={3} placeholder="Describe your goals and must-have features"
            required={contact} value={scope} onChange={e => setScope(e.target.value)} />
        </label>
        <label className={styles.field}>Preferred delivery window (optional)
          <input maxLength={80} placeholder="For example, early September" value={timeline}
            onChange={e => setTimeline(e.target.value)} />
        </label>
      </fieldset>
      <div className={styles.summary}>
        <div aria-live="polite">
          {estimate ? <>
            <span>Estimated cost · USD</span>
            <strong id={compact ? undefined : 'seTotalPrice'}>{estimate.total}</strong>
            {estimate.lines.map((line,i) => <div key={i} className={styles.line}>
              <span>{line.label}</span><b>{line.amount}</b>
            </div>)}
            {!!estimate.features.length && <details>
              <summary>Included in the package</summary>
              <ul>{estimate.features.map((f,i) => <li key={i}>{f}</li>)}</ul>
            </details>}
            <b>{estimate.delivery}</b>
            <p>Issued {estimate.issued} · Expires {estimate.expires} at 00:00 UTC</p>
            <p>{estimate.exclusions} The team confirms scope, dates and the final quote.</p>
          </> : !error && <p>{empty ? 'Choose a service or package to see your estimate.' : 'Checking current rates…'}</p>}
        </div>
        {estimate && <button type="button" className="om-btn-gold" disabled={!!busy}
          onClick={e => finish(e.currentTarget.form!, true)}>
          <Download size={16} />{busy === 'pdf' ? 'Preparing PDF…' : 'Download PDF'}
        </button>}
        {sent ? <p role="status">Brief received. The team will review your estimate. <DiscoveryLink /></p> :
          !contact ? estimate && <button className={styles.review} type="button" disabled={!!busy} onClick={() => { start(); setContact(true); }}>
            Request a quote <ChevronRight size={16}/>
          </button> : <fieldset disabled={!!busy} className={styles.scope}>
            <label className={styles.field}>Your name
              <input name="name" autoComplete="name" maxLength={120} required />
            </label>
            <label className={styles.field}>Your email
              <input type="email" name="email" autoComplete="email" maxLength={150} required />
            </label>
            <button type="submit" className={styles.review} disabled={!estimate || guard.blocked}>
              <Send size={16}/>{busy === 'send' ? 'Sending…' : 'Send your brief'}
            </button>
          </fieldset>}
        <div hidden={!contact}>{guard.widget}</div>
        {error && <div role="alert"><p>{error}</p>
          {!estimate && <button type="button" className={styles.review} onClick={() => { setError(''); refresh(a=>a+1); }}>Refresh rates</button>}
          <a className="underline" href="/contact">Contact the team</a>
        </div>}
      </div>
    </form>
  );
}
