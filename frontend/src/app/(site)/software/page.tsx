import { pageMetadata } from '@/lib/siteMetadata';
import { PageFluffy } from '@/components/ui/PageFluffy';
import React from 'react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { LifeBuoy, ShieldCheck } from 'lucide-react';
import { getProjectsData } from '@/lib/api';
import { ReadyMadeSoftwareSection } from '@/components/home/ReadyMadeSoftwareSection';

export const revalidate = 60;

export function generateMetadata(): Promise<Metadata> {
  return pageMetadata('/software',
    'Ready-Made Commercial Software Platforms',
    'License battle-tested white-label courier, POS, and SaaS platforms directly from Creatsify on Gumroad with 100% unlocked source code and first-party support.',
  );
}

export default async function SoftwarePage() {
  const data = await getProjectsData(undefined, true);

  return (
    <div>
      <section className="studio-width studio-page">
        <div className="scene-header">
          <div>
            <div className="max-w-3xl">
              <h1>Software for sale</h1>
              <p className="mt-4 text-base leading-relaxed text-[var(--muted)] sm:text-lg">License source code on Gumroad or ask us to customize a product.</p>
              <div className="mt-6 flex flex-wrap gap-3">
                <Link href="/support" className="btn-ghost">
                  <LifeBuoy className="h-4 w-4 text-[var(--accent)]" />
                  <span>Buyer support</span>
                </Link>
                <Link
                  href="/contact?kind=software_presale&offering=Customize+Ready-Made+Software"
                  className="btn-brand"
                >
                  <ShieldCheck className="h-4 w-4" />
                  <span>Request customization</span>
                </Link>
              </div>
            </div>
          </div>
          <PageFluffy scene="software" />
        </div>
      </section>

      <ReadyMadeSoftwareSection products={data.software} showBrowseAll={false} />
    </div>
  );
}
