import type { ProjectItem } from '@/types/creatsify';
import styles from './CaseStory.module.css';

export type Study = NonNullable<ProjectItem['study']>;
export const sections = { problem: 'The challenge', solution: 'Our approach', evidence: 'What we measured', outcome: 'The result' };

export function CaseStory({ study }: { study: Study }) {
  return <section className={styles.story} aria-label="Case study">
    <strong>{study.industry || 'Industry'}</strong>
    {(Object.keys(sections) as (keyof typeof sections)[]).map((key, i) =>
      <div key={key}><h2><span>0{i+1}</span>{sections[key]}</h2><p>{study[key] || '—'}</p></div>)}
  </section>;
}
