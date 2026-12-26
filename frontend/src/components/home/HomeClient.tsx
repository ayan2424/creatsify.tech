'use client';

import React, { useState } from 'react';
import type { HomePayload } from '@/types/creatsify';
import { HeroSection } from './HeroSection';
import { ArsenalAndFactsSection } from './ArsenalAndFactsSection';
import { ServicesSection } from './ServicesSection';
import { WorkShowcaseSection } from './WorkShowcaseSection';
import { WhyCreatsifySection } from './WhyCreatsifySection';
import { PackagesAndEstimatorSection } from './PackagesAndEstimatorSection';
import { ReadyMadeSoftwareSection } from './ReadyMadeSoftwareSection';
import { WorkflowSection } from './WorkflowSection';
import { ReviewsMarqueeSection } from './ReviewsMarqueeSection';
import { ContactSection } from './ContactSection';

export function HomeClient({ data }: { data: HomePayload }) {
  const [selectedOffering, setSelectedOffering] = useState<string>('');
  const [selectedNote, setSelectedNote] = useState<string>('');

  const handleSelectOffering = (offering: string, note?: string) => {
    setSelectedOffering(offering);
    setSelectedNote(note || '');
    const el = document.getElementById('contact');
    if (el) {
      el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  };

  const workProjects =
    data.projects.length > 0 ? data.projects : data.portfolio_works;

  return (
    <>
      <HeroSection
        avgRating={data.review_stats.avg_rating || '4.9'}
        totalReviews={data.review_stats.total}
      />

      <ArsenalAndFactsSection avgRating={data.review_stats.avg_rating || '4.9'} />

      <ServicesSection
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

      <WhyCreatsifySection />

      <PackagesAndEstimatorSection
        packagesByTrack={data.packages_by_track}
        onSelectOffering={handleSelectOffering}
        showEstimator={true}
        showCompareButton={true}
      />

      <ReadyMadeSoftwareSection
        products={data.ready_made_products}
        onSelectOffering={handleSelectOffering}
        showBrowseAll={true}
        limit={3}
      />

      <WorkflowSection />

      <ReviewsMarqueeSection reviews={data.reviews} stats={data.review_stats} />

      <ContactSection
        whatsappNumber={data.site.whatsapp_number}
        packagesByTrack={data.packages_by_track}
        preselectedOffering={selectedOffering}
        preselectedMessage={selectedNote}
      />
    </>
  );
}
