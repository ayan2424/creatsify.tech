'use client';

import { useHomeBlock } from './LayoutContext';

import React, { useRef } from 'react';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { useGSAP } from '@gsap/react';
import { SpotlightCard } from '@/components/ui/SpotlightCard';

gsap.registerPlugin(ScrollTrigger, useGSAP);

const STEPS = [
  { num: '01', title: 'Scope', desc: 'Meet your project team and agree on deliverables, milestones and costs.' },
  { num: '02', title: 'Design', desc: 'Review a clickable prototype and refine the key screens with your designer.' },
  { num: '03', title: 'Build', desc: 'Test working features on a private site and share feedback directly with developers.' },
  { num: '04', title: 'Handover', desc: 'We launch together and hand over your source code, design files and access.' },
];

export function WorkflowSection() {
  const copy = useHomeBlock('workflow');
  const sectionRef = useRef<HTMLElement>(null);

  useGSAP(
    () => {
      const mm = gsap.matchMedia();
      mm.add('(prefers-reduced-motion: no-preference)', () => {
        if (!sectionRef.current) return;
        gsap.fromTo(
          sectionRef.current.querySelectorAll('.om-how-card'),
          { opacity: 0, y: 26 },
          {
            opacity: 1,
            y: 0,
            duration: 0.62,
            stagger: 0.1,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: sectionRef.current.querySelector('.ag-workflow-4grid'),
              start: 'top 85%',
              once: true,
              fastScrollEnd: true,
            },
          }
        );
      });
      return () => mm.revert();
    },
    { scope: sectionRef }
  );

  return (
    <section ref={sectionRef} id="how" className="om-how-sec">
      <div className="wrap">
        <div className="om-sec-center">
          <h2 className="om-sec-heading">{copy?.title || 'How we work'}</h2>
          <p className="om-sec-sub">{copy?.subtitle || 'Work directly with one team from the first meeting to handover.'}</p>
        </div>

        <div className="ag-workflow-4grid">
          {STEPS.map((step) => (
            <SpotlightCard key={step.num} className="om-how-card">
              <div className="relative z-10">
                <span className="om-how-step-num tabular-nums">{step.num}</span>
                <h3>{step.title}</h3>
                <p>{step.desc}</p>
              </div>
            </SpotlightCard>
          ))}
        </div>
      </div>
    </section>
  );
}
