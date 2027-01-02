'use client';

import { useState } from 'react';
import { Play, RotateCcw, X } from 'lucide-react';
import styles from './CourierDemo.module.css';

export function CourierDemo({ slug }: { slug: string }) {
  const [page, show] = useState('');
  const [state, setState] = useState<'idle' | 'loading' | 'failed'>('idle');
  const [session, reset] = useState(0);
  if (!['cheetah-enterprise','cheetah-lite'].includes(slug)) return null;
  const full = slug === 'cheetah-enterprise';
  async function open() {
    setState('loading');
    try {
      const { sample } = await import('./courierSample');
      show(sample(full));
      setState('idle');
    } catch {
      setState('failed');
    }
  }
  return <section id="demo" className={styles.demo} aria-label="Courier workflow demo">
    <div className={styles.head}>
      <div>
        <h2>{full ? 'From warehouse to doorstep' : 'From dispatch to doorstep'}</h2>
        <p>Interactive example · Sample parcels only</p>
      </div>
      {page ? <div className={styles.actions}>
        <button className="btn-ghost" onClick={()=>reset(session+1)}><RotateCcw size={16}/> Reset</button>
        <button className="btn-ghost" onClick={()=>show('')}><X size={16}/> Close</button>
      </div> : <button className="btn-brand" disabled={state==='loading'} onClick={open}>
        <Play size={16}/> {state==='loading' ? 'Opening…' : state==='failed' ? 'Retry demo' : 'Try a delivery'}
      </button>}
    </div>
    {state==='failed' && <p role="alert">The demo couldn’t load. Check your connection and try again.</p>}
    {page && <iframe key={session} title="Practice a delivery" sandbox="allow-scripts"
      referrerPolicy="no-referrer" srcDoc={page} />}
    <details><summary>Read the steps instead</summary>
      <p>{full && 'Pick the order from its warehouse bin. '}Assign a courier, dispatch the parcel, then confirm delivery. Reset to practise again. No payments or notifications are sent.</p>
    </details>
  </section>;
}
