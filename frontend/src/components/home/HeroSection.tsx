'use client';

import { HeroRibbon } from './HeroRibbon';
import { useState } from 'react';
import { ArrowDown, ArrowUpRight, Rotate3D, Star } from 'lucide-react';
import { Fluffy } from '@/components/ui/Fluffy';
import { Magnetic } from '@/components/ui/Magnetic';

export function HeroSection({ avgRating, totalReviews }: {avgRating: string; totalReviews: number}) {
  const [greeting, setGreeting] = useState(0);
  const greet = () => setGreeting(n => n + 1);

  return (
    <section className="studio-hero" id="hero" aria-labelledby="agency-title">
      <HeroRibbon />
      <div className="studio-width hero-grid">
        <div className="hero-copy">
          <h1 id="agency-title">
            <span className="title-line">Websites &amp; apps</span>{' '}
            <span className="title-line">that turn clicks</span>{' '}
            <span className="title-line">into customers.</span>
          </h1>
          <p>
            We’re Creatsify. We build online stores and mobile apps, design brands
            and bring you leads with SEO and paid ads.
          </p>
          <div className="hero-actions">
            <Magnetic>
              <a className="hero-primary" href="#services" onMouseEnter={greet} onFocus={greet}>
                Explore services <ArrowDown size={18} />
              </a>
            </Magnetic>
            <Magnetic strength={0.15}>
              <a href="#work">See our work <ArrowUpRight size={17} /></a>
            </Magnetic>
          </div>
          <div className="hero-details">
            {totalReviews > 0 && <a className="hero-rating" href="#reviews">
              <span aria-hidden>{Array.from({length:5}, (_, n) => <Star key={n} size={15} fill="currentColor" />)}</span>
              <strong>{avgRating}/5</strong> from {totalReviews} client reviews
            </a>}
            <a className="guide-link" href="#plan">Plan with Fluffy <ArrowUpRight size={15} /></a>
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
          <span className="fluffy-hint"><Rotate3D size={17} /> Drag to spin · Tap to play</span>
        </div>
      </div>
    </section>
  );
}
