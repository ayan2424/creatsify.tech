'use client';

import { useState } from 'react';
import { Play } from 'lucide-react';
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

export function PageFluffy({ scene }: { scene: keyof typeof tricks }) {
  const [cue, setCue] = useState(0);
  const [gesture, label] = tricks[scene];
  return (
    <div className="page-fluffy" data-scene={scene}>
      <Fluffy placement={scene === 'about' ? 'about' : 'page'} cue={cue} gesture={gesture} />
      <button type="button" onClick={() => setCue(n => n + 1)} aria-label={'Play with Fluffy – ' + label}>
        <Play size={12} fill="currentColor" aria-hidden /> {label}
      </button>
    </div>
  );
}
