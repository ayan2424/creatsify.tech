'use client';

import { useHomeBlock } from './LayoutContext';

import { ArrowDownRight, Check, Clock3, CodeXml, PenTool, TrendingUp } from 'lucide-react';
import { StudioScene } from '@/components/ui/StudioScene';
import React, { useState } from 'react';
import Link from 'next/link';
import { AnimatePresence, motion } from 'motion/react';
import type { PackageItem } from '@/types/creatsify';
import dynamic from 'next/dynamic';

import { Contour } from '@/components/ui/Contour';
import { SpotlightCard } from '@/components/ui/SpotlightCard';

interface PackagesAndEstimatorProps {
  standalone?: boolean;
  packagesByTrack: Record<string, PackageItem[]>;
  onSelectOffering?: (offering: string, note?: string) => void;
  showEstimator?: boolean;
  compact?: boolean;
  showCompareButton?: boolean;
}

const TRACK_TABS = [
  { key: 'dev', icon: CodeXml, label: 'Web, app & SaaS' },
  { key: 'design', icon: PenTool, label: 'Brand & redesign' },
  { key: 'growth', icon: TrendingUp, label: 'SEO & paid ads' },
];

const ScopeEstimator = dynamic(() => import('../ScopeEstimator'));

export function PackagesAndEstimatorSection({
  standalone = false,
  packagesByTrack,
  onSelectOffering,
  showEstimator = true,
  showCompareButton = true,
}: PackagesAndEstimatorProps) {
  const copy = useHomeBlock('packages');
  const [activeTrack, setActiveTrack] = useState<string>('dev');
  const [selection, select] = useState<{ id:number }>();
  const trackPackages = packagesByTrack[activeTrack] || [];

  return (
    <section id="packages" className="ag-packages-sec">
      <div className="wrap">
        <div className="om-sec-center">
          {standalone ? (
            <StudioScene scene="packages">
              <h1>{copy?.title || 'Project pricing'}</h1>
              <p className="om-sec-sub">{copy?.subtitle || 'Compare packages or build an estimate for your project.'}</p>
              {showEstimator && <a href="#scopeEstimator" className="text-link mt-5">Build an estimate <ArrowDownRight size={17} /></a>}
            </StudioScene>
          ) : (
            <>
              <h2 className="om-sec-heading">{copy?.title || 'Project pricing'}</h2>
              <p className="om-sec-sub">{copy?.subtitle || 'Pick a package or estimate the cost of combining services.'}</p>
            </>
          )}

          <div
            className="om-filter-bar ag-pkg-tabs"
            style={{ marginTop: '26px' }}
            role="group"
            aria-label="Service Package Tracks"
          >
            {TRACK_TABS.map((tab) => {
              const active = activeTrack === tab.key;
              return (
                <button
                  key={tab.key}
                  type="button"
                  onClick={() => setActiveTrack(tab.key)}
                  className={`om-filter-pill relative${active ? ' active' : ''}`}
                  aria-pressed={active}
                >
                  {active && (
                    <motion.span
                      layoutId="pkg-active-underline"
                      transition={{ type: 'spring', stiffness: 420, damping: 32 }}
                      className="pointer-events-none absolute inset-x-0 bottom-0 h-0.5 bg-[var(--accent)]"
                    />
                  )}
                  <tab.icon size={17} aria-hidden /><span className="relative z-10">{tab.label}</span>
                </button>
              );
            })}
          </div>
        </div>

        <AnimatePresence mode="wait">
          <motion.div
            key={activeTrack}
            initial={{ opacity: 0, y: 12 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -8 }}
            transition={{ duration: 0.25, ease: [0.16, 1, 0.3, 1] }}
            className="ag-pkg-grid active"
            data-pkg-panel={activeTrack}
          >
            {trackPackages.map((pkg, index) => {
              const isPop = Boolean(pkg.is_popular);
              const selectVal = `${pkg.title} (${pkg.price_label})`;
              const cycle = pkg.billing_cycle ? `/${pkg.billing_cycle.replace(/^\//, '')}` : '';

              return (
                <SpotlightCard
                  as="article"
                  active={isPop}
                  key={pkg.slug || pkg.id}
                  className={`ag-pkg-card !overflow-visible${isPop ? ' popular' : ''}`}
                >
                  <Contour variant={index} />
                  {isPop && (
                    <div className="ag-pkg-pop-ribbon">
                      {(pkg.tier_badge || 'MOST POPULAR').toUpperCase()}
                    </div>
                  )}

                  <div className="relative z-10 flex flex-1 flex-col">
                    <div className="ag-pkg-head">
                      <div className="ag-pkg-top-meta">
                        <span className="ag-pkg-tier-cat">{TRACK_TABS.find(track => track.key === activeTrack)?.label}</span>
                        {pkg.delivery_time && (
                          <span className="ag-pkg-delivery-pill">
                            <Clock3 size={14} aria-hidden />
                            {pkg.delivery_time}
                          </span>
                        )}
                      </div>
                      <h3 className="ag-pkg-tier">{pkg.title}</h3>
                      <div className="ag-pkg-price tabular-nums">
                        {pkg.price_label}
                        <span>{cycle}</span>
                      </div>
                      {pkg.subtitle && <p className="ag-pkg-sub">{pkg.subtitle}</p>}
                    </div>

                    <ul className="ag-pkg-list">
                      {pkg.features_list.map((fItem) => (
                        <li key={fItem}><Check size={16} aria-hidden />{fItem}</li>
                      ))}
                    </ul>

                    {showEstimator ? (
                      <a href="#scopeEstimator" data-package-choice
                        onClick={() => select({ id:Number(pkg.id) })}
                        className={isPop ? 'om-btn-gold' : 'om-btn-glass'}
                        style={{ width:'100%', justifyContent:'center', marginTop:'auto' }}>
                        <Check size={16} /> {pkg.cta_text || 'Select Package'}
                      </a>
                    ) : onSelectOffering ? (
                      <button
                        data-package-choice
                        type="button"
                        onClick={() =>
                          onSelectOffering(
                            selectVal,
                            `Hello Creatsify! I am interested in: ${selectVal}. Please share the next steps.`
                          )
                        }
                        className={isPop ? 'om-btn-gold' : 'om-btn-glass'}
                        style={{ width: '100%', justifyContent: 'center', marginTop: 'auto', cursor: 'pointer' }}
                      >
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                          <polyline points="20 6 9 17 4 12" />
                        </svg>
                        <span>{pkg.cta_text || 'Select Package'}</span>
                      </button>
                    ) : (
                      <Link
                        data-package-choice
                        href={`/contact?offering=${encodeURIComponent(selectVal)}`}
                        className={isPop ? 'om-btn-gold' : 'om-btn-glass'}
                        style={{ width: '100%', justifyContent: 'center', marginTop: 'auto' }}
                      >
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                          <polyline points="20 6 9 17 4 12" />
                        </svg>
                        <span>{pkg.cta_text || 'Select Package'}</span>
                      </Link>
                    )}
                  </div>
                </SpotlightCard>
              );
            })}
          </motion.div>
        </AnimatePresence>

        {showCompareButton && (
          <div style={{ textAlign: 'center', marginTop: '28px' }}>
            <Link href="/packages#scopeEstimator" className="om-btn-glass">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
              </svg>
              <span>Build a custom bundle</span>
            </Link>
          </div>
        )}

        {showEstimator && (
          <div id="scopeEstimator" className="mt-11" tabIndex={-1}>
            <ScopeEstimator selection={selection} />
          </div>
        )}
      </div>
    </section>
  );
}
