import { pageMetadata } from '@/lib/siteMetadata';
import React from 'react';
import type { Metadata } from 'next';
import { getReviewsData } from '@/lib/api';
import { ReviewsClient } from '@/components/reviews/ReviewsClient';

export const revalidate = 30;

export function generateMetadata(): Promise<Metadata> {
  return pageMetadata('/reviews',
    'Client Reviews',
    'Read client reviews and submit feedback for Creatsify across web apps, Flutter mobile apps, SaaS, branding, and SEO/ads.',
  );
}

export default async function ReviewsPage() {
  const data = await getReviewsData('all');

  return (
    <ReviewsClient
      initialReviews={data.reviews}
      categories={data.categories}
      stats={data.stats}
    />
  );
}
