'use client';

import { useState } from 'react';
import Link from 'next/link';
import { ArrowRight, Check, Clock3 } from 'lucide-react';
import { usd, type IdentityPilot } from '@/lib/identityPilot';
import styles from './IdentityPack.module.css';

export function IdentityPack({ offer }: { offer: IdentityPilot }) {
  const [choice, setChoice] = useState(0);
  const option = offer.options[choice];
  function toggle(key: string) {
    const next = new Set(option.selected);
    if (next.has(key)) next.delete(key);
    else next.add(key);
    const index = offer.options.findIndex(item =>
      item.selected.length === next.size && item.selected.every(value => next.has(value)));
    if (index >= 0) setChoice(index);
  }

  return (
    <section id="identity-pack" className={'studio-width ' + styles.pack} aria-labelledby="identity-title">
      <div>
        <p className="service-index">Fixed scope · {usd(offer.price)}</p>
        <h2 id="identity-title" className="om-sec-heading">{offer.title}</h2>
        <p className={styles.time}><Clock3 size={17} aria-hidden /> {offer.delivery} for the base pack</p>
        <ul>
          {offer.features.map((feature, index) => (
            <li key={index}><Check size={17} aria-hidden /> {feature}</li>
          ))}
        </ul>
      </div>
      <div className={styles.options}>
        <fieldset>
          <legend>Optional add-ons</legend>
          {Object.entries(offer.extras).map(([key, item]) => (
            <label key={key}>
              <input type="checkbox" checked={option.selected.includes(key)} onChange={() => toggle(key)} />
              <span>{item.label}</span>
              <span>+ {usd(item.price)}</span>
            </label>
          ))}
        </fieldset>
        <dl aria-live="polite" aria-atomic="true">
          <div><dt>Pack total</dt><dd>{usd(option.total)}</dd></div>
          <div><dt>Deposit after approval ({offer.rate}%)</dt><dd>{usd(option.deposit)}</dd></div>
          <div><dt>Remaining balance</dt><dd>{usd(option.total - option.deposit)}</dd></div>
        </dl>
        <h3>Cancellation terms</h3>
        <p>{offer.terms}</p>
        <p>We’ll confirm scope and timing before invoicing the deposit. No payment today.</p>
        <Link prefetch={false} href={'/contact?pilot=' + offer.revision + '-' + choice} className="btn-brand">
          Request a review <ArrowRight size={17} aria-hidden />
        </Link>
      </div>
    </section>
  );
}
