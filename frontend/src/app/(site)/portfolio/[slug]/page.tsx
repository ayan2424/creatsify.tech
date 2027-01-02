import { CourierDemo } from '@/components/ui/CourierDemo';
import { CaseStory } from '@/components/ui/CaseStory';
import { StoryText } from '@/components/ui/StoryText';
import { pageMetadata } from '@/lib/siteMetadata';
import { ArticleSchema } from '@/components/ArticleSchema';
import { StudioScene } from '@/components/ui/StudioScene';
import { resolveAvatarUrl } from '@/lib/utils';
import { ProjectComparison } from '@/components/ui/ProjectComparison';
import { ProjectImage } from '@/components/ui/ProjectImage';
import React from 'react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import {
  ArrowLeft,
  ArrowRight,
  ExternalLink,
  MessageCircle,
  ShoppingBag,
  Star,
} from 'lucide-react';
import { getBootstrap, getProjectBySlug } from '@/lib/api';
import { hasValidLiveUrl, whatsappLink } from '@/lib/utils';

export const revalidate = 60;

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const { project } = await getProjectBySlug(slug);
  if (!project) {
    return { title: 'Project Not Found' };
  }
  return pageMetadata(`/portfolio/${project.slug}`,`${project.title} — Case Study`,project.summary || project.title,project.image_variants?.social || project.image_resolved);
}

export default async function ProjectDetailPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const [{ project, client_review: review, related }, boot] = await Promise.all([
    getProjectBySlug(slug),
    getBootstrap(),
  ]);

  if (!project) {
    notFound();
  }

  const showLive = !project.is_software && hasValidLiveUrl(project.live_url);
  const briefUrl = '/contact?offering=' + encodeURIComponent(
    project.is_software ? `Customize ${project.title}` : `Build similar to ${project.title}`
  );
  const waHref = whatsappLink(
    boot.site.whatsapp_number,
    `Hello! I am interested in licensing or building something similar to ${project.title} with Creatsify.`
  );

  return (
    <article className="studio-page story-page case-study">
      <ArticleSchema type="CreativeWork" title={project.title} path={`/portfolio/${project.slug}`} description={project.summary} image={project.image_variants?.social || project.image_resolved} />
      <div className="studio-width">
        <Link
          href="/portfolio"
          className="text-link min-h-11"
        >
          <ArrowLeft className="h-3.5 w-3.5" />
          <span>All projects</span>
        </Link>

        <StudioScene scene="project">
          <header className="max-w-3xl">
            <div className="case-meta">
              <span>
                {project.subcategory || project.category_label}
              </span>
              {project.outcome_metric && (
                <span>
                  {project.outcome_metric}
                </span>
              )}
              {project.is_software && project.price && (
                <span>
                  License {project.price}
                </span>
              )}
            </div>

            <h1>{project.title}</h1>
            <p className="mt-4 text-base leading-relaxed text-[var(--muted)] sm:text-lg">
              {project.summary}
            </p>

            {project.tech_list.length > 0 && (
              <p className="tools-used">{project.tech_list.join(' · ')}</p>
            )}

            <div className="case-actions">
              {!showLive && (!project.is_software || project.available === false) && (
                <Link href={briefUrl} className="btn-brand">Start a similar project <ArrowRight size={16} /></Link>
              )}
              {showLive && (
                <a
                  href={project.live_url!}
                  target="_blank"
                  rel="noopener noreferrer"
                  className={project.is_software && project.available !== false ? 'btn-ghost' : 'btn-brand'}
                >
                  <ExternalLink className="h-4 w-4" />
                  <span>Visit website</span>
                </a>
              )}

              {project.is_software && project.available !== false && (
                <a
                  href={
                    project.gumroad_url ||
                    `/contact?kind=software_presale&offering=${encodeURIComponent(project.slug)}`
                  }
                  target={project.gumroad_url ? '_blank' : undefined}
                  rel={project.gumroad_url ? 'noopener noreferrer' : undefined}
                  className="btn-brand"
                >
                  <ShoppingBag className="h-4 w-4" />
                  <span>
                    {project.gumroad_url ? 'Buy license' : 'Request license'}{project.price ? ` (${project.price})` : ''}
                  </span>
                </a>
              )}

              {waHref && <a
                href={waHref}
                target="_blank"
                rel="noopener noreferrer"
                className="btn-ghost"
              >
                <MessageCircle className="h-4 w-4 text-emerald-500" />
                <span>Chat on WhatsApp</span>
              </a>}
            </div>
          </header>
        </StudioScene>

        {project.is_software && <CourierDemo slug={slug} />}

        {/* Showcase Frame */}
        {project.image_resolved && (
          <ProjectComparison variants={project.image_variants} src={project.image_resolved} alt={project.image_alt} title={project.title}
            sizes="(max-width: 960px) 94vw, 900px" />
        )}

        {/* Spec Grid */}
        <div className="case-details mt-12 grid grid-cols-1 gap-8 lg:grid-cols-12">
          <div className="space-y-8 lg:col-span-8">
            {project.study && <CaseStory study={project.study} />}
            <section className="border-t border-[var(--line)] pt-7">
              <h2 className="font-display text-2xl font-bold text-[var(--text)]">
                What we built
              </h2>
              <div className="mt-4">
                <StoryText content={project.description || project.summary} />
              </div>

              {project.is_software && (
                <div className="license-notes mt-7">
                  <h3 className="font-display text-base font-bold text-[var(--text)]">
                    License options and terms
                  </h3>
                  <p className="mt-3 whitespace-pre-line text-sm">
                    {project.available === false ? 'Licensing is currently unavailable.' :
                      project.license_options || 'Contact us for available license options.'}
                  </p>
                  <p className="mt-2 whitespace-pre-line text-sm text-[var(--muted)]">
                    {project.license_terms || 'Confirm usage rights, support and updates before purchasing.'}
                  </p>
                  {project.gumroad_url && <p className="mt-2 text-sm">Choose your license and confirm the final total on Gumroad.</p>}
                </div>
              )}
            </section>

            {review && (
              <section className="border-t border-[var(--line)] pt-7">
                <div className="flex items-center justify-between gap-2">
                  <div className="flex items-center gap-1 text-amber-400">
                    {Array.from({ length: Math.max(1, Math.min(5, review.rating || 5)) }).map((_, i) => (
                      <Star key={i} className="h-4 w-4 fill-amber-400" />
                    ))}
                  </div>
                  {review.outcome_metric && (
                    <span className="font-mono text-xs font-semibold text-[var(--accent)]">
                      {review.outcome_metric}
                    </span>
                  )}
                </div>
                <p className="mt-4 text-base leading-relaxed text-[var(--text)]">
                  &ldquo;{review.review_text}&rdquo;
                </p>
                <div className="mt-4 text-sm font-semibold text-[var(--muted)]">
                  <img src={review.photo_path || resolveAvatarUrl(review.id)} width="56" height="56" className="float-left mr-3 rounded-full" alt="" loading="lazy" />
                  {review.client_name} {review.client_role}
                  {review.company_name ? ` (${review.company_name})` : ''}
                  {!review.photo_path && <small className="block mt-1">AI-illustrated avatar</small>}
                </div>
              </section>
            )}
          </div>

          <aside className="space-y-6 lg:col-span-4">
            <div className="rounded-2xl border border-[var(--line)] bg-[var(--surface)] p-6">
              <h3 className="font-display text-base font-bold text-[var(--text)]">
                Project details
              </h3>
              <dl className="mt-4 divide-y divide-[var(--line)] text-sm">
                <div className="flex justify-between py-2.5">
                  <dt className="text-[var(--muted)]">Discipline</dt>
                  <dd className="font-semibold text-[var(--text)]">{project.category_label}</dd>
                </div>
                {project.client_name && (
                  <div className="flex justify-between py-2.5">
                    <dt className="text-[var(--muted)]">Client</dt>
                    <dd className="font-semibold text-[var(--text)]">{project.client_name}</dd>
                  </div>
                )}
                <div className="flex justify-between py-2.5">
                  <dt className="text-[var(--muted)]">Availability</dt>
                  <dd className="font-semibold text-[var(--text)]">
                    {project.is_software ? 'Direct License / Custom' : 'Custom Build'}
                  </dd>
                </div>
              </dl>

              <Link
                href={briefUrl}
                className="btn-brand mt-5 w-full"
              >
                <span>Build something similar</span>
                <ArrowRight className="h-4 w-4" />
              </Link>

              {project.is_software && (
                <Link
                  href={`/support?offering=${encodeURIComponent(project.slug)}`}
                  className="btn-ghost mt-3 w-full"
                >
                  <span>Already own it? Open support</span>
                </Link>
              )}
            </div>
          </aside>
        </div>

        {/* Related Work */}
        {related.length > 0 && (
          <section className="mt-16 border-t border-[var(--line)] pt-12">
            <h2 className="font-display text-2xl font-bold text-[var(--text)]">
              More projects
            </h2>
            <div className="related-stories mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
              {related.map((item) => (
                <Link
                  key={item.slug}
                  href={`/portfolio/${item.slug}`}
                  className="group overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--surface)] transition-colors hover:border-[var(--line-strong)]"
                >
                  {item.image_resolved && (
                    <div className="aspect-[16/10] overflow-hidden bg-[#080a10]">
                      <ProjectImage variants={item.image_variants} sizes="(max-width: 760px) 90vw, 380px"
                        src={item.image_resolved}
                        alt={item.title}
                        loading="lazy"
                        className="h-full w-full object-cover object-top motion-safe:transition-transform duration-500 motion-safe:group-hover:scale-105"
                      />
                    </div>
                  )}
                  <div className="p-5">
                    <span className="text-xs font-medium text-[var(--accent)]">
                      {item.category_label}
                    </span>
                    <h3 className="mt-1 font-display text-base font-bold text-[var(--text)] group-hover:text-[var(--accent)]">
                      {item.title}
                    </h3>
                  </div>
                </Link>
              ))}
            </div>
          </section>
        )}
      </div>
    </article>
  );
}
