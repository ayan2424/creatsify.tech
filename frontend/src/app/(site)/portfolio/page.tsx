import { pageMetadata } from '@/lib/siteMetadata';
import React from 'react';
import type { Metadata } from 'next';
import { getProjectsData } from '@/lib/api';
import { WorkShowcaseSection } from '@/components/home/WorkShowcaseSection';

export const revalidate = 60;

export function generateMetadata(): Promise<Metadata> {
  return pageMetadata('/portfolio',
    'Our work',
    'Recent websites, Flutter mobile apps, SaaS platforms, brand systems, and growth campaigns delivered by Creatsify Digital Agency.',
  );
}

export default async function PortfolioPage({
  searchParams,
}: {
  searchParams: Promise<{ cat?: string }>;
}) {
  const sp = await searchParams;
  const requestedCat = sp.cat && sp.cat !== 'all' ? sp.cat : 'web-dev';
  const data = await getProjectsData();

  return (
    <div className="studio-page">
      <WorkShowcaseSection
        projects={data.projects}
        categories={data.categories}
        initialCategory={requestedCat}
        showViewAllButton={false}
        heading="Our work"
        subcopy="Filter by service and open a project to see the details."
      />
    </div>
  );
}
