# Where to resume

**Version 1.27 · Next P10.1 · Latest implementation P9.3A**

Repeat checks exposed a desktop footer shift of 0.206 during page loading and a WebP error that could precede hydration. Reserved a full viewport for the loading state and detect failed sources on mount. Retested mobile, desktop and early WebP failure twice. The image test now requires layout shift below 0.1.

Homepage publishers can schedule one expiring announcement. A Super Admin controls the optional maintenance view for up to 24 hours. Shared preview is private until saved. Tested permissions, stale edits, expiry, dismissal and removal. During local maintenance the admin, client, release, public API and callback handler remained reachable. Checked sharing and structured facts for four local projects. This is a public page view with normal HTTP responses, not an API shutdown. No production maintenance activated. Clear any scheduled window before rollback.

Review [P9](phases/P9.md) before [P10](phases/P10.md). P9.1 needs two approved case studies. P8.3 needs seller verification and test events. The owner has no listings yet. Prepare both Gumroad listings after P12.

P0–P7 website and V7 code releases have shipped. Review the external evidence before closing acceptance. Six acceptance checks remain open for external evidence (P0.2, P0.5, P0.6, P0.8, P1.3 and P7.1).

1. Review [history](CHANGELOG.md), [decisions](DECISIONS.md), the [English](MASTER-PLAN-EN.md) and [Roman Urdu](MASTER-PLAN-ROMAN-URDU.md) plans and the [P9 checklist](phases/P9.md). Resume at the [P10 checklist](phases/P10.md) after review.
2. Use local fixtures for edits, staff access checks and outbound adapters. Live guest checks do not establish authenticated access, aaPanel deployment SHA, backup recoverability, cron execution or provider readiness. Record these separately in P0.7 and P0.8.
3. Record release evidence here and in history. Keep the next ID, plan statuses, checklist and roadmap counts aligned. Run `node --test tests/plans.test.mjs` and `node tools/check-plans.mjs --staged` from the repository root.

## P7 progress

- P7.1 — First load JS 234 to 192 kB. Checked 21 paths and eight widths. Local Lighthouse LCP 5.6 s, CLS 0. Consent-based field measurement shipped. Physical phones, GPU frame rates and field p75 pending. Baseline `7a451dc`.

- P7.2 — All 24 automated axe route checks passed. Verified chart announcements, table mode, focus return, reduced motion and 200% equivalent reflow. Physical assistive technology review remains separate. Baseline `48a140a`.

- P7.3 — Clean install and npm audit passed. Report-only CSP checked on seven local surfaces including Fluffy. Retain only daily directive counts and sanitized incident logs. Review production reports before opt-in enforcement. Baseline `b94e5ba`.

- P7.4 — Local staging restored 105 tables and 897 rows in 1.12 s. Tested retention, separate keys, uploads, corruption rejection and mocked S3 failures. Real bucket access and production rotation were not used. Baseline `817b55f`.

- P7.5 — Tested route alerts, deduplication, recovery, expiry thresholds and a clean fixture revert. 23 preflight checks passed. Schedule the monitor externally. The local worker was idle and direct TLS expiry is unverified behind the proxy. Baseline `f120727`.

- P7.6 — Owner change in version 1.4. Unified trend and breakdown chart view toggles into one shared compact icon toolbar with vertical separator, arrow-key navigation, persisted breakdown mode, and anchored hint tooltips. Checked eight widths in both themes, keyboard controls, modal expand and local full-stack smoke routes. Baseline `29974e8`.

- P7.7 — Integrated the latest ledger and outcomes changes. Tested 11 chart groups across the overview and analytics, direct filters and export controls, keyboard and saved views, and payment and backup form values. Checked eight widths in both themes with sample traffic. Baseline `f3b7ddd`.

- P7.8 — Straightened the ear cups from 9.82 degrees to level, reduced span by 7.18 percent and reshaped 55 microphone rings. Verified the two new Drive files by SHA-256, all 27 clips, six web models, five preview poses, animated loops, mobile tap, pause, WebGL recovery and remount. The face was preserved. Baseline `4b5373e`.

- P7.9 — V7.2 smooths the double ridge at the shirt hem, tucks the torso inside and curves the lashes with a gentle cheek lift through the blink. Verified the Blender and GLB edits, both Drive checksums, 27 clips, six web models, greeting loops, five poses and mobile browser emulation including recovery after WebGL context loss. Baseline `952ec7e`.

- P7.10 — Reviewed 198 renders across 27 clips and a full turn at three elevations. Measured skinned bounds over 1,397 samples. Anchored camera scale at the soles, reduced unnecessary zoom changes and added a soft contact shadow that fades in the air. The V7.2 source rig is unchanged. Baseline `619d9f9`.

- P7.11 — The faded signature reveals the original artwork under the pointer or touch. Keyboard focus reveals the full logo. Motion preferences and the home link remain intact. Baseline `f43b473`.

- P7.12 — A shared sticky stage replaces stacked cards on the homepage and portfolio. Native scrolling changes the project in depth. Left and right rails select services and projects, with direct case study links. Baseline `4ac7572`.

- P7.13 — All Next.js routes inherit a single select treatment. The indicator sits inside the field with dedicated text space and mirrors for right-to-left content. Multiple selection, listboxes and forced colors retain browser affordances. Baseline `052af8d`.

- P7.14 — Added an interactive four-step process illustration, aligned software and pricing headings, improved project guide choices and connected a brief checklist to the contact form. Tested both themes at five widths, pricing changes, field focus and the guide handoff. Baseline `fc4b26a`.

- P7.15 — Services, About, Software, Packages, Reviews, Support and Contact share responsive lighting and their own Fluffy reactions. Service navigation follows the visible section. Support forms fit narrow screens and the example scrolls independently. Baseline `eee2d3d`.

- P7.16 — Give case studies, the journal, articles and privacy the same interactive scenes. Add clearer demo, licensing and brief actions, safe formatting for published stories, privacy shortcuts and a responsive lost-page illustration. Fit the standalone work stage below navigation without counting its height twice. Load case studies on demand instead of prefetching every hidden project. Baseline `97aec29`.

- P7.17 — Refine navigation, analytics, login, inbox, security, CRM details and shared surfaces across the 30 staff modules. Mobile tables present records with a dedicated sorting dialog, labelled selection and conditional pagination. Keep desktop column sizing and pinning. Baseline `25b2a79`.

- P7.18 — Give sign-in and all six client views shared artwork, rounded cards, light and dark themes, password visibility controls and direct links between related tasks. Use a three-column phone menu with two balanced rows. Baseline `2d7a905`.

## P6 progress

- P6.1 — Captured 17 routes in both themes. Fixed the 578 px mobile overflow on missing pages and tested keyboard entry and recovery at eight widths. See docs/portfolio-audit.md. Baseline `f7e8843`.

- P6.2 — Default order puts software after work and questions after the form. Preserved published layouts. Tested repeat visits, poster fallback, both paw links and calls to action at eight widths. Baseline `f02fc6d`.

- P6.3 — Tested responsive previews, keyboard containment, Escape, focus return, parallax and reduced motion. Before views are labelled wireframe studies. No historical client screenshots were supplied. Baseline `85c4171`.

- P6.4 — Added page-specific next steps, sign-in guidance and error boundaries. Checked direct entry, quick back navigation, responsive layout and offline retry. No production outage was induced. Baseline `3ac18a6`.

- P6.5 — Tested draft isolation, scheduled publication, cancellation, rollback, hidden work, opt-in profiles and eight editor widths. Added menu, logo and credit controls, image optimization and alt text. Production worker timing remains unverified. Baseline `32c2f7a`.

- P6.3A — Owner change in version 1.3. Removed preview dialogs, added a full collection and responsive 3D scrolling on both routes. Checked CTA, touch, back, filters and reduced motion. Fixed blank menu defaults. Baseline `9820786`.

- P6.6 — Kept newsletter and navigation above the centered white mark. Tested dark and light contrast, keyboard return, responsive credit and wrapping at eight widths with newsletter enabled locally. Baseline `ad4a9fa`.

- P6.7 — Compared five views, verified 27 Blender tracks, closing mouth, forward palms, artwork and six optimized models. No geometry change was needed. Frontend tree is unchanged. Baseline `7c4c3da`.

- P6.8 — Checked project gestures, simulated errors and handoff, private welcome poses, repeated taps and seasonal expiry. Ramadan and Eid use Umm al-Qura in Karachi time and can differ from local sightings. Baseline `9de296c`.

- P6.9 — Shared lite and full body downloads, mobile poster and context recovery. Tested offscreen pause, tab resume, retry and reduced motion in Chromium. See docs/fluffy-v7.md for software timings. Real phones remain a P7 check. Baseline `10df11b`.

## P5 progress

- P5.1 — Local by default. Super Admin controls the OpenAI model and shared daily call cap. Tested disabled mode, redaction, exhausted quota, timeout and eight screen widths with simulated responses. No paid provider requests. Baseline `879ba42`.

- P5.2 — Added a bilingual brief builder, current package estimates and support guidance. Tested missing knowledge, price changes, handoff context and consent banner clearance at eight widths. Handoff was simulated without sending alerts. Baseline `fdf0aa6`.

- P5.3 — Eleven local draft types support CRM, support, delivery, traffic and content. Tested access isolation, forbidden actions, editing and eight widths. Staff must verify text and use the original approval flow. Baseline `4b3a090`.

- P5.4 — Fourteen triggers support team alerts, with optional inquiry assignment and approved welcome emails. Dry runs, delayed cancellation, replay, retry, opt-out, access revocation and eight browser widths passed. Verify the production worker and mail provider separately. Baseline `c3532bc`.

## P5 owner review

Review `creatsify-p5.1` through `creatsify-p5.4` and the [AI and automation guide](../docs/ai-automation.md). External AI is optional and defaults to local. Verify production credentials, worker heartbeat and consent-based delivery separately. No real customer was contacted in tests. Pause workflows before rollback. Next after review is P6.1, the visual audit.

## P4 progress

- P4.1 — The unified inbox keeps chat and phone links alongside email inquiries, portal projects and tickets. Tested row isolation, back navigation, drawer, drafts and scroll locally at eight widths. External sends were not exercised. Baseline `0ad1e99`.

- P4.2 — Browser checks covered long links, keyboard submission, failed-send drafts, quoting, ticket attachments and eight widths. Saved replies stay in the current tab. Only linked tickets accept private uploads up to 2 MB. Baseline `ce808af`.

- P4.3 — Revision checks reject competing claims. Tested transfer, release, staff-only notes, tags, availability, archive, response targets and responsive layouts. Inbox ownership does not grant CRM access. Baseline `9f3a4a2`.

- P4.4 — Tested WhatsApp reply windows and opt-out, SMS units, delayed receipts, signed relay events, duplicate submissions and uncertain-send holds. Static Meta templates, provider keys and USD estimates require operator setup. No live sends. Baseline `a704358`.

- P4.5 — Owner-only controls cover inbox modes, local sandbox checks, TLS probes, usage, limits and reconciliation. Tested role denial, redaction, holds and mode changes at eight widths. Live provider authentication and worker health still need operator verification. Baseline `be4cab8`.

- P4.6 — Tested tagged A/B drafts, consent history, opt-out and resubscription after approval, signed feedback, suppression and verified retries. Mobile checks also covered SMS composer visibility and read state. Production delivery, worker and conversion feeds require separate verification. Baseline `de40177`.

## P4 owner review

Review `creatsify-p4.1` through `creatsify-p4.6` on both main branches. Check [messaging](../docs/messaging.md) and [newsletter](../docs/studio-jobs.md) setup before enabling sends. Verify production provider credentials, approved templates, callback mapping, prices, worker heartbeats and delivery to owned test addresses separately. Pause the worker and stop active campaigns before a downgrade. Preserve consent, uploads and dispatch records. Next after review is P5.1.

## P3 progress

- P3.1 — Invite contacts from CRM. Registration defaults to off. Optional purchase activation requires a staff-linked sale and email proof. Passed local access and eight-width browser checks. Verify SMTP, MFA key and live invitations separately. Baseline `c63922e`.

- P3.2 — Local empty and multi-project checks passed. Fluffy guidance remembers dismissal across visits at eight tested widths. File and meeting feeds populate with P3.3 and P3.6. Baseline `6373179`.

- P3.3 — Staff can publish updates and approved files under Delivery → Files. Ten local checks and eight widths passed, including private downloads, revocation, comments and version decisions. Baseline `a8df5c4`.

- P3.4 — P2 balances matched after tax, credit, payment and refund. Invoice and two receipt PDFs tested locally at eight viewport widths. Enabled payment methods use existing staff-issued links. Real payments remain off. Baseline `c3d0ed8`.

- P3.5 — Nine library checks and eight browser widths passed. Single-use ZIP tickets expire after five minutes. Revocations block prepared downloads. Real orders need Gumroad events and a private operator-managed release manifest. Baseline `8cfe0c3`.

- P3.6 — Passed twelve local support checks and eight browser widths. Super Admin publishes half-hour slots. Three active appointments per organization. In-app notices cover replies and bookings. External calendars and email were not used. Baseline `f4c927c`.

## P3 owner review

Next after review · P4.1 unified inbox. [Portal setup](../docs/portal.md) covers invitations, software grants, collaboration and appointments. The admin must verify live SMTP, MFA configuration, seller callbacks and signed-in use. Financial providers remain independently controlled. Local records were used for all signed-in tests. No production invitations were sent. A transient 502 during P3.5 recovered on retry. Check deployment continuity before inviting clients.

## P2 progress

- P2.1 reached both main branches and the live release endpoint at `50f107c`. The 19 live route checks and both release tags passed. Signed-in browser tests used local fixtures.
- P2.2 connects contacts, logged meetings, private notes, linked inquiries, support, projects and tasks. The P2.2 release reached both main branches and the live release endpoint at `2abe5e9` with 19 route checks and both tags verified. Connect later source records by verified IDs as they become available. Never count a deal estimate as paid lifetime value.
- P2.3 internal drafts are available under Clients with separate proposal grants. P2.3A adds shared templates. Both main branches, release tags, 19 live routes and the deployed revision matched `c04600a`. P2.3B adds catalogue selection. Both main branches, tags, live release and 19 routes verified for P2.3B at `704e3bf`.
- P2.3C — Staff with sending permission can create, replace or revoke an expiring link for the latest revision and share it manually. Verify access to the recorded mailbox with a limited-use code before revealing terms. Record one acceptance, decline or change request with name and feedback. Lock accepted proposals. This records mailbox verification, not a legal signature. 37 local checks covered expiry, code limits, superseded links, permissions and duplicate decisions. Production build and separate staff and guest Chromium sessions passed, including 320 px. Used a local mail stub. Real SMTP still needs verification. Both main branches, tags, live release and 19 routes verified for P2.3C at `6937a8d`.
- P2.3D — Create a planning project once from a verified, accepted proposal revision. Preserve client, scope, terms, exact deal value and currency. Restrict access to the linked project. Do not record revenue or payment. Checked access, approval, project terms, exact totals, duplicate prevention and rollback locally. Production build and signed-in Chromium checks passed.
- P2.4 — Versioned scope, NDA and maintenance agreements have expiring email verification, explicit optional typed signature consent and 30-day staff renewal reminders. Acceptance on previous revisions is preserved. Tested 15 local cases and Chromium at eight widths with a test inbox. No legal certification or live mail delivery was tested. Previous verified release `3b3202c`.

- P2.5 — Staff can issue numbered invoices from approved proposals, milestones or manual lines. Added payments, partial refunds, credits, expenses, tax, cancellations, reminders and PDF statements, invoices and receipts. Passed 39 local checks and an eight-width browser flow. Mail was simulated. Totals are separate per currency. Previous verified release `48f2272`.

- P2.6 — Super Admin can select inquiry-only, manual transfer or approved online providers. Added expiring links, payment reconciliation and staff-approved recurring invoices for subscriptions and maintenance. No automatic charges. Passed 43 local checks, a production build and Chromium tests at eight widths. Merchant onboarding and provider tests are separate. Previous verified release `5af977f`.

- P2.6A — Registered disabled Stripe Checkout for eligible merchants. Verify timestamp, signature, order, mode and incremental refunds. Passed 31 Stripe fixtures and 43 shared payment checks. Merchant sandbox and live approval remain external. Previous verified release `5cd1cc0`.

- P2.6B — Added an off-by-default PKR JazzCash adapter for password-free hosted MPAY profiles. Passed 16 local form and signature checks. Verify the merchant profile, signed refunds and sandbox delivery before activation. Previous verified release `971e26d`.

- P2.6C — The optional PKR adapter uses a hosted form and server order inquiry for confirmed payments and full reversals. Passed 22 local checks. Stripe and both wallets are disabled. Merchant profiles, live callback delivery and sandbox accounts remain unverified. Partial Easypaisa reversals require manual reconciliation. Previous verified release `4a597d2`.

- P2.7 — Added dependencies, workload, time and pricing, deadlines, private file revisions and staff approval, discussions, handover checks, health and retainers. Files are capped at 2 MB. Estimated margin uses project value less logged labor costs before other expenses. Passed 47 local checks, private download verification, build and eight Chromium widths. Previous verified release `6a0fa98`.

- P2.2A — Linked agreements, proposals, billing, payment history and private file revisions to the client timeline. Lifetime value separates net receipts and verified Gumroad sales by currency. Check seller, buyer, product and sale ID before linking. Passed 25 isolated checks and eight Chromium widths. Real Gumroad verification still requires the seller setup. Previous verified release `e9168a6`.

## P2 owner review

P2.2A verified at c63922e. P3 authorized. No automatic charges or emails were enabled. Review the [payment guide](../PAYMENT_GUIDE.md) before configuring any merchant account. All financial tests used isolated fixtures. Staff and client interactions used local Chromium. Production checks use guest routes and the Next build revision. PHP-only adapters were checked locally and on both remotes. The Next revision alone cannot attest to their deployment.

- Live provider callbacks, actual SMTP, Gumroad seller ownership, legal approval of electronic signatures and an authenticated production walkthrough need independent confirmation.
- JazzCash needs the password-free MPAY profile. Easypaisa requires hosted POST returns and REST v4 inquiry. Only full Easypaisa reversals reconcile automatically. Merchant secrets remain server-side.
- An intermittent 502 occurred at the P2.6 Next restart. The retry passed. Check deployment availability before enabling checkout.

## P1 review

P2 started after the owner requested continuation. P1.1, P1.2, P1.4 and P1.6 passed local acceptance checks. Browser coverage was Chromium, including 320 to 1920 px on the overview. WebKit, Firefox and signed-in production were not exercised.

- P1.3 collation alignment (`traffic_context` / `traffic_sessions` `utf8mb4_unicode_ci`) and permission-scoped verified server outcomes (`first_staff_reply`, `purchase_verified`, `project_won`, kept separate from visitor attribution) are shipped and tested. Trusted host GeoIP, approved campaign slugs and optional 90-day expiration in INSTALL_GUIDE remain operator setup.
- P1.5 is now done on P2 ledgers: per-currency cash receipts (invoices minus refunds plus verified Gumroad sales), outstanding/overdue receivables, recurring billing, expenses, delivery labor, conditional gross margins, verified proposal win/loss ratios, client/service/source breakdowns, project profitability and permission-gated CSV export passed 21 isolated tests and eight-width Chromium checks. Unrecorded ad-spend ROI stays hidden.
- During deployment one release probe returned 502 and a Next.js chunk returned 400 twice. Follow-up revision and public smoke checks passed after the build. Investigate staging builds separately from the running Next directory and retaining prior hashed chunks before switching releases. Do not infer zero downtime from successful post-deploy checks.

## P7 review of earlier gates

All 23 public sitemap pages returned 200 with matching canonical, title and social image metadata. The current manifest and worker had the expected headers. The legacy /site.webmanifest alias still returned application/octet-stream. Use only its matching location block in deploy/aapanel-nginx-hybrid.conf in the existing aaPanel URL rewrite include. All five software products still lacked public checkout links. Mobile and desktop contact and guest admin entry passed. No production credentials, orders, messaging or operator settings were changed.

## P0 review

P0.1, P0.3, P0.4, P0.6A and P0.7 have passed their local checks. P0.2, P0.5, P0.6 and P0.8 have code releases with external checks open. Keep these items open until there is evidence.

- P0.2 needs official product IDs, URLs and isolated seller verification. Leave unconfigured products in inquiry mode.
- P0.5 needs historical CDN and origin evidence for the two earlier background 503s. Two subsequent live mobile checks were healthy.
- P0.6 needs Search Console access, an upgrade check on an installed device and the optional aaPanel rule for the legacy static alias. The current public manifest and worker endpoints passed live MIME and cache checks.
- P0.8 needs host access for the CLI checklist, real schedules, provider readiness and an isolated restore using production settings. See [deployment checks](../INSTALL_GUIDE.md).
- Before showing WhatsApp, confirm an owner-controlled number in General settings. Before publishing reviews, collect evidence and permission for each one. Keep the previous assets private until reviewed.
