import { pageMetadata } from '@/lib/siteMetadata';
import { ArticleSchema } from '@/components/ArticleSchema';
import { PageFluffy } from '@/components/ui/PageFluffy';
import { journalCover } from '@/lib/journalCover';
import React from 'react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { ArrowLeft, Calendar, User } from 'lucide-react';
import { getPostBySlug } from '@/lib/api';

export const revalidate = 60;

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const post = await getPostBySlug(slug);
  if (!post) return { title: 'Article Not Found' };
  return pageMetadata(`/blog/${post.slug}`,post.title,post.excerpt || post.title,post.featured_image);
}

export default async function BlogDetailPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const post = await getPostBySlug(slug);
  if (!post) notFound();

  return (
    <article className="mx-auto max-w-[780px] px-5 py-14 sm:px-6 lg:py-20">
      <ArticleSchema type="BlogPosting" title={post.title} path={`/blog/${post.slug}`} description={post.excerpt} date={post.published_at} author={post.author_name} image={post.featured_image} />
      <Link
        href="/blog"
        className="text-link min-h-11"
      >
        <ArrowLeft className="h-3.5 w-3.5" />
        <span>Back to Blog</span>
      </Link>

      <div className="scene-header">
        <div>
          <header className="mt-7">
            {post.category && (
              <span className="text-sm font-semibold text-[var(--accent)]">
                {post.category}
              </span>
            )}
            <h1 className="mt-4 font-display text-3xl font-extrabold tracking-tight text-[var(--text)] sm:text-4xl">
              {post.title}
            </h1>
            <div className="mt-4 flex flex-wrap items-center gap-4 text-xs text-[var(--muted)]">
              <span className="inline-flex items-center gap-1.5">
                <User className="h-3.5 w-3.5" />
                {post.author_name || 'Creatsify Engineering Team'}
              </span>
              {post.published_at && (
                <span className="inline-flex items-center gap-1.5">
                  <Calendar className="h-3.5 w-3.5" />
                  {new Date(post.published_at).toLocaleDateString()}
                </span>
              )}
            </div>
          </header>
        </div>
        <PageFluffy scene="article" />
      </div>

      {journalCover(post) && (
        <div className="mt-8 overflow-hidden rounded-2xl border border-[var(--line)]">
          <img
            src={journalCover(post)}
            alt={post.title}
            className="w-full object-cover"
          />
        </div>
      )}

      <div className="mt-8 space-y-5 text-[15.5px] leading-[1.8] text-[var(--text)] whitespace-pre-line">
        {post.content || post.excerpt}
      </div>
    </article>
  );
}
