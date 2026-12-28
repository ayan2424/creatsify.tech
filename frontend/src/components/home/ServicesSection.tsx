'use client';

import { useHomeBlock } from './LayoutContext';

import React, { useRef } from 'react';
import { Fluffy } from '@/components/ui/Fluffy';
import Link from 'next/link';
import { AnimatePresence, motion } from 'motion/react';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { useGSAP } from '@gsap/react';
import {
  ArrowRight,
  ArrowUpRight,
  Check,
  Code2,
  PenTool,
  Smartphone,
  TrendingUp,
} from 'lucide-react';
import type { ServiceItem } from '@/types/creatsify';
import { Contour } from '@/components/ui/Contour';
import { SpotlightCard } from '@/components/ui/SpotlightCard';
import { Magnetic } from '@/components/ui/Magnetic';

gsap.registerPlugin(ScrollTrigger, useGSAP);

const STUDIO_PILLARS = [
  {
    id: 'web',
    num: '01',
    title: 'Websites & SaaS',
    tagline: 'From online stores to dashboards that run your business.',
    deliverables: [
      'Custom SaaS & Admin Dashboards',
      'E-Commerce & POS Storefronts',
      'Normalized MySQL & REST APIs',
    ],
    stack: ['Next.js', 'PHP 8.4', 'Node.js', 'Tailwind v4', 'MySQL 8'],
    icon: Code2,
  },
  {
    id: 'mobile',
    num: '02',
    title: 'Mobile apps',
    tagline: 'Reach iOS and Android customers with a single Flutter app.',
    deliverables: [
      'iOS & Android Consumer & Fleet Apps',
      'Live GPS Tracking & Push Alerts',
      'App Store & Play Store Publishing',
    ],
    stack: ['Flutter', 'Dart', 'Firebase', 'REST APIs', 'WebSockets'],
    icon: Smartphone,
  },
  {
    id: 'brand',
    num: '03',
    title: 'Brand & UI design',
    tagline: 'Give your website and app a consistent visual identity.',
    deliverables: [
      'Website UX & CRO Overhauls',
      'Master Vector Logos & Brand Books',
      'Interactive Figma Design Systems',
    ],
    stack: ['Figma', 'Brand Systems', 'CRO Funnels', 'Motion UI'],
    icon: PenTool,
  },
  {
    id: 'growth',
    num: '04',
    title: 'SEO & paid ads',
    tagline: 'Find the search terms and ads that bring you customers.',
    deliverables: [
      'Technical SEO & JSON-LD Schema',
      'Meta (FB/IG), Google & TikTok Ads',
      'Pixel / CAPI Attribution & Creatives',
    ],
    stack: ['Technical SEO', 'Meta CAPI', 'Google Ads', 'Analytics'],
    icon: TrendingUp,
  },
];

export function ServicesSection({
  onSelectOffering, activeId, setActiveId,
}: {
  activeId: string;
  setActiveId: (id: string) => void;
  services?: ServiceItem[];
  onSelectOffering?: (offering: string) => void;
}) {
  const copy = useHomeBlock('services');
  const sectionRef = useRef<HTMLElement>(null);
  const active = STUDIO_PILLARS.find((p) => p.id === activeId) || STUDIO_PILLARS[0];

  useGSAP(
    () => {
      const mm = gsap.matchMedia();
      mm.add('(prefers-reduced-motion: no-preference)', () => {
        if (!sectionRef.current) return;
        gsap.fromTo(
          sectionRef.current.querySelectorAll('.svc-track-row'),
          { opacity: 0, x: -18 },
          {
            opacity: 1,
            x: 0,
            duration: 0.55,
            stagger: 0.08,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: sectionRef.current,
              start: 'top 80%',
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
    <section
      ref={sectionRef}
      id="services"
      className="border-y border-[var(--line)] bg-[var(--bg-subtle)] py-16 lg:py-24"
    >
      <div className="mx-auto max-w-[1220px] px-5 sm:px-6">
        <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
          <div>
            <h2 className="font-display text-3xl font-extrabold tracking-tight text-[var(--text)] sm:text-4xl">
              {copy?.title || 'Our services'}
            </h2>
            <p className="mt-2 text-[15px] text-[var(--muted)]">
              {copy?.subtitle || 'Select a service to see what we deliver.'}
            </p>
          </div>
          <Link
            href="/services"
            className="inline-flex shrink-0 items-center gap-1.5 font-display text-sm font-bold text-[var(--accent)] hover:underline"
          >
            <span>All services</span>
            <ArrowRight className="h-4 w-4" />
          </Link>
        </div>

        {/* Clean Split-Index — Replaces 2,200px 8-Box Wall */}
        <div className="service-layout mt-10 grid gap-8 lg:grid-cols-12 lg:items-center">
          {/* Left: Architectural Hairline Track List */}
          <div className="service-options divide-y divide-[var(--line)] border-y border-[var(--line)] lg:col-span-6">
            {STUDIO_PILLARS.map((pillar) => {
              const isActive = pillar.id === activeId;
              return (
                <button
                  key={pillar.id}
                  type="button"
                  onClick={() => setActiveId(pillar.id)}
                  onPointerEnter={event => { if (event.pointerType === 'mouse') setActiveId(pillar.id); }}
                  onFocus={() => setActiveId(pillar.id)}
                  aria-pressed={isActive}
                  className={`svc-track-row group relative flex w-full items-center justify-between gap-4 py-5 pl-4 text-left transition-colors cursor-pointer ${
                    isActive ? 'text-[var(--text)]' : 'text-[var(--muted)] hover:text-[var(--text)]'
                  }`}
                >
                  {isActive && (
                    <motion.span
                      layoutId="service-active-bar"
                      transition={{ type: 'spring', stiffness: 420, damping: 32 }}
                      className="absolute bottom-3 left-0 top-3 w-[2.5px] rounded-full bg-[var(--accent)]"
                    />
                  )}
                  <div className="flex items-center gap-4">
                    <pillar.icon className="service-glyph" size={24} strokeWidth={1.65} aria-hidden />
                    <span className="font-display text-xl font-bold tracking-tight sm:text-2xl">
                      {pillar.title}
                    </span>
                  </div>
                  <ArrowRight
                    className={`h-5 w-5 shrink-0 transition-transform duration-200 ${
                      isActive
                        ? 'translate-x-0 text-[var(--accent)] opacity-100'
                        : '-translate-x-2 opacity-0 group-hover:translate-x-0 group-hover:opacity-60'
                    }`}
                  />
                </button>
              );
            })}
          </div>

          <div className="lg:col-span-6">
            <SpotlightCard active className="service-detail rounded-2xl p-7 sm:p-8">
              <Contour key={active.id} variant={Number(active.num)} />
              <div className="relative z-10">
                <div className="mb-4 flex items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
                  <div className="flex items-center gap-4">
                    <Fluffy placement="services" cue={activeId} className="-my-3 -ml-2 h-[108px] w-[104px]" />
                    <div>
                      <span className="service-index">Service / {active.num}</span>
                      <h3 className="font-display text-xl font-bold text-[var(--text)] sm:text-2xl">
                        {active.title}
                      </h3>

                    </div>
                  </div>
                </div>

                <AnimatePresence mode="wait">
                  <motion.div
                    key={active.id}
                    initial={{ opacity: 0, y: 10 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: -8 }}
                    transition={{ duration: 0.22, ease: [0.16, 1, 0.3, 1] }}
                  >
                    <p className="text-[15px] leading-relaxed text-[var(--muted)]">
                      {active.tagline}
                    </p>

                    <ul className="mt-5 space-y-2.5 border-t border-[var(--line)] pt-5 text-sm font-medium text-[var(--text)]">
                      {active.deliverables.map((item) => (
                        <li key={item} className="flex items-center gap-2.5">
                          <Check className="h-4 w-4 shrink-0 text-[var(--emerald)]" />
                          <span>{item}</span>
                        </li>
                      ))}
                    </ul>

                    <div className="mt-5 flex flex-wrap gap-1.5">
                      {active.stack.map((tech) => (
                        <span
                          key={tech}
                          className="rounded-md border border-[var(--line)] bg-[var(--bg-subtle)] px-2.5 py-1 font-mono text-[11px] font-medium text-[var(--muted)]"
                        >
                          {tech}
                        </span>
                      ))}
                    </div>

                    <div className="mt-6 flex flex-wrap items-center gap-3">
                      <Magnetic strength={0.22}>
                        {onSelectOffering ? (
                          <button
                            type="button"
                            onClick={() => onSelectOffering(active.title)}
                            className="btn-brand"
                          >
                            <span>Start this project</span>
                            <ArrowUpRight className="h-4 w-4" />
                          </button>
                        ) : (
                          <Link
                            href={`/contact?offering=${encodeURIComponent(active.title)}`}
                            className="btn-brand"
                          >
                            <span>Start this project</span>
                            <ArrowUpRight className="h-4 w-4" />
                          </Link>
                        )}
                      </Magnetic>
                    </div>
                  </motion.div>
                </AnimatePresence>
              </div>
            </SpotlightCard>
          </div>
        </div>
      </div>
    </section>
  );
}
