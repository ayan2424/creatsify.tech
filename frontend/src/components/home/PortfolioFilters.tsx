'use client';

import { useState } from 'react';
import type { ProjectItem } from '@/types/creatsify';
import { WorkShowcaseSection } from './WorkShowcaseSection';
import styles from './PortfolioFilters.module.css';

export function PortfolioFilters({ projects, categories, initialCategory }:{
  projects:ProjectItem[]; categories:Record<string,string>; initialCategory:string;
}) {
  const [industry, chooseIndustry] = useState('');
  const [tech, chooseTech] = useState('');
  const matches = projects.filter(p=>(!industry || p.study?.industry===industry) && (!tech || p.tech_list.includes(tech)));
  const industries = Array.from(new Set(projects.flatMap(p=>p.study?.industry ? [p.study.industry] : []))).sort();
  const stack = Array.from(new Set(projects.flatMap(p=>p.tech_list))).sort();
  function row(label:string, options:string[], active:string, select:(v:string)=>void) {
    if (!options.length) return null;
    return <div role="group" aria-label={label}>
      <strong>{label}</strong>
      {['',...options].map(value=><button key={value} type="button" aria-pressed={value===active} onClick={()=>select(value)}>{value || 'All'}</button>)}
    </div>;
  }
  return <>
    <details className={'studio-width '+styles.filters} open={!!industry || !!tech || undefined}>
      <summary>Filter work · {matches.length} of {projects.length}</summary>
      {row('Industry', industries, industry, chooseIndustry)}
      {row('Technology', stack, tech, chooseTech)}
    </details>
    {matches.length ? <WorkShowcaseSection projects={matches} key={JSON.stringify([industry,tech])}
      categories={Object.fromEntries(Object.entries(categories).filter(([key])=>matches.some(p=>p.category===key)))}
      initialCategory={industry || tech ? 'all' : initialCategory} showViewAllButton={false}
      heading="Our work" subcopy="Scroll through the work or choose a service." />
      : <p className="studio-width" role="status">No work matches these filters. <button className="text-link" onClick={()=>{chooseIndustry('');chooseTech('');}}>Clear filters</button></p>}
  </>;
}
