'use client';

import { useState } from 'react';
import { Play } from 'lucide-react';
import type { Feedback } from '@/lib/fluffyGestures';
import { Fluffy } from './Fluffy';

const tricks = {
  services: ['HighFive', 'High five'],
  portfolio: ['Hop', 'Jump'],
  project: ['Celebrate', 'Celebrate'],
  packages: ['EarWiggle', 'Wiggle ears'],
  software: ['TailWhip', 'Tail flick'],
  reviews: ['Cheer', 'Cheer'],
  about: ['Wave', 'Say hello'],
  contact: ['Talk', 'Say hi'],
  blog: ['Giggle', 'Giggle'],
  article: ['Surprise', 'Surprise'],
  privacy: ['Nod', 'Nod'],
  support: ['Think', 'Think'],
} as const;

export type Scene = keyof typeof tricks;

export function PageFluffy({ scene, feedback }: { scene: Scene; feedback?: Feedback }) {
  const [cue, setCue] = useState(0);
  const [gesture, label] = tricks[scene];
  return (
    <div className="page-fluffy" data-scene={scene}>
      <Fluffy placement={scene === 'about' ? 'about' : 'page'} cue={cue} gesture={gesture} feedback={feedback} />
      <button type="button" onClick={() => setCue(n => n + 1)} aria-label={'Play with Fluffy – ' + label}>
        <Play size={12} fill="currentColor" aria-hidden /> {label}
      </button>
    </div>
  );
}
