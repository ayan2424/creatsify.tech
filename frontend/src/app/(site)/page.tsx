import FirstVisit from '@/components/FirstVisit';
import { pageMetadata, publicOrigin } from '@/lib/siteMetadata';
import React from 'react';
import type { Metadata } from 'next';
import { getHomeData } from '@/lib/api';
import { HomeClient } from '@/components/home/HomeClient';

export const revalidate = 60;

export function generateMetadata(): Promise<Metadata> {
  return pageMetadata('/',
    'Creatsify | Web, Mobile & SaaS Development Agency',
    'Custom websites, Flutter mobile apps, SaaS platforms, branding, SEO, and ready-made commercial software from one senior team — fixed milestones and 100% source code ownership.',
  );
}

export default async function HomePage() {
  const data = await getHomeData();

  const jsonLd = {
    '@context': 'https://schema.org',
    '@type': 'ProfessionalService',
    name: `${data.site.name} Digital Agency`,
    url: publicOrigin+'/',
    logo: publicOrigin+'/assets/brand/creatsify-logo-dark.svg',
    description: data.site.meta_description,
    priceRange: '$$',
    ...(data.review_stats.total > 0
      ? {
          aggregateRating: {
            '@type': 'AggregateRating',
            ratingValue: String(data.review_stats.avg_rating),
            bestRating: '5',
            worstRating: '1',
            reviewCount: String(data.review_stats.total),
          },
        }
      : {}),
  };

  return (
    <>
      <link rel="preload" as="image" href="/fluffy/poster-wave.webp?v=7.1" fetchPriority="high" />
      <FirstVisit/>
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd).replace(/</g,'\\u003c') }}
      />
      <HomeClient data={data} />
    </>
  );
}
