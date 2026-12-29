'use client';

import { ProjectImage, isProjectArt } from '@/components/ui/ProjectImage';
import React, { useEffect, useRef } from 'react';
import Link from 'next/link';
import { ArrowRight, ExternalLink, ShoppingBag, X } from 'lucide-react';
import type { ProjectItem } from '@/types/creatsify';
import { hasValidLiveUrl } from '@/lib/utils';

interface PortfolioLightboxProps {
  project: ProjectItem | null;
  onClose: () => void;
}

export function PortfolioLightbox({ project, onClose }: PortfolioLightboxProps) {
  const dialog = useRef<HTMLDialogElement>(null);
  useEffect(() => {
    const el = dialog.current;
    if (!project || !el) return;
    const overflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    el.showModal();
    return () => {
      el.close();
      document.body.style.overflow = overflow;
    };
  }, [project]);

  const showLive = project ? hasValidLiveUrl(project.live_url) : false;

  return (
    <dialog
      ref={dialog}
      onCancel={e => { e.preventDefault(); onClose(); }}
      onClick={e => { if (e.target === e.currentTarget) onClose(); }}
      className="preview-dialog"
      data-lenis-prevent
      aria-labelledby="preview-title"
    >
      {project && (
        <div className="project-brief">
          <header>
            <span>{project.subcategory || project.category_label}</span>
            <button type="button" onClick={onClose} aria-label="Close preview"><X size={21} /></button>
          </header>
          <div className="brief-content">
            {project.image_resolved && (
              <figure>
                <ProjectImage src={project.image_resolved} alt={project.title} sizes="(max-width: 740px) 95vw, 540px" />
                {isProjectArt(project.image_resolved) && <figcaption>Project concept illustration</figcaption>}
              </figure>
            )}
            <div className="brief-copy">
              <h2 id="preview-title">{project.title}</h2>
              {project.summary && <p>{project.summary}</p>}
              {project.client_name && <p><strong>Client</strong> {project.client_name}</p>}
              {!!project.tech_list.length && <p className="tools-used">{project.tech_list.join(' · ')}</p>}
              <div className="brief-actions">
                <Link href={`/portfolio/${project.slug}`} className="btn-brand" onClick={onClose}>
                  View case study <ArrowRight size={17} />
                </Link>
                {showLive && (
                  <a href={project.live_url!} target="_blank" rel="noopener noreferrer">
                    Live preview <ExternalLink size={16} />
                  </a>
                )}
                {project.is_software && project.available !== false && (
                  <a
                    href={project.gumroad_url || `/contact?kind=software_presale&offering=${encodeURIComponent(project.slug)}`}
                    target={project.gumroad_url ? '_blank' : undefined}
                    rel={project.gumroad_url ? 'noopener noreferrer' : undefined}
                  >
                    <ShoppingBag size={16} /> {project.gumroad_url ? 'Buy license' : 'Ask about licensing'} {project.price}
                  </a>
                )}
              </div>
            </div>
          </div>
        </div>
      )}
    </dialog>
  );
}
