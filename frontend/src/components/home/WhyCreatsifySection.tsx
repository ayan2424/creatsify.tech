'use client';

import React, { useRef } from 'react';
import { Fluffy } from '@/components/ui/Fluffy';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { useGSAP } from '@gsap/react';
import { SpotlightCard } from '@/components/ui/SpotlightCard';

gsap.registerPlugin(ScrollTrigger, useGSAP);

const STRENGTHS = [
  {
    num: '01',
    title: 'One project team',
    desc: 'Designers, developers and marketers work from the same brief.',
  },
  {
    num: '02',
    title: 'Custom code',
    desc: 'We build for speed and keep the code easy to maintain.',
  },
  {
    num: '03',
    title: 'Direct access',
    desc: 'Speak directly with your team throughout the project.',
  },
  {
    num: '04',
    title: 'Full ownership',
    desc: 'You get the source code and commercial rights at handover.',
  },
];

export function WhyCreatsifySection() {
  const sectionRef = useRef<HTMLElement>(null);

  useGSAP(
    () => {
      const mm = gsap.matchMedia();
      mm.add('(prefers-reduced-motion: no-preference)', () => {
        if (!sectionRef.current) return;
        gsap.fromTo(
          sectionRef.current.querySelectorAll('.ag-strength-card'),
          { opacity: 0, y: 26 },
          {
            opacity: 1,
            y: 0,
            duration: 0.62,
            stagger: 0.08,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: sectionRef.current.querySelector('.ag-strength-grid'),
              start: 'top 86%',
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
    <section ref={sectionRef} id="why-us" className="om-agency-sec">
      <div className="wrap">
        <div className="om-sec-center">
          <h2 className="om-sec-heading">Why Creatsify</h2>
          <p className="om-sec-sub">You work directly with the people designing, building and marketing your product.</p>
        </div>

        <div className="studio-principles">
          <Fluffy placement="studio" className="aspect-square w-full max-w-[390px] mx-auto" />
          <div className="ag-strength-grid">
          {STRENGTHS.map((s) => (
            <SpotlightCard key={s.num} className="ag-strength-card group">
              <div className="relative z-10">
                <span className="ag-str-num transition-colors duration-200 group-hover:text-[var(--accent)]">
                  {s.num}
                </span>
                <h3>{s.title}</h3>
                <p>{s.desc}</p>
              </div>
            </SpotlightCard>
          ))}
          </div>
        </div>



      </div>
    </section>
  );
}
