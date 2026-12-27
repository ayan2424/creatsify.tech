'use client';

import { useState } from 'react';
import { ArrowDown, ArrowUpRight, Rotate3D, Star } from 'lucide-react';
import { Fluffy } from '@/components/ui/Fluffy';
import { Magnetic } from '@/components/ui/Magnetic';

export function HeroSection({ avgRating, totalReviews }: {avgRating: string; totalReviews: number}) {
  const [greeting, setGreeting] = useState(0);
  const greet = () => setGreeting(n => n + 1);

  return (
    <section className="studio-hero" id="hero" aria-labelledby="agency-title">
      <div className="studio-width hero-grid">
        <div className="hero-copy">
          <div className="studio-signature"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="m13 0 2 8 8-2-6 6 6 6-8-2-2 8-3-8-9 2 7-6-7-6 9 2Z"/></svg> Creatsify Digital Studio</div>
          <h1 id="agency-title">Websites, apps<br />&amp; brands that<br /><span>grow with you.</span></h1>
          <p>One studio for brand identity, product design and development, from first sketch to launch.</p>
          <div className="hero-actions">
            <Magnetic>
              <a className="hero-primary" href="#contact" onMouseEnter={greet} onFocus={greet}>
                Start a project <ArrowUpRight size={19} />
              </a>
            </Magnetic>
            <Magnetic strength={0.15}>
              <a href="#work">See our work <ArrowDown size={17} /></a>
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
              <linearGradient id="stream" x1="0" x2="1" y1=".8" y2=".2">
                <stop stopColor="#2563eb" stopOpacity="0" />
                <stop offset=".45" stopColor="#427dff" stopOpacity=".58" />
                <stop offset="1" stopColor="#14dfff" stopOpacity=".16" />
              </linearGradient>
              <path id="glint" d="M0-12Q1-1 10 0Q1 1 0 12Q-1 1-10 0Q-1-1 0-12" />
            </defs>
            <g fill="none" stroke="url(#stream)">
              <ellipse cx="305" cy="304" rx="316" ry="116" transform="rotate(-29 305 304)" strokeDasharray="4 8" />
              <path d="M38 438Q100 518 340 392T566 155" />
            </g>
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
