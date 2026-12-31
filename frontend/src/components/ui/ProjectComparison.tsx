'use client';

import { useState } from 'react';
import { ProjectImage, isProjectArt } from './ProjectImage';
import styles from './ProjectComparison.module.css';

type Props = { src: string; alt?: string; title: string; sizes: string; compact?: boolean };

// A labelled layout study, never a claim about a client's previous site.
export function ProjectComparison({ src, alt, title, sizes, compact }: Props) {
  const [layout, setLayout] = useState(false);
  const art = isProjectArt(src);
  return (
    <figure className={compact ? undefined : 'case-figure'}>
      <div className={styles.stage}>
        <ProjectImage src={src} alt={alt || title} sizes={sizes} aria-hidden={layout} />
        {layout && <div className={styles.sketch} role="img" aria-label={'Illustrative wireframe for ' + title}>
          <strong>{title}</strong>
          <div className={styles.copy} />
          <div className={styles.visual} />
          <div /><div /><div />
        </div>}
      </div>
      <figcaption>
        <div className={styles.views} role="group" aria-label="Compare design stages">
          <button type="button" aria-pressed={layout} onClick={() => setLayout(true)}>Before · Layout</button>
          <button type="button" aria-pressed={!layout} onClick={() => setLayout(false)}>After · Design</button>
        </div>
        <span aria-live="polite">{layout ? 'Illustrative wireframe, reconstructed for comparison.' : art ? 'Project concept illustration' : title}</span>
      </figcaption>
    </figure>
  );
}
