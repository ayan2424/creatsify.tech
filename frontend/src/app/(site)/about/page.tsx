import { pageMetadata } from '@/lib/siteMetadata';
import React from 'react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { ArrowUpRight, Star } from 'lucide-react';
import { getBootstrap, getPublicTeam } from '@/lib/api';
import { PageFluffy } from '@/components/ui/PageFluffy';

export const revalidate = 60;

export function generateMetadata(): Promise<Metadata> {
  return pageMetadata('/about',
    'About Creatsify Digital Agency',
    'Meet the unified engineering, design, and growth powerhouse behind Creatsify — building custom web platforms, Flutter apps, brands, and commercial software.',
  );
}

export default async function AboutPage() {
  const [boot, team] = await Promise.all([getBootstrap(), getPublicTeam()]);
  const stats = boot.review_stats;
  const practices = [
    ['Web & SaaS', 'We build storefronts, dashboards and subscription platforms with Next.js, PHP and MySQL.'],
    ['Mobile apps', 'We design and develop Flutter apps for iOS and Android from a shared codebase.'],
    ['Brand & UI design', 'We turn your identity into logos, reusable components and complete product interfaces.'],
    ['Search & paid ads', 'We improve technical SEO and track which Google and Meta campaigns bring in customers.'],
  ];

  return (
    <div className="studio-width studio-page">
      <div className="grid items-center gap-5 sm:grid-cols-[1.6fr_1fr]">
        <div>
          <h1>About Creatsify</h1>
          <p className="mt-5 max-w-xl text-base leading-relaxed text-[var(--muted)] sm:text-lg">
            Our designers, developers and marketers work together from the first sketch through launch.
          </p>
          <p className="mt-4 max-w-xl leading-relaxed text-[var(--muted)]">
            We agree on milestones with you, share working previews and hand over the source code and design files.
          </p>
          <div className="mt-7 flex flex-wrap gap-3">
            <Link href="/packages" className="btn-brand">See packages <ArrowUpRight size={17} /></Link>
            {Number(stats.total) > 0 && (
              <Link href="/reviews" className="btn-ghost">
                <Star className="size-4 fill-amber-400 text-amber-400" />
                {stats.avg_rating}/5 from {stats.total} reviews
              </Link>
            )}
          </div>
        </div>
        <figure className="text-center">
          <PageFluffy scene="about" />
          <figcaption className="mt-2 text-sm text-[var(--muted)]">Meet Fluffy, our studio mascot.</figcaption>
        </figure>
      </div>
      <div className="mt-12 grid gap-x-10 sm:grid-cols-2 lg:mt-20">
        {practices.map(([title, description], index) => (
          <section key={title} className="flex gap-5 border-t border-[var(--line)] py-7">
            <span className="pt-1 font-mono text-sm text-[var(--accent)]">0{index + 1}</span>
            <div>
              <h2 className="text-xl font-bold">{title}</h2>
              <p className="mt-3 max-w-md text-[15px] leading-relaxed text-[var(--muted)]">{description}</p>
            </div>
          </section>
        ))}
      </div>
      {!!team.length && <section className="mt-12">
        <h2 className="om-sec-heading">Studio team</h2>
        {team.map((person, index) => (
          <article key={index} className="mt-6 flex flex-wrap items-start gap-6 border-t border-[var(--line)] py-8">
            {person.avatar && <img loading="lazy" src={person.avatar} alt="" className="size-20 rounded-full object-cover" />}
            <div className="max-w-xl min-w-0 break-words">
              <h3 className="text-2xl font-bold">{person.name}</h3>
              <p className="my-2 text-[var(--muted)]">{person.role_title}</p>
              <p>{person.bio}</p>
              {person.work.map((item,i) => <details className="mt-4" key={i}>
                <summary className="cursor-pointer font-bold">{item.title}</summary>
                <p className="mt-2">{item.summary}</p>
              </details>)}
              {person.cv_url && <a href={person.cv_url} className="text-link mt-5">View {person.name}’s CV (PDF) <ArrowUpRight size={16}/></a>}
            </div>
          </article>
        ))}
      </section>}
    </div>
  );
}
