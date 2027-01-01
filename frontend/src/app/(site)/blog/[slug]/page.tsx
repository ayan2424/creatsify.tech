import { StoryText } from '@/components/ui/StoryText';
import { pageMetadata } from '@/lib/siteMetadata';
import { ArticleSchema } from '@/components/ArticleSchema';
import { StudioScene } from '@/components/ui/StudioScene';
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
    <article className="studio-width studio-page story-page">
      <ArticleSchema type="BlogPosting" title={post.title} path={`/blog/${post.slug}`} description={post.excerpt} date={post.published_at} author={post.author_name} image={post.featured_image} />
      <Link
        href="/blog"
        className="text-link min-h-11"
      >
        <ArrowLeft className="h-3.5 w-3.5" />
        <span>Studio notes</span>
      </Link>

      <StudioScene scene="article">
        <header>
          <h1>{post.title}</h1>
          <div className="article-info">
            {post.category && (
              <span className="text-sm font-semibold text-[var(--accent)]">{post.category}</span>
            )}
            <div className="flex flex-wrap gap-3 text-xs text-[var(--muted)]">
              <span className="inline-flex items-center gap-1.5">
                <User className="size-4 shrink-0" />
                {post.author_name || 'Creatsify Engineering Team'}
              </span>
              {post.published_at && (
                <span className="inline-flex items-center gap-1.5">
                  <Calendar className="size-4 shrink-0" />
                  {new Date(post.published_at).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })}
                </span>
              )}
            </div>
          </div>
        </header>
      </StudioScene>

      {journalCover(post) && (
        <div className="article-cover">
          <img
            src={journalCover(post)}
            alt={post.title}
            className="w-full object-cover"
          />
        </div>
      )}

      <div className="reading-column">
        <StoryText content={post.content || post.excerpt} />
        <nav className="reading-links" aria-label="After the article">
          <Link href="/blog" className="text-link"><ArrowLeft size={16} /> All notes</Link>
          <Link href="/portfolio" className="btn-brand">Explore our work</Link>
        </nav>
      </div>
    </article>
  );
}
