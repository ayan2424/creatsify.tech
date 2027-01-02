import { pageMetadata } from '@/lib/siteMetadata';
import { StudioScene } from '@/components/ui/StudioScene';
import { Measurement } from '@/components/Measurement';
import React from 'react';
import type { Metadata } from 'next';

export function generateMetadata(): Promise<Metadata> {
  return pageMetadata('/privacy',
    'Privacy Policy & Commercial Terms',
    'How Creatsify handles client data, project confidentiality, source code IP ownership, and direct Gumroad software licensing.',
  );
}

export default function PrivacyPage() {
  return (
    <article className="studio-width studio-page story-page">
      <StudioScene scene="privacy">
        <h1>Privacy &amp; terms</h1>
        <p className="mt-3 text-sm text-[var(--muted)]">
          Effective Date: {new Date().getFullYear()} · Creatsify Digital Agency
        </p>
      </StudioScene>

      <div className="policy-layout">
        <nav aria-label="On this page">
          <a href="#information">Data &amp; cookies</a>
          <a href="#ownership">Ownership</a>
          <a href="#licenses">Licenses</a>
          <a href="#deletion">Data requests</a>
        </nav>
        <div className="policy-text">
          <section id="information">
            <h2 className="font-display text-xl font-bold text-[var(--text)]">
              1. Information We Collect
            </h2>
            <p className="mt-2">
              When you submit a project inquiry, open a support ticket, leave a review, or message our live chat desk, we collect only the contact details and project specifications you explicitly submit. We never sell or rent client contact data to third parties.
            </p>
            <p className="mt-2">
              With your permission we measure page views, referral channels, approved campaign labels, device and
              browser families, approximate location when available, service choices and inquiries. We also count
              estimate starts, generated PDFs, submitted estimates, confirmed discovery bookings and interest in packages, chat, WhatsApp and checkout. Analytics exclude text entered into forms. A click does not confirm a sale. We group load time, input delay and layout shift measurements by device type for 28 days.
              We keep raw IP addresses and full URLs out of these reports. A visit ends after 30 minutes of
              inactivity. A 90-day preference cookie remembers your choice and a separate yes/no cookie estimates repeat visits.
              We respect Do Not Track and Global Privacy Control. You can change your choice here at any time.
            </p>
            <p className="mt-2">
              Staff can review a suggested brief completeness score based on the service, budget range and timing
              you provide. Staff make the final decision. Sending a brief does not subscribe you to email.
              Newsletter signup requires email confirmation. The optional checklist email is sent once and
              you can unsubscribe at any time.
            </p>
            <Measurement settings />
          </section>

          <section id="ownership">
            <h2 className="font-display text-xl font-bold text-[var(--text)]">
              2. Source Code &amp; Intellectual Property Ownership
            </h2>
            <p className="mt-2">
              For all custom agency engagements, upon completion of agreed milestones, 100% of custom-written source code, databases, and design assets transfer exclusively to the client with full commercial rights.
            </p>
          </section>

          <section id="licenses">
            <h2 className="font-display text-xl font-bold text-[var(--text)]">
              3. Direct Gumroad Commercial Software Licenses
            </h2>
            <p className="mt-2">
              Creatsify ready-made software platforms are licensed directly through our Official Gumroad Store. Each commercial license grants full white-label deployment rights for your business with first-party technical support through our Support Desk at <a className="text-link" href="/support">/support</a>.
            </p>
          </section>

          <section id="deletion">
            <h2 className="font-display text-xl font-bold text-[var(--text)]">
              4. Data Deletion &amp; Contact
            </h2>
            <p className="mt-2">
              You may request export or deletion of your inquiry or support records at any time by emailing <a className="text-link" href="mailto:hello@creatsify.tech">hello@creatsify.tech</a>.
            </p>
          </section>
        </div>
      </div>
    </article>
  );
}
