'use client';
import { track } from '@/lib/traffic';

import { useHomeBlock } from './LayoutContext';

import { ServiceFilter } from '@/components/ui/ServiceFilter';

import { PageFluffy } from '@/components/ui/PageFluffy';
import { ProjectImage } from '@/components/ui/ProjectImage';
import React, { useState, useRef, useEffect } from 'react';
import Link from 'next/link';
import { ArrowRight, ExternalLink, Maximize2, Monitor, ShoppingBag } from 'lucide-react';
import type { ProjectItem } from '@/types/creatsify';
import { PortfolioLightbox } from '@/components/PortfolioLightbox';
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
  initialCategory = 'web-dev',
  category,
  onCategory,
  showViewAllButton = true,
  heading = 'Selected work',
  subcopy = 'Explore our work by service.',
}: WorkShowcaseSectionProps) {
  const copy = useHomeBlock('work');
  const Heading = showViewAllButton ? 'h2' : 'h1';
  const categoryEntries = Object.entries(categories);
  const firstKey = categoryEntries[0]?.[0] || 'web-dev';
  const [localCategory, setLocalCategory] = useState<string>(
    categories[initialCategory] ? initialCategory : firstKey
  );
  const activeCat = category && categories[category] ? category : localCategory;
  const [preview, setPreview] = useState<ProjectItem | null>(null);
  const list = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const shots = list.current!.querySelectorAll<HTMLElement>('.project-shot');
    const visible = new Set<HTMLElement>();
    const nearby = new IntersectionObserver(entries => {
      entries.forEach(({target, isIntersecting}) => {
        const shot = target as HTMLElement;
        if (isIntersecting) visible.add(shot);
        else visible.delete(shot);
      });
      queue();
    }, {rootMargin: '15% 0px'});
    shots.forEach(shot => nearby.observe(shot));
    let frame = 0;
    const update = () => {
      frame = 0;
      const height = window.innerHeight;
      visible.forEach(shot => {
        const rect = shot.getBoundingClientRect();
        if (rect.bottom < 0 || rect.top > height) return;
        const progress = Math.sin(Math.PI * .5 * (height - 2 * rect.top - rect.height) / (height + rect.height));
        shot.style.setProperty('--position', progress.toFixed(4));
      });
    };
    const queue = () => {
      if (motion.matches) {
        visible.forEach(shot => shot.style.removeProperty('--position'));
        return;
      }
      if (!frame && visible.size) frame = requestAnimationFrame(update);
    };
    const observer = new ResizeObserver(queue);
    observer.observe(list.current!);
    window.addEventListener('scroll', queue, {passive:true});
    window.addEventListener('resize', queue);
    motion.addEventListener('change',queue);
    queue();
    return () => {
      cancelAnimationFrame(frame);
      nearby.disconnect();
      observer.disconnect();
      window.removeEventListener('scroll',queue);
      window.removeEventListener('resize',queue);
      motion.removeEventListener('change',queue);
    };
  }, [activeCat, projects]);
  const filtered = projects.filter(project => project.category === activeCat);

  return (
    <section id="work" aria-labelledby="work-heading">
      <div>
        <div className={showViewAllButton ? 'section-head' : 'scene-header'}>
          <div>
            <Heading id="work-heading">{copy?.title || heading}</Heading>
            <p className="om-sec-sub">{copy?.subtitle || subcopy}</p>
          </div>
          {!showViewAllButton && <PageFluffy scene="portfolio" />}
          {showViewAllButton && <Link className="text-link" href={'/portfolio?cat=' + activeCat}>All projects <ArrowRight size={17} /></Link>}
        </div>
        <ServiceFilter scope="work" label="Choose a service" options={categoryEntries}
        value={activeCat} onChange={onCategory ?? setLocalCategory} />
      <span role="status" className="sr-only">{filtered.length} projects for {categories[activeCat]}</span>
        <div className="project-list" ref={list} key={activeCat}>
          {filtered.map((project, index) => (
            <article className="work-editorial-card" key={project.slug}>
              <button className="project-shot" type="button" aria-haspopup="dialog" onClick={event => { event.currentTarget.focus({preventScroll:true}); track('work'); setPreview(project); }} aria-label={'Preview ' + project.title}>
                {project.image_resolved
                  ? <ProjectImage sizes="(max-width: 760px) 90vw, (max-width: 1120px) 45vw, 675px" src={project.image_resolved} alt={project.image_alt || project.title} loading={!showViewAllButton && index === 0 ? 'eager' : 'lazy'} />
                  : <Monitor size={48} />}
                <span><Maximize2 size={15} /> Preview</span>
              </button>
              <div className="project-story">
                <small>{project.subcategory || project.category_label}</small>
                <h3>{project.title}</h3>
                <p>{project.summary}</p>
                {!!project.tech_list?.length && <div className="project-tools">{project.tech_list.join('   /   ')}</div>}
                <div className="project-actions">
                  <Link className="btn-brand" href={'/portfolio/' + project.slug}>View project <ArrowRight size={17} /></Link>
                  {hasValidLiveUrl(project.live_url) && <a className="text-link" target="_blank" rel="noopener noreferrer" href={project.live_url!}>Live site <ExternalLink size={15} /></a>}
                  {project.available !== false && project.is_software && project.gumroad_url && <a className="text-link" href={project.gumroad_url} target="_blank" rel="noopener noreferrer"><ShoppingBag size={15} /> Buy {project.price}</a>}
                </div>
              </div>
            </article>
          ))}
          {!filtered.length && <div className="private-work">
            <h3>{categories[activeCat]}</h3>
            <p>Ask us for a private walkthrough of projects in this category.</p>
            <Link className="text-link" href={'/contact?offering=' + encodeURIComponent(categories[activeCat])}>Request examples <ArrowRight size={16} /></Link>
          </div>}
        </div>
      </div>
      <PortfolioLightbox project={preview} onClose={() => setPreview(null)} />
    </section>
  );
}
