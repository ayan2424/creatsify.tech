import { IdentityPack } from '@/components/packages/IdentityPack';
import { pageMetadata } from '@/lib/siteMetadata';
import React from 'react';
import type { Metadata } from 'next';
import { getPackagesData } from '@/lib/api';
import { PackagesAndEstimatorSection } from '@/components/home/PackagesAndEstimatorSection';

export const revalidate = 60;

export function generateMetadata(): Promise<Metadata> {
  return pageMetadata('/packages',
    'Packages & Transparent Pricing',
    'Transparent sprint pricing across web, mobile app, SaaS engineering, branding, UI/UX redesign, and SEO/paid ads — plus our live multi-service bundle calculator.',
  );
}

export default async function PackagesPage() {
  const data = await getPackagesData();

  return (
    <div className="studio-page">
      <PackagesAndEstimatorSection
        standalone
        packagesByTrack={data.packages_by_track}
        showEstimator={true}
        showCompareButton={false}
      />
      {data.identity_pilot && <IdentityPack key={data.identity_pilot.revision} offer={data.identity_pilot} />}
    </div>
  );
}
