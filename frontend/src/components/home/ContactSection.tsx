'use client';

import { useHomeBlock } from './LayoutContext';

import { DiscoveryLink, ProjectCapacity } from '@/components/Discovery';
import { BriefChecklist } from './BriefChecklist';
import { StudioScene } from '@/components/ui/StudioScene';
import React, { useEffect, useRef, useState } from 'react';
import { AnimatePresence, motion } from 'motion/react';
import { useReveal } from '@/components/ui/useReveal';
import { Plus, Send } from 'lucide-react';
import type { PackageItem, ProjectItem } from '@/types/creatsify';
import { useIntakeGuard } from '@/components/ui/IntakeGuard';
import { fetchClientCsrfToken } from '@/lib/api';
import { whatsappLink } from '@/lib/utils';
import { Magnetic } from '@/components/ui/Magnetic';


interface ContactSectionProps {
  products: ProjectItem[];
  whatsappNumber: string;
  standalone?: boolean;
  packagesByTrack: Record<string, PackageItem[]>;
  revision?: number;
  preselectedOffering?: string;
  preselectedMessage?: string;
}

const FAQS = [
  {
    q: 'Do I own the source code and brand files?',
    a: "Yes. Every custom website, app and design system comes with the full source code and commercial rights, so you're never locked in.",
  },
  {
    q: 'Can you customize your ready-made platforms for us?',
    a: 'Yes. Ask us about a Cheetah or Cheetah Lite license. We can rebrand the platform, add features and connect your local payment and shipping services.',
  },
  {
    q: 'How do payments work for custom projects?',
    a: "We work in milestones. You review progress on a staging site at each stage and pay for a milestone once you're happy with it.",
  },
];

export function ContactSection({
  whatsappNumber,
  products,
  standalone = false,
  packagesByTrack,
  revision = 0,
  preselectedOffering = '',
  preselectedMessage = '',
}: ContactSectionProps) {
  const copy = useHomeBlock('contact');
  const sectionRef = useRef<HTMLElement>(null);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [budget, setBudget] = useState('');
  const [timeline, setTimeline] = useState('');
  const licenses = products.filter(p => p.available !== false).map(p => ({
    product: p,
    label: p.title + ' License' + (p.price ? ' (' + p.price + ')' : ''),
  }));
  // Bookmarks from the old form include the old price in their option label.
  const query = preselectedOffering.replace(/\s+license(?:\s+\(.*\))?$/i, '').toLowerCase();
  const match = licenses.find(({ product: p }) =>
    [p.title.toLowerCase(), p.slug, p.slug.replaceAll('-', ' ')].includes(query));
  const requested = match?.label ?? (/\blicense\b/i.test(preselectedOffering) ||
    products.some(p => p.title.toLowerCase() === query || p.slug === query)
    ? 'Customize Ready-Made Software For My Business' : preselectedOffering);
  const [projectType, setProjectType] = useState(requested || 'Custom Web Development');
  const selected = licenses.find(item => item.label === projectType)?.product;
  const [customOptions, setCustomOptions] = useState<string[]>([]);
  const [message, setMessage] = useState(preselectedMessage || '');
  const [honeypot, setHoneypot] = useState('');
  const guard = useIntakeGuard();
  const [submitting, setSubmitting] = useState(false);
  const [status, setStatus] = useState<{ type: 'success' | 'error'; text: string } | null>(null);
  const [openFaq, setOpenFaq] = useState<number>(0);

  const allPackageOptions = Object.values(packagesByTrack)
    .flat()
    .map((p) => `${p.title} (${p.price_label})`);

  useReveal(sectionRef, '.om-contact-left, .om-contact-form', 0, 24, .65, .12);

  useEffect(() => {
    if (!requested) return;
    setProjectType(requested);
    const knownStatic = [
      'Custom Web Development',
      'Mobile App Development (Flutter & Dart)',
      'Website Redesign & Modernization',
      'SaaS Product Engineering',
      'Search Engine Optimization (SEO)',
      'Social Media Marketing & Paid Ads',
      'Branding, Logo & Graphic Design',
      'E-Commerce & Online Store Build',
      'Customize Ready-Made Software For My Business',
      ...licenses.map(item => item.label),
      'Free Website, UX & SEO Teardown Audit',
      ...allPackageOptions,
    ];
    if (!knownStatic.includes(requested)) {
      setCustomOptions((prev) =>
        prev.includes(requested) ? prev : [requested, ...prev]
      );
    }
  }, [requested, revision]);

  const previousDraft = useRef(preselectedMessage);
  useEffect(() => {
    if (!revision) return;
    const old = previousDraft.current;
    previousDraft.current = preselectedMessage;
    setStatus(null);
    setMessage(current => {
      if (!current || current === old) return preselectedMessage;
      if (old && current.startsWith(old + '\n\n')) return preselectedMessage + current.slice(old.length);
      if (!preselectedMessage || current.startsWith(preselectedMessage)) return current;
      return preselectedMessage + '\n\n' + current;
    });
  }, [preselectedMessage, revision]);

  const waHref = whatsappLink(
    whatsappNumber,
    `Hello! I would like to discuss ${projectType} with Creatsify Digital Agency.`
  );

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (submitting || guard.blocked) return;
    setSubmitting(true);
    setStatus(null);

    try {
      const csrf = await fetchClientCsrfToken();
      if (!csrf) throw new Error('Session unavailable');
      const res = await fetch('/api/contact', {
        method: 'POST',
        credentials: 'include',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-Token': csrf,
        },
        body: JSON.stringify({
          ...guard.fields(),
          _csrf_token: csrf,
          _hp_check: honeypot,
          name,
          email,
          phone,
          project_type: projectType,
          budget,
          timeline,
          product_id: selected?.id,
          product_price: selected?.price ?? undefined,
          inquiry_kind: projectType.toLowerCase().includes('license')
            ? 'software_presale'
            : 'custom_service',
          message,
        }),
      });
      const json = await res.json();
      if (res.ok && json?.success) {
        guard.accepted();
        setStatus({
          type: 'success',
          text: json.message || 'Proposal brief received! Our team will reply within 24 hours.',
        });
        setName('');
        setEmail('');
        setPhone('');
        setBudget('');
        setTimeline('');
        setMessage('');
      } else {
        setStatus({
          type: 'error',
          text: json?.error || 'Could not submit your inquiry. Please verify your fields and retry.',
        });
      }
    } catch {
      setStatus({
        type: 'error',
        text: 'Your brief is still here. Check your connection and send it again.',
      });
    } finally {
      guard.reset();
      setSubmitting(false);
    }
  };

  return (
    <section ref={sectionRef} id="contact" className="om-contact-sec">
      <div className="wrap om-contact-wrap">
        <div className="om-contact-left">
          {standalone ? (
            <StudioScene scene="contact" compact feedback={status?.type}>
              <h1>{copy?.title || 'Start a project'}</h1>
              <p className="om-sec-sub">{copy?.subtitle || 'Tell us what you need and when you want to launch.'}</p>
            </StudioScene>
          ) : (
            <>
              <h2 className="om-sec-heading">{copy?.title || 'Start a project'}</h2>
              <p className="om-sec-sub">{copy?.subtitle || 'Tell us what you need and when you want to launch.'}</p>
            </>
          )}
          {standalone && <ProjectCapacity />}
          <BriefChecklist contact={!!(name.trim() && email.trim())}
            service={!!projectType} details={!!message.trim()} />
          {standalone && (
            <details className="my-5 text-sm leading-7">
              <summary className="cursor-pointer font-semibold">Project planning checklist</summary>
              <ol className="my-3 list-decimal pl-5">
                <li>Who will use it and what should they be able to do?</li>
                <li>Which features must be ready for launch?</li>
                <li>What budget range and deadline should we plan around?</li>
                <li>Who approves the work and how will you measure success?</li>
              </ol>
              <a className="underline" href="#form">Write your brief</a>
            </details>
          )}
          {standalone && <p className="my-5 text-sm leading-7">
            Already bought software? <a href="/support" className="underline">Open a support ticket</a>
          </p>}
          {waHref ? <div className="om-whatsapp-card">
            <a
              href={waHref}
              target="_blank"
              rel="noopener noreferrer"
              className="om-wa-btn"
              id="homeWaDynamicLink"
            >
              <span className="om-wa-btn-lead">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                  <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01C17.28 3.03 14.79 2 12.04 2z" />
                </svg>
                <span>Message us on WhatsApp</span>
              </span>
            </a>
          </div> : null}

        </div>

        <form id="form" tabIndex={-1} aria-label="Review your project brief" className="om-contact-form" onSubmit={handleSubmit}>
          <input
            type="text"
            name="_hp_check"
            value={honeypot}
            onChange={(e) => setHoneypot(e.target.value)}
            style={{ display: 'none' }}
            tabIndex={-1}
            autoComplete="off"
            aria-hidden="true"
          />

          <div className="ag-form-head">
            <strong>Request a proposal</strong>
            <span>We reply within 24 hours &bull; Your details stay private</span>
          </div>

          {status && (
            <motion.div
              initial={{ opacity: 0, y: -6 }}
              animate={{ opacity: 1, y: 0 }}
              role="status"
              style={{
                padding: '12px 14px',
                borderRadius: '12px',
                fontSize: '13.5px',
                marginBottom: '12px',
                border:
                  status.type === 'success'
                    ? '1px solid rgba(16,185,129,0.4)'
                    : '1px solid rgba(244,63,94,0.4)',
                background:
                  status.type === 'success'
                    ? 'rgba(16,185,129,0.12)'
                    : 'rgba(244,63,94,0.12)',
                color: status.type === 'success' ? '#10b981' : '#fb7185',
              }}
            >
              {!standalone && <img className="mr-2 inline-block" width={44} height={44} alt=""
                src={'/fluffy/poster-' + (status.type === 'success' ? 'wave' : 'think') + '.webp?v=7.4'} />}
              {status.text}
              {status.type === 'success' && <DiscoveryLink />}
            </motion.div>
          )}

          <label>
            Your name
            <input
              name="name"
              required
              autoComplete="name"
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="John Doe"
            />
          </label>
          <label>
            Your email
            <input
              name="email"
              type="email"
              required
              autoComplete="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="john@company.com"
            />
          </label>
          <label>
            Phone or WhatsApp (optional)
            <input
              name="phone"
              type="tel"
              value={phone}
              onChange={(e) => setPhone(e.target.value)}
              placeholder="+1 555 123 4567"
              autoComplete="tel"
            />
          </label>
          <label>
            Service or Package Needed
            <select
              name="project_type"
              id="homeProjectTypeSelect"
              value={projectType}
              onChange={(e) => setProjectType(e.target.value)}
            >
              {customOptions.map((opt) => (
                <option key={opt} value={opt}>
                  {opt}
                </option>
              ))}
              <optgroup label="Agency Service Packages">
                <option value="Custom Web Development">Custom web development</option>
                <option value="Mobile App Development (Flutter & Dart)">Mobile app (iOS &amp; Android)</option>
                <option value="Website Redesign & Modernization">Website redesign</option>
                <option value="SaaS Product Engineering">SaaS product or web portal</option>
                <option value="Search Engine Optimization (SEO)">SEO</option>
                <option value="Social Media Marketing & Paid Ads">Social media &amp; paid ads</option>
                <option value="Branding, Logo & Graphic Design">Branding &amp; logo design</option>
                <option value="E-Commerce & Online Store Build">E-commerce store</option>
              </optgroup>
              {allPackageOptions.length > 0 && (
                <optgroup label="Package Tiers">
                  {allPackageOptions.map((opt) => (
                    <option key={opt} value={opt}>
                      {opt}
                    </option>
                  ))}
                </optgroup>
              )}
              <optgroup label="Ready-Made Software (Buy or Customize)">
                <option value="Customize Ready-Made Software For My Business">
                  Customize a ready-made platform
                </option>
                {licenses.map(({ product, label }) => (
                  <option key={product.id} value={label}>{label}</option>
                ))}
              </optgroup>
              <optgroup label="Free Audit">
                <option value="Free Website, UX & SEO Teardown Audit">
                  Free 15-minute website &amp; SEO review
                </option>
              </optgroup>
            </select>
          </label>
          <details>
            <summary className="cursor-pointer py-2 text-sm font-semibold">Budget and timing (optional)</summary>
            <label>
              Budget range and currency
              <input name="budget" value={budget} maxLength={50} placeholder="e.g. USD 2,000–3,000"
                onChange={(e) => setBudget(e.target.value)} />
            </label>
            <label>
              Target launch
              <input name="timeline" value={timeline} maxLength={80} placeholder="e.g. In six weeks"
                onChange={(e) => setTimeline(e.target.value)} />
            </label>
          </details>
          <label>
            Project details &amp; goals
            <textarea
              name="message"
              id="homeProjectMessage"
              rows={4}
              required
              value={message}
              onChange={(e) => setMessage(e.target.value)}
              placeholder="Tell us about your project, goals, target timeline, or any specific requirements..."
            />
          </label>
          {guard.widget}
          <Magnetic strength={0.15} className="w-full">
            <button
              className="om-btn-gold"
              type="submit"
              disabled={submitting || guard.blocked}
              style={{ width: '100%', justifyContent: 'center', border: 'none', cursor: 'pointer' }}
            >
              <Send size={16} />
              <span>{submitting ? 'Sending brief...' : 'Send your brief'}</span>
            </button>
          </Magnetic>
        </form>
      </div>
      <section className="wrap brief-questions" aria-labelledby="project-faq">
        <h2 className="om-sec-heading" id="project-faq">Common questions</h2>
          <div className="ag-faq-mini">
            {FAQS.map((faq, idx) => {
              const isOpen = openFaq === idx;
              return (
                <div
                  key={faq.q}
                  className="overflow-hidden rounded-[14px] border border-[var(--line)] bg-[var(--surface)] transition-colors hover:border-[var(--line-strong)]"
                >
                  <button
                    type="button"
                    onClick={() => setOpenFaq(isOpen ? -1 : idx)}
                    aria-expanded={isOpen}
                    className="flex w-full items-center justify-between gap-3 px-4 py-3.5 text-left font-display text-[13.5px] font-bold text-[var(--text)] cursor-pointer"
                  >
                    <span>{faq.q}</span>
                    <Plus
                      className={`h-4 w-4 shrink-0 text-[var(--accent)] transition-transform duration-200 ${
                        isOpen ? 'rotate-45' : ''
                      }`}
                    />
                  </button>
                  <AnimatePresence initial={false}>
                    {isOpen && (
                      <motion.div
                        key="answer"
                        initial={{ height: 0, opacity: 0 }}
                        animate={{ height: 'auto', opacity: 1 }}
                        exit={{ height: 0, opacity: 0 }}
                        transition={{ duration: 0.24, ease: [0.16, 1, 0.3, 1] }}
                        className="overflow-hidden"
                      >
                        <p className="px-4 pb-4 text-[13px] leading-relaxed text-[var(--muted)]">
                          {faq.a}
                        </p>
                      </motion.div>
                    )}
                  </AnimatePresence>
                </div>
              );
            })}
          </div>
      </section>
    </section>
  );
}
