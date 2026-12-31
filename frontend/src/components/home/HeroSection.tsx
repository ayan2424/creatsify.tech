'use client';

import { useHomeBlock, useHomeLink } from './LayoutContext';

import { HeroRibbon } from './HeroRibbon';
import { useState } from 'react';
import { ArrowDown, ArrowUpRight, Rotate3D, Star } from 'lucide-react';
import { Fluffy } from '@/components/ui/Fluffy';
import { Magnetic } from '@/components/ui/Magnetic';

export function HeroSection({ avgRating, totalReviews, onService }: {
  avgRating: string;
  totalReviews: number;
  onService: (service: string) => void;
}) {
  const copy = useHomeBlock('hero');
  const href = useHomeLink();
  const [greeting, setGreeting] = useState(0);
  const greet = () => setGreeting(n => n + 1);

  return (
    <section className="studio-hero" id="hero" aria-labelledby="agency-title">
      <HeroRibbon />
      <div className="studio-width hero-grid">
        <div className="hero-copy">
          <h1 id="agency-title">
            {copy?.title ? <span>{copy.title}</span> : <>
            <span className="title-line">Websites &amp; apps</span>{' '}
            <span className="title-line">for the way</span>{' '}
            <span className="title-line">you do business.</span>
            </>}
          </h1>
          <p>
            {copy?.subtitle || 'Creatsify designs brands and builds online stores, mobile apps and SaaS. We stay with you after launch for SEO and paid campaigns.'}
          </p>
          <div className="hero-actions">
            <Magnetic>
              <a className="hero-primary" href={href('services', '/services')} onMouseEnter={greet} onFocus={greet}>
                Explore services <ArrowDown size={18} />
              </a>
            </Magnetic>
            <Magnetic strength={0.15}>
              <a href={href('work', '/portfolio')}>See our work <ArrowUpRight size={17} /></a>
            </Magnetic>
          </div>
          <div className="hero-details">
            {totalReviews > 0 && <a className="hero-rating" href={href('reviews', '/reviews')}>
              <span aria-hidden>{Array.from({length:5}, (_, n) => <Star key={n} size={15} fill="currentColor" />)}</span>
              <strong>{avgRating}/5</strong> from {totalReviews} client reviews
            </a>}
            <a className="guide-link" href={href('plan', '/contact')}>Plan with Fluffy <ArrowUpRight size={15} /></a>
          </div>
        </div>
        <div className="fluffy-stage">
          <svg className="sky-trail" viewBox="0 0 600 600" aria-hidden>
            <defs>
              <path id="glint" d="M0-12Q1-1 10 0Q1 1 0 12Q-1 1-10 0Q-1-1 0-12" />
            </defs>
            <g fill="#54cfff">
              <use href="#glint" x="94" y="169" />
              <use href="#glint" x="515" y="398" />
              <use href="#glint" transform="translate(492 84) scale(.65)" />
              <circle cx="556" cy="247" r="3" /><circle cx="74" cy="372" r="2" />
              <circle cx="150" cy="79" r="1.6" /><circle cx="458" cy="503" r="2" />
            </g>
          </svg>
          <Fluffy placement="hero" cue={greeting} />
          <a href={href('services', '/services')} className="paw-link paw-web" onClick={() => onService('web')}
            aria-label="Explore websites and SaaS">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <rect x="2" y="4" width="20" height="16" rx="3" />
              <path d="M3 9h18M6 6.5h.1M9 6.5h.1M10 12l-2.5 2.5L10 17m4-5 2.5 2.5L14 17" />
            </svg>
            Web &amp; SaaS
          </a>
          <a href={href('services', '/services')} className="paw-link paw-mobile" onClick={() => onService('mobile')}
            aria-label="Explore mobile apps">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <rect x="5.5" y="2" width="13" height="20" rx="3" />
              <path d="M10 4h4m-3 15h2" />
            </svg>
            Mobile apps
          </a>
          <span className="fluffy-hint"><Rotate3D size={17} /> Drag to spin · Tap to play</span>
        </div>
      </div>
    </section>
  );
}
