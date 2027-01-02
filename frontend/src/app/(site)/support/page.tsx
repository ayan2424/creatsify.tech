import { pageMetadata } from '@/lib/siteMetadata';
import React from 'react';
import type { Metadata } from 'next';
import { getProjectsData, getServicesData } from '@/lib/api';
import { SupportClient } from '@/components/support/SupportClient';

export const revalidate = 60;

export function generateMetadata(): Promise<Metadata> {
  return pageMetadata('/support',
    'Support Desk — Gumroad Buyers & Agency Clients',
    'First-party technical support portal for Creatsify commercial software licenses and ongoing agency builds.',
  );
}

export default async function SupportPage({
  searchParams,
}: {
  searchParams: Promise<{ offering?: string; project?: string; script?: string }>;
}) {
  const [sp, projData, services] = await Promise.all([
    searchParams,
    getProjectsData(),
    getServicesData(),
  ]);
  const offering = sp.offering || sp.project || sp.script || '';

  return (
    <SupportClient
      projects={projData.software}
      services={services}
      initialOffering={offering}
    />
  );
}
