import { pageMetadata } from '@/lib/siteMetadata';
import React from 'react';
import type { Metadata } from 'next';
import { getBootstrap, getPackagesData, getProjectsData } from '@/lib/api';
import { ContactSection } from '@/components/home/ContactSection';

export const revalidate = 60;

export function generateMetadata(): Promise<Metadata> {
  return pageMetadata('/contact',
    'Contact Us — Start Your Project',
    'Start a custom web, Flutter mobile app, SaaS, branding, or SEO engagement — or request customization for a Creatsify platform. Replies within 24 hours.',
  );
}

export default async function ContactPage({
  searchParams,
}: {
  searchParams: Promise<{ offering?: string; service?: string; project?: string }>;
}) {
  const [sp, boot, pkgData, catalogue] = await Promise.all([
    searchParams,
    getBootstrap(),
    getPackagesData(),
    getProjectsData(undefined, true),
  ]);
  const value = sp.offering || sp.service || sp.project;
  const offering = typeof value === 'string' ? value : '';

  return (
    <div id="inquiry-form" className="studio-page">
      <ContactSection
        products={catalogue.software}
        standalone
        whatsappNumber={boot.site.whatsapp_number}
        packagesByTrack={pkgData.packages_by_track}
        preselectedOffering={offering}
      />
    </div>
  );
}
