import { pageMetadata } from '@/lib/siteMetadata';
import { StudioScene } from '@/components/ui/StudioScene';
import { journalCover } from '@/lib/journalCover';
import React from 'react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { ArrowRight, Calendar } from 'lucide-react';
import { getPostsData } from '@/lib/api';

export const revalidate = 60;

export function generateMetadata(): Promise<Metadata> {
  return pageMetadata('/blog',
    'Engineering & Growth Insights Blog',
    'Practical guides on PHP 8.4 architecture, Next.js SEO, Flutter mobile performance, and digital conversion from the Creatsify team.',
  );
}

export default async function BlogIndexPage() {
  const posts = await getPostsData();

  return (
    <div className="studio-width studio-page">
      <StudioScene scene="blog">
        <header className="max-w-2xl">
          <h1>Studio notes</h1>
          <p className="mt-4 text-base leading-relaxed text-[var(--muted)]">
            Lessons from designing, building and launching our products.
          </p>
        </header>
      </StudioScene>

      {posts.length === 0 ? (
        <div className="mt-12 rounded-2xl border border-[var(--line)] bg-[var(--surface)] p-10 text-center">
          <p className="text-sm text-[var(--muted)]">
            Our next studio note is in progress. In the meantime, explore the work behind it.
          </p>
          <Link href="/portfolio" className="btn-brand mt-5">
            <span>Explore Case Studies</span>
            <ArrowRight className="h-4 w-4" />
          </Link>
        </div>
      ) : (
        <div className="journal-list">
          {posts.map((post, index) => (
            <Link
              key={post.slug}
              href={`/blog/${post.slug}`}
              className="journal-card group"
            >
              <div className="journal-cover">
                <img
                  src={journalCover(post)}
                  alt=""
                  loading={index < 2 ? "eager" : "lazy"}
                  className="h-full w-full object-cover motion-safe:transition-transform duration-500 motion-safe:group-hover:scale-105"
                />
              </div>
              <div className="journal-summary">
                {post.category && (
                  <span className="text-xs font-semibold text-[var(--accent)]">
                    {post.category}
                  </span>
                )}
                <h2 className="mt-2 font-display text-2xl font-bold text-[var(--text)] group-hover:text-[var(--accent)]">
                  {post.title}
                </h2>
                {post.excerpt && (
                  <p className="mt-2 line-clamp-3 text-sm leading-relaxed text-[var(--muted)]">
                    {post.excerpt}
                  </p>
                )}
                <div className="journal-byline">
                  <span className="inline-flex items-center gap-1.5">
                    <Calendar className="h-3.5 w-3.5" />
                    {post.published_at ? new Date(post.published_at).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : 'Recent'}
                  </span>
                  <span className="font-semibold text-[var(--accent)]">Read article <ArrowRight size={16} aria-hidden /></span>
                </div>
              </div>
            </Link>
          ))}
        </div>
      )}
    </div>
  );
}
