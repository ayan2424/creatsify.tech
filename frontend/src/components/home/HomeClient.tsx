'use client';
import { track } from '@/lib/traffic';

import React, { useEffect, useState } from 'react';
import { LayoutContext } from './LayoutContext';
import type { HomeBlock, HomePayload } from '@/types/creatsify';
import { HeroSection } from './HeroSection';
import { TechnologyStrip } from './TechnologyStrip';
import { ServicesSection } from './ServicesSection';
import { WorkShowcaseSection } from './WorkShowcaseSection';
import { ProjectGuide } from './ProjectGuide';
import { PackagesAndEstimatorSection } from './PackagesAndEstimatorSection';
import { ReadyMadeSoftwareSection } from './ReadyMadeSoftwareSection';
import { WorkflowSection } from './WorkflowSection';
import { ClientStories } from './ClientStories';
import { ContactSection } from './ContactSection';

export function HomeClient({ data }: { data: HomePayload }) {
  const [service, setService] = useState('web');
  const [category, setCategory] = useState('web-dev');
  const [preview, setPreview] = useState<HomeBlock[] | null>(null);
  const layout = preview ?? data.layout ?? null;
  useEffect(() => {
    if (window.parent === window) return;
    function receive(event: MessageEvent) {
      if (event.origin === location.origin && event.source === window.parent && Array.isArray(event.data?.layout)) {
        setPreview(event.data.layout);
      }
    }
    window.addEventListener('message', receive);
    window.parent.postMessage('homepage-ready', location.origin);
    return () => window.removeEventListener('message', receive);
  }, []);

  const chooseService = (id: string) => {
    track('service');
    setService(id);
    const mapping: Record<string, string> = { web: 'web-dev', mobile: 'mobile-app', brand: 'ui-ux-branding', growth: 'seo-geo' };
    if (data.categories[mapping[id]]) setCategory(mapping[id]);
  };
  const [selection, setSelection] = useState({ offering: '', note: '', revision: 0 });

  const handleSelectOffering = (offering: string, note?: string) => {
    if (layout && !layout.some(item => item.key === 'contact' && item.active)) {
      window.location.assign('/contact?offering=' + encodeURIComponent(offering));
      return;
    }
    setSelection(previous => ({ offering, note: note || '', revision: previous.revision + 1 }));
    const form = document.getElementById('form');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    form?.scrollIntoView({ behavior: reduced ? 'instant' : 'smooth', block: 'start' });
    form?.focus({ preventScroll: true });
  };

  const workProjects =
    data.projects.length > 0 ? data.projects : data.portfolio_works;

  const blocks: Record<string, React.ReactNode> = {
    hero: (
      <HeroSection
        onService={chooseService}
        avgRating={data.review_stats.avg_rating || '4.9'}
        totalReviews={data.review_stats.total}
      />
    ),
    marquee_tech: (
      <TechnologyStrip />
    ),
    services: (
      <ServicesSection
        activeId={service}
        setActiveId={chooseService}
        services={data.services}
        onSelectOffering={(title) =>
          handleSelectOffering(
            title,
            `Hello Creatsify! I am interested in ${title}. Please share next steps.`
          )
        }
      />
    ),
    work: (
      <WorkShowcaseSection
        projects={workProjects}
        categories={data.categories}
        category={category}
        onCategory={setCategory}
      />
    ),
    workflow: (
      <WorkflowSection />
    ),
    packages: (
      <PackagesAndEstimatorSection
        packagesByTrack={data.packages_by_track}
        onSelectOffering={handleSelectOffering}
        showEstimator={false}
        showCompareButton={true}
      />
    ),
    products: (
      <ReadyMadeSoftwareSection
        products={data.ready_made_products}
        onSelectOffering={handleSelectOffering}
        showBrowseAll={true}
        limit={3}
      />
    ),
    reviews: (
      <ClientStories reviews={data.reviews} stats={data.review_stats} />
    ),
    plan: (
      <ProjectGuide onApply={handleSelectOffering} />
    ),
    contact: (
      <ContactSection
        products={data.ready_made_products}
        whatsappNumber={data.site.whatsapp_number}
        packagesByTrack={data.packages_by_track}
        preselectedOffering={selection.offering}
        revision={selection.revision}
        preselectedMessage={selection.note}
      />
    ),
  };
  const order = layout ? layout.filter(item => item.active).map(item => item.key) : Object.keys(blocks);
  return (
    <LayoutContext.Provider value={layout}>
      {order.map(key => Object.hasOwn(blocks, key) && <React.Fragment key={key}>{blocks[key]}</React.Fragment>)}
    </LayoutContext.Provider>
  );
}
