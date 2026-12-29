'use client';

import { useHomeBlock } from './LayoutContext';

import { useState } from 'react';
import { resolveAvatarUrl } from '@/lib/utils';
import Link from 'next/link';
import { ArrowLeft, ArrowRight, Star } from 'lucide-react';
import type { ReviewItem, ReviewStats } from '@/types/creatsify';

export function ClientStories({ reviews, stats }: { reviews: ReviewItem[]; stats: ReviewStats }) {
  const copy = useHomeBlock('reviews');
  const [index, setIndex] = useState(0);
  if (!reviews.length) return null;
  const review = reviews[index] || reviews[0];
  const move = (by: number) => setIndex(i => (i + reviews.length + by) % reviews.length);
  return (
    <section id="reviews" aria-labelledby="client-heading">
      <div className="wrap client-stories">
        <div>
          <h2 id="client-heading" className="om-sec-heading">{copy?.title || 'Client reviews'}</h2>
          <Link href="/reviews" className="text-link"><Star size={17} fill="currentColor" /> {stats.avg_rating}/5 from {stats.total} reviews <ArrowRight size={17} /></Link>
        </div>
        <div>
          <figure key={review.id} aria-live="polite" aria-atomic="true">
            <blockquote>“{review.review_text}”</blockquote>
            <figcaption className="flex items-center gap-4">
              <img src={review.photo_path || resolveAvatarUrl(review.id)} width="64" height="64" className="rounded-full" alt="" loading="lazy" />
              <span><strong>{review.client_name}</strong>{[review.client_role,review.company_name].filter(Boolean).join(' · ')}{!review.photo_path && <small className="block mt-1">AI-illustrated avatar</small>}</span>
            </figcaption>
          </figure>
          {reviews.length > 1 && <div className="story-controls">
            <button type="button" onClick={() => move(-1)} aria-label="Previous review"><ArrowLeft size={19}/></button>
            <span>{index + 1} / {reviews.length}</span>
            <button type="button" onClick={() => move(1)} aria-label="Next review"><ArrowRight size={19}/></button>
          </div>}
        </div>
      </div>
    </section>
  );
}
