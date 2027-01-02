'use client';
import { track } from '@/lib/traffic';

import { useHomeBlock } from './LayoutContext';

import { WorkRail, twoDigits } from './WorkRail';
import { useWorkReel } from './useWorkReel';

import { PageFluffy } from '@/components/ui/PageFluffy';
import { ProjectImage } from '@/components/ui/ProjectImage';
import React, { useState, useEffect } from 'react';
import Link from 'next/link';
import { ArrowRight, ExternalLink, Monitor, ShoppingBag } from 'lucide-react';
import type { ProjectItem } from '@/types/creatsify';
import { hasValidLiveUrl } from '@/lib/utils';


interface WorkShowcaseSectionProps {
  projects: ProjectItem[];
  categories: Record<string, string>;
  initialCategory?: string;
  category?: string;
  onCategory?: (category: string) => void;
  showViewAllButton?: boolean;
  heading?: string;
  subcopy?: string;
}

export function WorkShowcaseSection({
  projects,
  categories,
  initialCategory = 'all',
  category,
  onCategory,
  showViewAllButton = true,
  heading = 'Selected work',
  subcopy = 'Explore our work by service.',
}: WorkShowcaseSectionProps) {
  const copy = useHomeBlock('work');
  const Heading = showViewAllButton ? 'h2' : 'h1';
  const filters = { all: 'All work', ...categories } as Record<string,string>;
  const [localCategory, setLocalCategory] = useState(initialCategory);
  const choice = category ?? localCategory;
  const activeCat = Object.hasOwn(filters, choice) ? choice : 'all';
  const [selected, setSelected] = useState(false);
  useEffect(() => {
    if (!selected) return;
    const timer = window.setTimeout(() => setSelected(false), 1200);
    return () => clearTimeout(timer);
  }, [selected]);
  const filtered = activeCat === 'all' ? projects : projects.filter(project => project.category === activeCat);
  const { section, stage, index, select } = useWorkReel(filtered.length, activeCat);
  const services = Object.entries(filters);
  const current = filtered[index];
  function changeService(i: number) {
    const key = services[i][0];
    if (activeCat === key) return;
    select(0);
    (onCategory ?? setLocalCategory)(key);
    if (!showViewAllButton) setSelected(true);
  }

  return (
    <section id="work" aria-labelledby="work-heading" ref={section}
      style={{ '--steps': Math.max(0, filtered.length - 1) } as React.CSSProperties}>
      <div className="work-stage" ref={stage}>
        <div className="work-heading">
          <div>
            <Heading id="work-heading">{copy?.title || heading}</Heading>
            <p className="om-sec-sub">{copy?.subtitle || subcopy}</p>
          </div>
          {showViewAllButton
            ? <Link className="text-link" href={'/portfolio?cat=' + encodeURIComponent(activeCat)}>Portfolio <ArrowRight size={17} /></Link>
            : <PageFluffy scene="portfolio" feedback={selected ? 'project' : undefined} />}
        </div>
        <div className="work-deck">
          <WorkRail kind="Category" items={services} active={activeCat} choose={changeService} />
          <div className="project-list" key={activeCat}>
            {filtered.map((project, position) => (
              <article className="work-editorial-card" key={project.slug} aria-labelledby={'work-' + project.slug}
                data-position={position < index ? 'past' : position > index ? 'next' : 'current'}
                inert={position !== index}>
                {/* Use document navigation for the reel. Inactive slides share the same viewport and must not prefetch every case study. */}
                <a className="project-shot" href={'/portfolio/' + project.slug}
                  aria-label={'View ' + project.title} onClick={() => track('work')}>
                  {project.image_resolved
                    ? <ProjectImage variants={project.image_variants} sizes="(max-width: 760px) 90vw, (max-width: 1120px) 45vw, 675px" src={project.image_resolved} alt={project.image_alt || project.title} loading={!showViewAllButton && position === 0 ? 'eager' : 'lazy'} />
                    : <Monitor size={48} />}
                </a>
                <div className="project-story">
                  <div className="work-index">
                    <small>{project.subcategory || project.category_label}</small>
                  </div>
                  <h3 id={'work-' + project.slug}>{project.title}</h3>
                  <p>{project.summary}</p>
                  <div className="project-actions">
                    <a className="btn-brand" onClick={() => track('work')} href={'/portfolio/' + project.slug}>View case study <ArrowRight size={17} /></a>
                    {!project.is_software && hasValidLiveUrl(project.live_url) && <a className="text-link" target="_blank" rel="noopener noreferrer" href={project.live_url!}>Live site <ExternalLink size={15} /></a>}
                    {project.available !== false && project.is_software && project.gumroad_url && <a className="text-link" href={project.gumroad_url} target="_blank" rel="noopener noreferrer"><ShoppingBag size={15} /> Buy {project.price}</a>}
                  </div>
                </div>
              </article>
            ))}
            {!filtered.length && <div className="private-work">
              <h3>{filters[activeCat]}</h3>
              <p>Ask us for a private walkthrough of projects in this category.</p>
              <Link className="text-link" href={'/contact?offering=' + encodeURIComponent(filters[activeCat])}>Request examples <ArrowRight size={16} /></Link>
            </div>}
          </div>
          {current && <WorkRail kind="Project" items={filtered.map(p => [p.slug, p.title])}
            active={current.slug} choose={select} />}
        </div>
        <div className="work-status" role="status" aria-atomic="true">
          <span>{filters[activeCat]}</span>
          <span className="sr-only">{current?.title}</span>
          <span className="work-progress" aria-hidden><i style={{ transform: 'scaleX(' + ((index + 1) / (filtered.length || 1)) + ')' }} /></span>
          <span>{current ? twoDigits(index + 1) + ' / ' + twoDigits(filtered.length) : 'By request'}</span>
        </div>
      </div>
    </section>
  );
}
