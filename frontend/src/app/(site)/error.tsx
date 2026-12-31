'use client';

import Link from 'next/link';
import { RefreshCw } from 'lucide-react';
import { Fluffy } from '@/components/ui/Fluffy';

export default function PageError({ reset }: { reset: () => void }) {
  return (
    <section className="studio-width studio-page text-center" role="alert">
      <Fluffy placement="lost" className="mx-auto h-44 w-44" />
      <h1>We couldn’t load this page</h1>
      <p className="om-sec-sub">Try again or return to the studio to explore another page.</p>
      <div className="mt-7 flex flex-wrap justify-center gap-4">
        <button className="btn-brand" onClick={reset}><RefreshCw size={16} /> Try again</button>
        <Link className="btn-ghost" href="/">Back to home</Link>
      </div>
    </section>
  );
}
