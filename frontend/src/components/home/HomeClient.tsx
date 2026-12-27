'use client';

import React, { useState } from 'react';
import type { HomePayload } from '@/types/creatsify';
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
  const [selection, setSelection] = useState({ offering: '', note: '', revision: 0 });

  const handleSelectOffering = (offering: string, note?: string) => {
    setSelection(previous => ({ offering, note: note || '', revision: previous.revision + 1 }));
    const form = document.getElementById('form');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    form?.scrollIntoView({ behavior: reduced ? 'instant' : 'smooth', block: 'start' });
    form?.focus({ preventScroll: true });
  };

  const workProjects =
    data.projects.length > 0 ? data.projects : data.portfolio_works;

  return (
    <>
      <HeroSection
        onService={setService}
        avgRating={data.review_stats.avg_rating || '4.9'}
        totalReviews={data.review_stats.total}
      />

      <TechnologyStrip />

      <ServicesSection
        activeId={service}
        setActiveId={setService}
        services={data.services}
        onSelectOffering={(title) =>
          handleSelectOffering(
            title,
            `Hello Creatsify! I am interested in ${title}. Please share next steps.`
          )
        }
      />

      <WorkShowcaseSection
        projects={workProjects}
        categories={data.categories}
        initialCategory="web-dev"
      />

      <WorkflowSection />

      <PackagesAndEstimatorSection
        packagesByTrack={data.packages_by_track}
        onSelectOffering={handleSelectOffering}
        showEstimator={false}
        showCompareButton={true}
      />

      <ReadyMadeSoftwareSection
        products={data.ready_made_products}
        onSelectOffering={handleSelectOffering}
        showBrowseAll={true}
        limit={3}
      />

      <ClientStories reviews={data.reviews} stats={data.review_stats} />

      <ProjectGuide onApply={handleSelectOffering} />

      <ContactSection
        whatsappNumber={data.site.whatsapp_number}
        packagesByTrack={data.packages_by_track}
        preselectedOffering={selection.offering}
        revision={selection.revision}
        preselectedMessage={selection.note}
      />
    </>
  );
}
