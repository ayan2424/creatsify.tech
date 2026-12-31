'use client';

import Newsletter from './Newsletter';
import React, { useState } from 'react';
import { Fluffy } from '@/components/ui/Fluffy';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { whatsappLink } from '@/lib/utils';
import { ArrowUpRight, ArrowUp, Globe2 } from 'lucide-react';
import { Magnetic } from '@/components/ui/Magnetic';
import { ScrollReveal } from '@/components/ui/ScrollReveal';

interface FooterProps {
  contact: import('@/types/creatsify').SiteConfig;
  footerProducts: Array<{ slug: string; title: string; price?: string | null }>;
}

const journeys: Record<string, [string, string, string, string]> = {
  about: ['Meet our work', 'See how our team designs stores, dashboards and mobile apps.', 'Explore projects', '/portfolio'],
  services: ['See the results', 'Browse projects by service and try available demos.', 'Find an example', '/portfolio'],
  portfolio: ['Have a similar idea?', 'Tell us which project caught your eye and what you would change.', 'Discuss a project', '/contact'],
  software: ['Need a custom version?', 'Share your preferred product and the changes you need.', 'Discuss customization', '/contact?kind=software_presale&offering=Customize+Ready-Made+Software'],
  packages: ['Between two packages?', 'Send us your priorities for a tailored estimate.', 'Request an estimate', '/contact'],
  reviews: ['Explore the work', 'See the products and services behind the feedback.', 'View projects', '/portfolio'],
  blog: ['Plan your next build', 'Compare deliverables before you set your budget.', 'Compare packages', '/packages'],
  support: ['Track your request', 'Sign in to follow your tickets and share updates.', 'Client portal', '/client'],
  privacy: ['Questions about data?', 'Send a privacy or account request to the support team.', 'Contact support', '/support'],
};

export function Footer({ contact, footerProducts }: FooterProps) {
  function returnToTop(event: React.MouseEvent<HTMLAnchorElement>) {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const main = document.getElementById('top');
    if (!main) return;
    event.preventDefault();
    main.focus({ preventScroll: true });
    window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
    if (location.hash) history.replaceState(history.state, '', location.pathname + location.search);
  }
  const [footerGreeting, setFooterGreeting] = useState(0);
  const path = usePathname();
  const [heading, description, label, destination] = journeys[path.split('/')[1]] ??
    ['Ready to build?', 'Tell us what you need for a plan, timeline and quote.', 'Start a project', '/contact'];
  const year = new Date().getFullYear();
  const waHref = whatsappLink(
    contact.whatsapp_number,
    'Hello! I would like to discuss a project or package with Creatsify Digital Agency.'
  );

  return (
    <footer className="om-footer studio-footer">
      <div className="wrap">
        {path !== '/' && path !== '/contact' && <ScrollReveal y={26}>
          <div className="om-ft-cta-box">
            <div className="om-ft-cta-left">
              <h2 className="om-ft-cta-title">{heading}</h2>
              <p className="om-ft-cta-desc">
                {description}
              </p>

            </div>
            <div className="om-ft-cta-right">
              <Fluffy placement="footer" cue={footerGreeting} className="mx-auto mb-1 h-[126px] w-[126px]" />
              <Magnetic>
                <Link
                  className="om-btn-gold"
                  href={destination}
                  onMouseEnter={() => setFooterGreeting((n) => n + 1)}
                  onFocus={() => setFooterGreeting((n) => n + 1)}
                >
                  <span>{label}</span><ArrowUpRight size={17} aria-hidden />
                </Link>
              </Magnetic>
              {waHref && <a
                className="om-ft-wa-btn"
                href={waHref}
                target="_blank"
                rel="noopener noreferrer"
              >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                  <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01C17.28 3.03 14.79 2 12.04 2z" />
                </svg>
                <span>Chat on WhatsApp</span>
              </a>}
            </div>
          </div>
        </ScrollReveal>}

        <nav className="om-ft-main-grid" aria-label="Footer">
          <div className="om-ft-col">
            <h3 className="om-ft-col-title">Studio</h3>
            <ul className="om-ft-links">
              <li><Link href="/about">About Creatsify</Link></li>
              <li><Link href="/portfolio">Our work</Link></li>
              <li><Link href="/packages">Packages &amp; pricing</Link></li>
              <li><Link href="/reviews">Client reviews</Link></li>
              <li><Link href="/blog">Studio notes</Link></li>
              <li><Link href="/support">Client support</Link></li>
              <li><Link href="/client">Client portal</Link></li>
            </ul>
          </div>

          <div className="om-ft-col">
            <h3 className="om-ft-col-title">Services</h3>
            <ul className="om-ft-links">
              <li><Link href="/services#custom-web-development">Web development</Link></li>
              <li><Link href="/services#mobile-app-development">Mobile apps</Link></li>
              <li><Link href="/services#website-redesign-modernization">Website redesign</Link></li>
              <li><Link href="/services#saas-product-engineering">SaaS development</Link></li>
              <li><Link href="/services#ecommerce-online-stores">E-commerce</Link></li>
              <li><Link href="/services#search-engine-optimization-seo">SEO</Link></li>
              <li><Link href="/services#social-media-marketing-ads">Social ads</Link></li>
              <li><Link href="/services#branding-logo-graphic-design">Brand identity</Link></li>
            </ul>
          </div>

          <div className="om-ft-col">
            <h3 className="om-ft-col-title">Software</h3>
            <ul className="om-ft-links">
              {footerProducts.slice(0, 3).map((ftp) => (
                <li key={ftp.slug}>
                  <Link href={`/portfolio/${ftp.slug}`}>
                    {ftp.title}
                    {ftp.price ? (
                      <>
                        {' '}
                        <span className="om-ft-price">{ftp.price}</span>
                      </>
                    ) : null}
                  </Link>
                </li>
              ))}
              <li>
                <Link href="/contact?kind=custom_tailoring&offering=Customize+Ready-Made+Software">
                  Customization
                </Link>
              </li>
              <li>
                <Link href="/software">All products</Link>
              </li>
            </ul>
          </div>

          <div className="om-ft-col footer-connect">
            <h3 className="om-ft-col-title">Get in touch</h3>
            <Link href="/contact" className="footer-inquiry">Let’s talk <ArrowUpRight /></Link>
            {waHref && <a href={waHref} target="_blank" rel="noopener noreferrer">WhatsApp <ArrowUpRight size={16}/></a>}
            {contact.email && <a href={'mailto:' + contact.email}>{contact.email}</a>}
            {contact.linkedin && <a href={contact.linkedin}>LinkedIn <ArrowUpRight size={16}/></a>}
            {contact.instagram && <a href={contact.instagram}>Instagram <ArrowUpRight size={16}/></a>}
            <span><Globe2 size={16}/> {contact.location || 'Working worldwide'}</span>
            {contact.hours && <span>{contact.hours}</span>}
          </div>
        </nav>

        <Newsletter/>
        <Link className="footer-wordmark" href="/" aria-label="Creatsify home">
          <img src="/assets/brand/creatsify-logo-dark.svg" width="4935" height="1645" loading="lazy" alt="Creatsify" />
        </Link>
        <div className="om-ft-bottom-bar">
          <span>&copy; {year} {contact.credit || contact.name}</span>
          <Link href="/privacy">Privacy &amp; terms</Link>
          <a className="om-ft-top-btn" href="#top" onClick={returnToTop}>Back to top <ArrowUp size={15}/></a>
        </div>
      </div>
    </footer>
  );
}
