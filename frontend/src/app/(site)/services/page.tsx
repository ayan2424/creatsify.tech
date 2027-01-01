import { ServiceIndex } from '@/components/ui/ServiceIndex';
import { Contour } from '@/components/ui/Contour';
import { pageMetadata } from '@/lib/siteMetadata';
import { StudioScene } from '@/components/ui/StudioScene';
import React from 'react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { ArrowUpRight, Check } from 'lucide-react';
import { getServicesData } from '@/lib/api';

export const revalidate = 60;

export function generateMetadata(): Promise<Metadata> {
  return pageMetadata('/services',
    'Services — Web, Mobile Apps, SaaS, Branding & SEO',
    'Explore Creatsify’s 8 core engineering, design, and growth divisions — from custom PHP/Next.js apps and Flutter mobile apps to SEO and paid acquisition.',
  );
}

export default async function ServicesPage() {
  const services = await getServicesData();

  return (
    <div className="studio-width studio-page">
      <StudioScene scene="services">
        <header className="max-w-3xl">
          <h1>Our services</h1>
          <p className="mt-4 text-base leading-relaxed text-[var(--muted)] sm:text-lg">Explore what we build, what’s included and how to get started.</p>
        </header>
      </StudioScene>

      <div className="service-directory">
        <ServiceIndex entries={services.map(({ title, slug }) => ({ title, slug }))} />
        <div className="capabilities">
          {services.map((svc, idx) => {
            const deliverables = (svc.deliverables || '')
              .split(',')
              .map((d) => d.trim())
              .filter(Boolean);

            return (
              <article
                key={svc.slug}
                id={svc.slug}
                className="capability-card scroll-mt-24" tabIndex={-1}
              >
                <div>
                  <Contour variant={idx} />
                  <div className="flex items-baseline gap-3">
                    <span className="font-mono text-sm font-semibold text-[var(--accent)] tabular-nums">
                      {String(idx + 1).padStart(2, '0')}
                    </span>
                    <h2 className="font-display text-2xl font-bold text-[var(--text)]">
                      {svc.title}
                    </h2>
                  </div>
                  <p className="mt-3 text-[15px] leading-relaxed text-[var(--muted)]">
                    {svc.full_description || svc.short_description}
                  </p>
                </div>
                <div>
                  {deliverables.length > 0 && (
                    <ul className="space-y-2 text-sm text-[var(--text)]">
                      {deliverables.map((item) => (
                        <li key={item} className="flex items-start gap-2.5">
                          <Check className="mt-0.5 h-4 w-4 shrink-0 text-[var(--emerald)]" />
                          <span>{item}</span>
                        </li>
                      ))}
                    </ul>
                  )}
                </div>

                <div className="service-links">
                  <Link
                    href={`/contact?offering=${encodeURIComponent(svc.title)}`}
                    aria-label={`Start a project in ${svc.title}`}
                  >
                    <span>Start a project</span>
                    <ArrowUpRight className="h-4 w-4" />
                  </Link>
                  <Link href="/packages">
                    <span>View packages</span>
                  </Link>
                </div>
              </article>
            );
          })}
        </div>
      </div>
    </div>
  );
}
