'use client';

import React, { useRef } from 'react';
import Link from 'next/link';
import { ArrowUpRight, PackageCheck, Truck, Warehouse } from 'lucide-react';
import { ProjectImage } from '@/components/ui/ProjectImage';
import { SpotlightCard } from '@/components/ui/SpotlightCard';
import { useReveal } from '@/components/ui/useReveal';
import type { ProjectItem } from '@/types/creatsify';
import { useHomeBlock } from './LayoutContext';

interface ReadyMadeSoftwareProps {
  products: ProjectItem[];
  onSelectOffering?: (offering: string, note?: string) => void;
  showBrowseAll?: boolean;
}

function EditionCard({ product, onSelectOffering, heading: Heading }: {
  heading: 'h2' | 'h3';
  product: ProjectItem;
  onSelectOffering?: ReadyMadeSoftwareProps['onSelectOffering'];
}) {
  const { slug, title, price, image_resolved, image_alt, checkout_mode, gumroad_url } = product;
  const full = slug === 'cheetah-enterprise';
  const available = product.available !== false && checkout_mode !== 'unavailable';
  const checkout = checkout_mode === 'direct' && gumroad_url;
  const inquiry = '/contact?kind=software_presale&offering=' + encodeURIComponent(slug);

  return (
    <SpotlightCard as="article" className="om-prod-card" aria-labelledby={slug + '-title'}>
      <Link href={'/portfolio/' + slug} className="edition-details" aria-label={'View details for ' + title} aria-describedby={slug + '-price'}>
        {image_resolved && (
          <div className="om-prod-media-frame">
            <ProjectImage variants={product.image_variants}
              sizes="(max-width: 740px) 90vw, (max-width: 1350px) 45vw, 596px"
              src={image_resolved}
              width={789}
              height={full ? 476 : 512}
              loading="lazy"
              alt={image_alt || ''}
              className="om-prod-img"
            />
          </div>
        )}
        <div className="edition-heading">
          <Heading id={slug + '-title'} className="om-prod-title">
            {title} <ArrowUpRight size={20} aria-hidden />
          </Heading>
          <span id={slug + '-price'} className="edition-price">{available ? price || 'Ask for pricing' : 'Unavailable'}</span>
        </div>
      </Link>

      <div className="om-prod-body">
        <p className="om-prod-desc">
          {full ? 'For teams running deliveries and warehouse operations.' : 'For courier teams focused on deliveries.'}
        </p>
        <dl className="edition-features">
          <div>
            <dt><Truck size={17} aria-hidden />Courier</dt>
            <dd>Rider assignment, tracking and cash on delivery</dd>
          </div>
          <div>
            <dt><Warehouse size={17} aria-hidden />Warehouse</dt>
            <dd>{full ? 'Included' : 'Not included'}</dd>
          </div>
          <div>
            <dt><PackageCheck size={17} aria-hidden />Picker role</dt>
            <dd>{full ? 'Included with the Flutter app' : 'Not included'}</dd>
          </div>
        </dl>

        <Link href={'/portfolio/' + slug + '#demo'} prefetch={false} className="text-link min-h-11"
          aria-label={'Try a sample delivery in ' + title}>Try a sample delivery <ArrowUpRight size={16} /></Link>

        {available && (
          <div className="om-prod-actions">
            {checkout ? (
              <a className="btn-brand" href={checkout} target="_blank" rel="noopener noreferrer"
                aria-label={'Buy on Gumroad · ' + title + ' (opens in a new tab)'}>
                Buy on Gumroad <ArrowUpRight size={16} aria-hidden />
              </a>
            ) : (
              <Link className="btn-brand" href={inquiry} aria-label={'Request license for ' + title}>
                Request license
              </Link>
            )}
            {onSelectOffering ? (
              <button className="btn-ghost" type="button" aria-label={'Customize ' + title}
                onClick={() => onSelectOffering(slug, `I’d like to customize ${title} for my business.`)}>
                Customize
              </button>
            ) : (
              <Link className="btn-ghost" href={inquiry + '&customize=1'} aria-label={'Customize ' + title}>
                Customize
              </Link>
            )}
          </div>
        )}
      </div>
    </SpotlightCard>
  );
}

export function ReadyMadeSoftwareSection({
  products,
  onSelectOffering,
  showBrowseAll = true,
}: ReadyMadeSoftwareProps) {
  const copy = useHomeBlock('products');
  const contact = useHomeBlock('contact');
  const sectionRef = useRef<HTMLElement>(null);
  useReveal(sectionRef, '.om-prod-card', 0, 16, .24, .05);

  if (!products.length) return null;

  return (
    <section ref={sectionRef} id="products" className="om-dark-showcase" aria-label="Courier software">
      <div className="wrap">
        {showBrowseAll && (
          <div className="om-showcase-header">
            <h2 className="om-sec-heading">{copy?.title || 'Ready-made software'}</h2>
            <p className="om-sec-sub">{copy?.subtitle || (products.length > 1
              ? 'Compare Cheetah and Cheetah Lite for your delivery team.'
              : 'Explore courier software for your delivery team.')}</p>
            <Link className="text-link" href="/software">Software and support <ArrowUpRight size={17} aria-hidden /></Link>
          </div>
        )}

        <div className="om-prod-grid">
          {products.map(product => (
            <EditionCard key={product.slug} product={product} heading={showBrowseAll ? 'h3' : 'h2'}
              onSelectOffering={contact?.active === false ? undefined : onSelectOffering} />
          ))}
        </div>
      </div>
    </section>
  );
}
