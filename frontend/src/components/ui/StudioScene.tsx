import type { ReactNode } from 'react';
import type { Feedback } from '@/lib/fluffyGestures';
import { PageFluffy, type Scene } from './PageFluffy';

interface StudioSceneProps {
  scene: Scene;
  children: ReactNode;
  feedback?: Feedback;
  compact?: boolean;
}

// One continuous sheet of lines behind the character. The shape and accent
// change between the studio, commercial and editorial pages.
export function StudioScene({ scene, children, feedback, compact }: StudioSceneProps) {
  const bend = ['blog', 'article', 'privacy', 'about'].includes(scene) ? -1 : 1;
  return (
    <div className={'scene-header studio-scene' + (compact ? ' small-scene' : '')} data-story={scene}>
      <div className="scene-copy">{children}</div>
      <div className="scene-light" aria-hidden>
        <svg viewBox="0 0 840 400" fill="none" preserveAspectRatio="none">
          {Array.from({ length: 30 }, (_, i) => {
            const depth = i / 29;
            const offset = bend * (depth - .5);
            return <path key={i} stroke="currentColor" strokeWidth={i === 18 ? 2 : .85}
              opacity={i === 18 ? .84 : .12 + depth * .32}
              d={`M0 ${232 + depth * 126} C235 ${398 - 355 * offset} 315 ${68 + 470 * offset} 520 ${206 + 92 * offset} S735 ${335 - 423 * offset} 850 ${42 + depth * 154}`} />;
          })}
        </svg>
      </div>
      <PageFluffy scene={scene} feedback={feedback} />
    </div>
  );
}
