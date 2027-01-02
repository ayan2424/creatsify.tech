'use client';
import { useEffect, useMemo, useState } from 'react';
import { ArrowLeft, Send } from 'lucide-react';
import styles from './FluffyBrief.module.css';
import dynamic from 'next/dynamic';
const ScopeEstimator = dynamic(() => import('./ScopeEstimator'));

type Package = { id: number; title: string; category_track: string; price: string; billing_unit: string };
const tracks = [
  ['dev', 'Web & apps'],
  ['design', 'Brand & design'],
  ['growth', 'SEO & marketing'],
];
async function catalog(): Promise<Package[]> {
  const res = await fetch('/api/v1/packages', { cache: 'no-store', signal: AbortSignal.timeout(6000) });
  if (!res.ok) throw new Error();
  const { packages } = await res.json();
  return packages.filter((p: Package) => p.title && p.price?.trim());
}
function estimate(p: Package) {
  return p.title + ' · ' + p.price + (p.billing_unit ? ' / ' + p.billing_unit.replace(/^\//, '') : '');
}
type Props = { back: () => void; send: (value: string) => void; busy: boolean };
export function FluffyBrief({ back, send, busy }: Props) {
  const [list, set] = useState<Package[]>([]),
    [loading, wait] = useState(true),
    [notice, warn] = useState('');
  const [track, select] = useState('dev'),
    [id, pick] = useState(''),
    [ur, language] = useState(false);
  const [goal, describe] = useState(''),
    [audience, target] = useState(''),
    [timing, plan] = useState('');
  const selection = useMemo(() => ({ id:Number(id) }), [id]);
  const [building, build] = useState(false);
  const [review, edit] = useState('');
  useEffect(() => {
    let here = true;
    catalog()
      .then((v) => {
        if (here) set(v);
      })
      .catch(() => {
        if (here) set([]);
      })
      .finally(() => {
        if (here) wait(false);
      });
    return () => {
      here = false;
    };
  }, []);
  const offers = list.filter((p) => p.category_track === track);
  const offer = offers.find((p) => String(p.id) === id);
  const line = offer ? estimate(offer) : 'Please recommend a package';
  const title = tracks.find((t) => t[0] === track)?.[1];
  const draft = [
    title,
    goal.trim(),
    audience.trim() && 'Audience · ' + audience.trim(),
    timing.trim() && 'Preferred timing · ' + timing.trim(),
  ]
    .filter(Boolean)
    .join('\n');
  async function submit() {
    if (!review.trim() || loading || busy) return;
    wait(true);
    warn('');
    try {
      if (offer) {
        const latest = await catalog(),
          fresh = latest.find((p) => String(p.id) === id && p.category_track === track);
        if (!fresh || estimate(fresh) !== line) {
          set(latest);
          if (!fresh) pick('');
          warn(
            ur
              ? 'Package badal gaya hai. Dobara check karein.'
              : 'The package changed. Review the updated estimate before sharing.',
          );
          return;
        }
      }
      send(
        (ur ? 'Insaan se baat karni hai.' : 'Please connect me with a human.') +
          '\n' +
          review.trim() +
          '\nPackage preference · ' +
          line,
      );
    } catch {
      warn('Could not verify the package. Retry or continue without a package.');
    } finally {
      wait(false);
    }
  }
  if (building) return (
    <div className="min-h-0 overflow-auto overscroll-contain" data-lenis-prevent>
      <button className="flex items-center gap-2 px-4 py-3 cursor-pointer" onClick={() => build(false)}>
        <ArrowLeft size={15}/>{ur ? 'Wapas' : 'Back to brief'}
      </button>
      <ScopeEstimator compact selection={selection} draft={review} timing={timing} />
    </div>
  );
  return (
    <div className={styles.body} data-lenis-prevent>
      <div className={styles.row}>
        <button type="button" onClick={back}>
          <ArrowLeft size={15} /> Chat
        </button>
        <button type="button" onClick={() => language(!ur)}>
          {ur ? 'English' : 'Roman Urdu'}
        </button>
      </div>
      <h3>
        {review
          ? ur
            ? 'Brief check karein'
            : 'Review your brief'
          : ur
            ? 'Apna project batayein'
            : 'Plan your project'}
      </h3>
      {review ? (
        <>
          <label>
            {ur ? 'Brief badlein' : 'Edit brief'}
            <textarea rows={5} maxLength={600} value={review} onChange={(e) => edit(e.target.value || ' ')} />
          </label>
          <strong>{line}</strong>
          <small>{ur ? 'Final quote team degi.' : 'The team will confirm scope, price and timing.'}</small>
          <button type="button" onClick={() => build(true)} disabled={!review.trim()}>
            {ur ? 'Extras aur PDF estimate' : 'Add services & get a PDF estimate'}
          </button>
          {notice && <p role="alert">{notice}</p>}
          <button className={styles.primary} disabled={busy || loading || !review.trim()} onClick={submit}>
            <Send size={15} />
            {ur ? 'Team ko bhejein' : 'Share with a person'}
          </button>
          <button
            onClick={() => {
              edit('');
              warn('');
            }}
          >
            {ur ? 'Wapas' : 'Change package'}
          </button>
        </>
      ) : (
        <>
          <label>
            {ur ? 'Service' : 'Service area'}
            <select
              value={track}
              onChange={(e) => {
                select(e.target.value);
                pick('');
              }}
            >
              {tracks.map(([k, v]) => (
                <option key={k} value={k}>
                  {v}
                </option>
              ))}
            </select>
          </label>
          <label>
            {ur ? 'Package aur qeemat' : 'Published estimate'}
            <select value={id} onChange={(e) => pick(e.target.value)}>
              <option value="">
                {loading ? 'Loading…' : offers.length ? 'Ask the team to recommend' : 'Request a quote'}
              </option>
              {offers.map((p) => (
                <option value={p.id} key={p.id}>
                  {estimate(p)}
                </option>
              ))}
            </select>
          </label>
          {offer && <small>{line}</small>}
          <label>
            {ur ? 'Kya banana hai?' : 'What do you need?'}
            <textarea maxLength={300} rows={2} value={goal} onChange={(e) => describe(e.target.value)} />
          </label>
          <label>
            {ur ? 'Kis ke liye?' : 'Audience (optional)'}
            <input maxLength={100} value={audience} onChange={(e) => target(e.target.value)} />
          </label>
          <label>
            {ur ? 'Kab tak?' : 'Preferred timing (optional)'}
            <input maxLength={60} value={timing} onChange={(e) => plan(e.target.value)} />
          </label>
          <button className={styles.primary} disabled={!goal.trim()} onClick={() => edit(draft)}>
            {ur ? 'Brief dekhein' : 'Review brief'}
          </button>
        </>
      )}
    </div>
  );
}
