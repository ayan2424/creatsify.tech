import './(site)/globals.css';
import './(site)/cinema.css';
import './lost.css';
import React from 'react';
import Link from 'next/link';
import { ArrowLeft, ArrowUpRight } from 'lucide-react';
import { Fluffy } from '@/components/ui/Fluffy';

export default function NotFound() {
  return (
    <main className="lost-page mx-auto flex max-w-[920px] flex-col items-center justify-center px-5 py-20 text-center sm:px-6">
      <link rel="stylesheet" href="/studio-base.css" />
      <div className="lost-art" aria-hidden>404</div>
      <Fluffy placement="lost" className="lost-mascot" />
      <p className="font-mono text-sm font-semibold text-[var(--accent)] tabular-nums">Error 404</p>
      <h1 className="mt-3 font-display text-3xl font-extrabold tracking-tight text-[var(--text)] sm:text-5xl">
        Page not found
      </h1>
      <p className="mt-4 max-w-md text-[15.5px] leading-relaxed text-[var(--muted)]">
        This link may have changed. Explore the studio or tell us what you need.
      </p>
      <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
        <Link href="/" className="btn-brand rounded-full">
          <ArrowLeft className="h-4 w-4" />
          <span>Back to Home</span>
        </Link>
        <Link href="/contact" className="btn-ghost rounded-full">
          <span>Start a Project</span>
          <ArrowUpRight className="h-4 w-4" />
        </Link>
      </div>
    </main>
  );
}
