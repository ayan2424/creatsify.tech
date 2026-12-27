'use client';

import { ServiceFilter } from '@/components/ui/ServiceFilter';

import { PageFluffy } from '@/components/ui/PageFluffy';
import React, { useState } from 'react';
import { CheckCircle2, Loader2, Send, Star } from 'lucide-react';
import type { ReviewItem, ReviewStats } from '@/types/creatsify';
import { fetchClientCsrfToken } from '@/lib/api';
import { resolveAvatarUrl } from '@/lib/utils';

interface ReviewsClientProps {
  initialReviews: ReviewItem[];
  categories: string[];
  stats: ReviewStats;
}

export function ReviewsClient({ initialReviews, categories, stats }: ReviewsClientProps) {
  const [activeCat, setActiveCat] = useState<string>('all');
  const [reviews, setReviews] = useState<ReviewItem[]>(initialReviews);

  // Review submission state
  const [clientName, setClientName] = useState('');
  const [clientEmail, setClientEmail] = useState('');
  const [clientRole, setClientRole] = useState('');
  const [companyName, setCompanyName] = useState('');
  const [serviceCategory, setServiceCategory] = useState(categories[0] || 'Web Development');
  const [rating, setRating] = useState<number>(5);
  const [reviewTitle, setReviewTitle] = useState('');
  const [reviewText, setReviewText] = useState('');
  const [outcomeMetric, setOutcomeMetric] = useState('');
  const [honeypot, setHoneypot] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [feedback, setFeedback] = useState<{ type: 'success' | 'error'; text: string } | null>(null);

  const visibleReviews =
    activeCat === 'all'
      ? reviews
      : reviews.filter((r) => r.service_category === activeCat);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (submitting) return;
    setSubmitting(true);
    setFeedback(null);

    try {
      const csrf = await fetchClientCsrfToken();
      const res = await fetch('/api/v1/reviews', {
        method: 'POST',
        credentials: 'include',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-Token': csrf,
        },
        body: JSON.stringify({
          _csrf_token: csrf,
          _hp_check: honeypot,
          client_name: clientName,
          client_email: clientEmail,
          client_role: clientRole,
          company_name: companyName,
          service_category: serviceCategory,
          rating,
          review_title: reviewTitle,
          review_text: reviewText,
          outcome_metric: outcomeMetric,
        }),
      });
      const json = await res.json();
      if (res.ok && json?.success) {
        setFeedback({ type: 'success', text: json.message });
        if (json.status === 'approved') {
          setReviews((prev) => [
            {
              id: json.id || Date.now(),
              client_name: clientName,
              client_role: clientRole || 'Verified Client',
              company_name: companyName,
              service_category: serviceCategory,
              rating,
              review_title: reviewTitle,
              review_text: reviewText,
              outcome_metric: outcomeMetric,
            },
            ...prev,
          ]);
        }
        setClientName('');
        setClientEmail('');
        setClientRole('');
        setCompanyName('');
        setReviewTitle('');
        setReviewText('');
        setOutcomeMetric('');
      } else {
        setFeedback({
          type: 'error',
          text: json?.error || 'Could not submit review. Please check all required fields.',
        });
      }
    } catch {
      setFeedback({
        type: 'error',
        text: 'Network error submitting review. Please try again shortly.',
      });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="studio-width studio-page">
      <div className="scene-header">
        <div>
          <h1>Client reviews</h1>
          <p className="mt-4 sm:text-lg">What changed for clients after launch, in their own words.</p>
          <div className="review-summary">
            <a href="#submit-review" className="btn-brand">Write a review</a>
            {!!stats.total && (
              <details>
                <summary>{stats.avg_rating} / 5 from {stats.total} {stats.total === 1 ? 'review' : 'reviews'}</summary>
                {[5, 4, 3, 2, 1].map(star => {
                  const dist = stats.distribution?.[star] || { count: 0, percent: 0 };
                  return (
                    <div key={star}>
                      <span>{star} ★</span>
                      <meter value={dist.percent} max="100" aria-label={`${star} star reviews`} />
                      <span>{dist.count}</span>
                    </div>
                  );
                })}
              </details>
            )}
          </div>
        </div>
        <PageFluffy scene="reviews" />
      </div>

      <ServiceFilter scope="review" label="Filter reviews by service"
        options={[['all', 'All services'], ...categories.map((cat): [string, string] => [cat, cat])]}
        value={activeCat} onChange={setActiveCat} />
      <p role="status" className="my-5 text-sm text-[var(--muted)]">
        {visibleReviews.length} {visibleReviews.length === 1 ? 'review' : 'reviews'} · AI-illustrated avatars
      </p>
      <div id="reviews-grid">
        {visibleReviews.map(rev => (
          <article key={rev.id}>
            <div className="review-byline">
              <img src={resolveAvatarUrl(rev.id)} width={54} height={54} loading="lazy" alt="" />
              <div>
                <strong>{rev.client_name}</strong>
                <p>{[rev.client_role, rev.company_name].filter(Boolean).join(' · ')}</p>
              </div>
              <span aria-label={`${rev.rating} out of 5 stars`} role="img">
                <Star size={16} fill="currentColor" /> {rev.rating}/5
              </span>
            </div>
            {rev.review_title && <h2>{rev.review_title}</h2>}
            <blockquote>{rev.review_text}</blockquote>
            {rev.outcome_metric && <p className="review-result">{rev.outcome_metric}</p>}
          </article>
        ))}
      </div>
      {!visibleReviews.length && <p>No reviews yet for this selection.</p>}

      {/* Submit Review Form */}
      <section
        id="submit-review"
        className="mx-auto mt-16 max-w-3xl scroll-mt-24 border-t border-[var(--line-strong)] pt-10"
      >
        <h2 className="font-display text-2xl font-bold text-[var(--text)]">
          Write a review
        </h2>
        <p className="mt-2 text-sm text-[var(--muted)]">
          Tell us what we worked on together and how it turned out.
        </p>

        {feedback && (
          <div
            role="status"
            className={`mt-5 flex items-start gap-2.5 rounded-xl border p-4 text-sm ${
              feedback.type === 'success'
                ? 'border-emerald-500/35 bg-emerald-500/10 text-emerald-500'
                : 'border-rose-500/35 bg-rose-500/10 text-rose-400'
            }`}
          >
            {feedback.type === 'success' && <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0" />}
            <span>{feedback.text}</span>
          </div>
        )}

        <form onSubmit={handleSubmit} className="mt-6 space-y-4">
          <input
            type="text"
            name="_hp_check"
            value={honeypot}
            onChange={(e) => setHoneypot(e.target.value)}
            className="hidden"
            tabIndex={-1}
            autoComplete="off"
          />

          {/* Interactive Star Picker */}
          <div>
            <span className="block text-xs font-semibold text-[var(--text)]">Your rating</span>
            <div className="mt-2 flex flex-wrap items-center">
              {[1, 2, 3, 4, 5].map((star) => (
                <button
                  key={star}
                  type="button"
                  onClick={() => setRating(star)}
                  aria-label={`Rate ${star} out of 5 stars`}
                  aria-pressed={rating === star}
                  className="size-11 grid place-items-center rounded-lg transition-transform hover:scale-110 active:scale-95 cursor-pointer"
                >
                  <Star
                    className={`h-6 w-6 ${
                      star <= rating
                        ? 'fill-amber-400 text-amber-400'
                        : 'text-[var(--muted)] opacity-40'
                    }`}
                  />
                </button>
              ))}
              <span className="ml-2 font-mono text-xs font-semibold text-[var(--muted)] tabular-nums">
                {rating}.0 / 5.0
              </span>
            </div>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <label className="block text-xs font-semibold text-[var(--text)]">
              Your name *
              <input
                type="text"
                required
                value={clientName}
                onChange={(e) => setClientName(e.target.value)}
                placeholder="Alex Morgan"
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-[var(--bg-subtle)] px-3.5 py-2.5 text-sm font-normal text-[var(--text)] focus:border-[var(--accent)] focus:outline-none"
              />
            </label>
            <label className="block text-xs font-semibold text-[var(--text)]">
              Work email (private)
              <input
                type="email"
                value={clientEmail}
                onChange={(e) => setClientEmail(e.target.value)}
                placeholder="alex@company.com"
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-[var(--bg-subtle)] px-3.5 py-2.5 text-sm font-normal text-[var(--text)] focus:border-[var(--accent)] focus:outline-none"
              />
            </label>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <label className="block text-xs font-semibold text-[var(--text)]">
              Role / Title
              <input
                type="text"
                value={clientRole}
                onChange={(e) => setClientRole(e.target.value)}
                placeholder="Founder & CEO"
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-[var(--bg-subtle)] px-3.5 py-2.5 text-sm font-normal text-[var(--text)] focus:border-[var(--accent)] focus:outline-none"
              />
            </label>
            <label className="block text-xs font-semibold text-[var(--text)]">
              Company / Brand
              <input
                type="text"
                value={companyName}
                onChange={(e) => setCompanyName(e.target.value)}
                placeholder="Acme Logistics"
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-[var(--bg-subtle)] px-3.5 py-2.5 text-sm font-normal text-[var(--text)] focus:border-[var(--accent)] focus:outline-none"
              />
            </label>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <label className="block text-xs font-semibold text-[var(--text)]">
              Service Category
              <select
                value={serviceCategory}
                onChange={(e) => setServiceCategory(e.target.value)}
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-[var(--bg-subtle)] px-3.5 py-2.5 text-sm font-normal text-[var(--text)] focus:border-[var(--accent)] focus:outline-none"
              >
                {categories.map((c) => (
                  <option key={c} value={c}>
                    {c}
                  </option>
                ))}
              </select>
            </label>
            <label className="block text-xs font-semibold text-[var(--text)]">
              Key Result / Outcome (optional)
              <input
                type="text"
                value={outcomeMetric}
                onChange={(e) => setOutcomeMetric(e.target.value)}
                placeholder="e.g., +150% Conversion Lift or 10-Day Launch"
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-[var(--bg-subtle)] px-3.5 py-2.5 text-sm font-normal text-[var(--text)] focus:border-[var(--accent)] focus:outline-none"
              />
            </label>
          </div>

          <label className="block text-xs font-semibold text-[var(--text)]">
            Headline *
            <input
              type="text"
              required
              minLength={4}
              value={reviewTitle}
              onChange={(e) => setReviewTitle(e.target.value)}
              placeholder="Fast, clean engineering and clear communication"
              className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-[var(--bg-subtle)] px-3.5 py-2.5 text-sm font-normal text-[var(--text)] focus:border-[var(--accent)] focus:outline-none"
            />
          </label>

          <label className="block text-xs font-semibold text-[var(--text)]">
            Your detailed review *
            <textarea
              rows={4}
              required
              minLength={15}
              value={reviewText}
              onChange={(e) => setReviewText(e.target.value)}
              placeholder="Share what we built together and how the launch performed..."
              className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-[var(--bg-subtle)] px-3.5 py-2.5 text-sm font-normal text-[var(--text)] focus:border-[var(--accent)] focus:outline-none"
            />
          </label>

          <button type="submit" disabled={submitting} className="btn-brand w-full sm:w-auto">
            {submitting ? (
              <>
                <Loader2 className="h-4 w-4 animate-spin" />
                <span>Submitting review...</span>
              </>
            ) : (
              <>
                <Send className="h-4 w-4" />
                <span>Submit Verified Review</span>
              </>
            )}
          </button>
        </form>
      </section>
    </div>
  );
}
