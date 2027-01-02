# Creatsify master plan

Version 1.31

[Roadmap](ROADMAP.md) · [Progress](STATE.md) · [Decisions](DECISIONS.md) · [History](CHANGELOG.md)

**Purpose** — Help international clients understand our services, hire the agency, buy software and manage delivery. Staff operate one agency. Team profiles and client accounts share no private records by default.

**Reading the plan** — This is the English implementation reference. The Roman Urdu copy has equal scope. The existing Next.js staff migration is recorded separately. Planned includes improving or verifying existing features. Audit figures are observations, never hardcoded requirements.

## Working agreement

1. Start from STATE, both plans and the milestone checklist. Check a clean working tree, fast-forward main and inspect existing behavior. Use GSD and relevant design, accessibility, Next.js or 3D guidance when available.

2. The owner's latest changes apply to both copies in one commit. Match version, IDs, order, priorities, dependencies, meaning, acceptance and status. Add IDs such as P2.3A without renumbering. Check both languages manually and run node tools/check-plans.mjs --staged after staging. Record decisions and update the roadmap, checklist, history and progress.

3. Make each independently testable change a separate commit. Split large steps before coding. Test locally with isolated data. Review git add . and the staged diff for credentials and unrelated files. Push main to origin and old-creatsify, verify both SHAs, check the aaPanel webhook and live routes, then verify a release tag such as creatsify-p0.1 on both. Report unverified checks explicitly.

4. Report results, screenshots for visual changes, risks, rollback and next step. Pause for owner review at each major milestone. Revert a released commit through git revert, retest and push both. Keep database changes additive. Require verified backup and explicit authorization before destructive changes. Reconcile payments and dispatched messages separately.

## Technical boundaries

- Use Next.js App Router, React and TypeScript for every public, staff and client screen. PHP 8.4 custom MVC handles JSON, validation, authorization, setup, jobs and webhooks. Use PDO prepared queries on MySQL or MariaDB. Keep the original APIs compatible and add typed clients, module permissions, row scope and audit trails.

- Extend /api/v1/ and /api/v1/admin/ with commerce, finance, analytics, inbox and ai as needed. Reserve /api/v1/client/ for verified client access and /api/webhooks/ for provider adapters. Keep credentials server-side. Business modules and integrations are admin controlled, optional and safe when unconfigured.

- Keep one aaPanel checkout at /www/wwwroot/creatsify.tech. Nginx serves /public with separate Config and URL rewrite. PM2 creatsify-frontend runs frontend/ on 127.0.0.1 port 3010 behind Nginx and Cloudflare. Preserve PHP routing, SSL and the GitHub webhook.

- Use professional English copy, both themes, reusable components, fully rounded actions and custom dialogs. Preserve the official logo and corrected V7. Use Blender, Three.js, WebGL, GSAP, Motion and Lenis selectively. Adapt Courier d57c242 reporting and actions and TeddyStore ebc2ee8 filters, attribution and commerce patterns to agency needs.

- Check affected routes at 320, 360, 390, 430, 768, 1024, 1440 and 1920 px as relevant across Chromium, WebKit and Firefox. Record actual coverage. Check keyboard, touch, slow devices, reduced motion, light and dark themes, loading, empty, success, failure and recovery.

**Event contract** — Map old names once. A WhatsApp click is outbound intent. Count conversions only after a confirmed server result.

`page_view` `service_selected` `work_opened` `package_selected` `brief_started` `inquiry_accepted` `whatsapp_clicked` `chat_started` `handoff_requested` `first_staff_reply` `checkout_started` `purchase_verified` `project_won`

## M00 — Plan and release history

### M00 [done] Bilingual handover

Publish matching plans, roadmap, phase checklists, decisions, progress, release notes and a structural check. Preserve migration evidence and update component guidance.

**Acceptance** — Check drift detection, links, tests, build, public routes and release refs.

## P0 — Production priorities

### P0.1 [done] One software price

**Release** — CMS price labels, optional UTC promotions, availability and checkout mode now feed catalogue views, Fluffy and license inquiries. The service estimator stays separate. Tested expiry, changed prices, unavailable items, legacy price links and five routes at 360 and 1440 px. Existing orders and quotes were untouched.

The audit found Cheetah Lite at $99 vs $49 and Cheezify at $99 vs $59. Enterprise showed $99 in both places. Use published CMS product IDs, currency, price, availability and checkout mode across home, footer, store, detail, previews, contact, estimates and Fluffy. Preserve accepted quotes and order snapshots. Revalidate changes and time-bound promotions.

**Acceptance** — Change one price once, check all entry points, stale links, unavailable items and quote history.

### P0.2 [active] Official Gumroad checkout

**Release** — Added Gumroad product mapping, license terms, checkout modes and a server-confirmed sales ledger with refund revocation. Local fixtures cover invalid links, wrong seller, duplicate and refunded sales. Mobile checked five inquiry fallbacks. All five public URLs were missing. Provider account verification and real event delivery remain pending. No entitlements issued.

Configure official checkout URL and provider ID per product. Show Buy, Request or Unavailable according to mode and readiness. Include license choices and terms. Verify provider events server-side before granting access. Track refunds and revocation.

**Acceptance** — Exercise missing links, duplicate events, failed verification and refund in a sandbox.

### P0.3 [done] Verified contact channels

**Release** — Public WhatsApp now requires owner confirmation, suppresses the sample and never inherits internal numbers. Validated email, social links, hours and location. Tested invalid and confirmed settings plus mobile fallbacks on home, contact and detail. The owner still needs to confirm a real number to show WhatsApp.

Suppress the sample 923000000000. Separate public E.164 WhatsApp from internal alerts. Validate business email, social links, hours, location and channel health. Provide alternate contact actions.

**Acceptance** — Check footer, links, chat and metadata with absent, invalid and verified settings.

### P0.4 [done] Evidence and reviews

**Release** — Evidence and consent now gate all reviews, media and case links. Legacy reviews remain private until checked. Removed invented claims, exposed private fields, automatic seeds and the rating cap. Added manual invitations. Tested zero, eight perfect, mixed ratings, withdrawal and four mobile views. Owner review of existing evidence is outstanding.

Eight reviews matched sample data. Disable automatic production seeds, quarantine suspect entries without deleting them, and require evidence, moderation and photo consent. Label illustrations. Remove the 4.95 cap that displayed eight five-star reviews as 4.9. Align counts, distribution, schema, project results and purchase links. Support invitations, spam handling, video and case studies.

**Acceptance** — Verify zero, eight perfect and mixed approved ratings, removal and consent withdrawal.

### P0.5 [active] Reliable inquiry intake

**Release** — Contact and support now save once before dispatch, reuse receipts on retry and offer optional Turnstile. Tested rollback, provider outage and mobile draft retention after a failed request. Two live mobile loads returned 200 with no observed background failure. Original 503 cause needs edge and origin logs. Turnstile keys are optional and untested live.

Trace two background mobile Contact 503s separately from form submission. Inspect Next prefetch, service worker, CDN and origin logs. Preserve drafts, estimator and Plan with Fluffy context. Save once before dispatch. Add retry states, rate limits, honeypot and optional Turnstile to contact and support.

**Acceptance** — Simulate double submit, offline retry and provider failure. Confirm one persisted record.

### P0.6 [active] PWA and discovery

**Release** — Added a correctly typed public manifest, worker revalidation, reconnect update and www sitemap URLs. Nginx syntax, both app identities, offline recovery and headers passed locally. Crawled 23 live sitemap URLs, titles and social images. Edge cache, legacy aaPanel rule, installed device upgrade and Search Console still need verification.

Serve the public manifest as application/manifest+json. Replace the observed four-hour service worker cache with revalidation. Separate public and staff installs, offline recovery and private cache exclusions. Audit robots, www canonical sitemap, redirects, titles, social images, structured data, broken links and Search Console indexing.

**Acceptance** — Test new and upgraded installs, logout offline, reconnect and crawl public URLs.

### P0.6A [done] Service worker delivery

The live CDN still sent a four-hour JavaScript cache lifetime after P0.6. Serve the same worker through an extensionless, no-store route on the original scope. Keep the legacy file for existing installs.

**Acceptance** — Verify worker headers, activation, offline privacy and recovery on reconnect.

### P0.7 [done] Access and session audit

**Release** — Local authenticated HTTP checks passed for owner, admin, editor, assigned role, inactive and guest, including CSRF, rotation, MFA replay, reset, upload and export denials. Added automated session expiry and attachment checks and fixed the CMS photo path. No production account used. The new service worker route also returned no-store live.

Test owner, admin, editor, custom, assigned, disabled and guest access. Super Admin manages module actions and record scope. Protect owner recovery, CSRF, Argon2id or bcrypt fallback with rehash, session rotation, idle expiry, revocation, optional TOTP and single-use recovery. Audit uploads, attachments and exports.

**Acceptance** — Check denied actions and cross-record requests through API and UI, expired sessions and replayed codes.

### P0.8 [active] Hosting and worker readiness

**Release** — Added read-only readiness checks, build revision reporting, webhook verification and both upload folders in encrypted backups. Tested seven mock deployments, cron heartbeat, Composer requirements, 1,100 rows each in CSV, XLSX and PDF and a 52-table staging restore. Production PM2 ownership, cron, keys, provider delivery and restore still need host verification.

Inspect PHP, Node, Composer, PM2, cron, deployment locks, retry, SHA and failure reporting. Stage a least-privilege deploy. Check CSV, XLSX and PDF dependencies, large exports, heartbeat, encrypted restore and provider readiness for SMTP, SMS, WhatsApp, backups and newsletter.

**Acceptance** — Rehearse failed build and recovery. Record inaccessible host or provider checks as pending.

## P1 — Staff dashboard and reporting

### P1.1 [done] Shared design system

**Release** — Shared glass and control tokens, navigation focus, notification drawer, search focus, dismissible messages and section retry. Local Chromium covered both themes at 320 and 1440 px, reduced motion, keyboard and a simulated session failure. Production build and types passed.

Unify glass surfaces, curved sidebar and topbar, spacing, buttons and controls across both themes. Share tooltips, dialogs, drawers, toasts, skeletons, empty states and recoverable errors. Avoid browser alerts and excessive pills.

**Acceptance** — Check 320px, keyboard focus, reduced motion, loading, failures and retry.

### P1.2 [done] Analytics first

**Release** — Traffic filters and saved chart preferences precede workload cards. Active allocations, handoffs, blocked tasks, alerts and owner-only worker health and audit events are separate from traffic. Financial totals stay hidden until P2. Chromium passed 320–1920 px. Local owner, admin, editor and assigned-role tests, build and types passed.

Start with title, date and filters, then traffic and source charts before colorful KPI cards with real trends, sparklines and drill-downs. Add urgent actions, pipeline, revenue, capacity, conversations, activity, alerts, health and saved preferences.

**Acceptance** — Check mobile order and role-specific totals with real, empty and delayed data.

### P1.3 [active] Privacy-aware analytics

**Release** — Consent, withdrawal, DNT/GPC, bot filtering, event aliases, first touch, normalized pages and browser families, repeat estimates, service, package, chat, handoff and checkout intent added. Aligned traffic_context and traffic_sessions to utf8mb4_unicode_ci with self-healing migration and added permission-scoped server-verified outcomes (first_staff_reply, purchase_verified, project_won) separate from visitor attribution. Local PHP and Chromium checks passed. Host GeoIP, approved campaign slugs and opt-in 90-day pruning need operator setup.

Track sessions, views, estimated returning browsers, approximate geography with unknown fallback, device, OS, browser, landing, exit, depth, UTM and first touch. Filter bots and previews. Respect consent, DNT, GPC, minimization and retention. Use the event definitions below.

**Acceptance** — Prove opt-out, anonymization, alias deduplication and verified conversions.

### P1.4 [done] Interactive reports

**Release** — Added line, pie, donut and radial views alongside area, bars and tables. Twelve cohort breakdowns include landing and exit pages, geography, first service and inquiry rates. Missing days have an observed flag and gaps. SQL fixtures and Chromium checked shared filters, expanded views, empty results and totals against both CSV exports. Build and types passed.

Share filters, comparisons and live views across area, line, bar, donut, pie and radial charts. Rank cities, countries, sources and pages. Add ordered funnels, service conversion, full screen, data tables and export.

**Acceptance** — Reconcile exports, charts and tables. Distinguish missing dates from zero.

### P1.5 [done] Business performance

**Release** — Activated P2-ledger revenue intelligence on `/api/v1/admin/business` and `/admin` alongside six weekly or monthly activity periods. Reports net received cash (invoices minus refunds plus verified Gumroad sales), outstanding and overdue receivables, recurring revenue and active schedules, order averages, direct expenses, priced delivery labor, gross margin (hidden whenever labor entries remain unpriced or restricted), verified proposal wins/losses/win rate and per-currency averages, breakdowns by client, service and source, project profitability and permission-gated CSV export. Unrecorded ad-spend ROI stays hidden and currencies never mix. Passed 21 isolated SQL/role checks, build, types and eight-width Chromium dark/light verification.

Report revenue by client, service and campaign, wins, losses, order averages, outstanding balances, recurring revenue, costs, margins, ROI and weekly or monthly summaries. Gate financial data on P2 ledgers.

**Acceptance** — Match ledger periods, currencies and role scope. Hide unavailable metrics.

### P1.6 [done] Tables and command search

**Release** — Ctrl/Cmd K searches permitted pages and five record types with arrow keys and six session-only recents. Search and locked inquiry edits recheck row scope. Chromium checked wide mobile content, hidden and pinned columns, saved widths, page boundaries and keyboard navigation. Local exports generated CSV, XLSX and PDF. Expired and reassigned data tests passed. Production worker verification remains under P0.8.

Use one server-paged table with rows per page, sorting, filters, column visibility, reorder, pin, resize, saved views and mobile actions. Authorize each bulk row. Support printable CSV, XLSX and PDF outputs, queued exports, history and expiry. Add scoped Ctrl/Cmd K search, recent records and keyboard navigation.

**Acceptance** — Test page boundaries, hidden columns, restricted data, expired downloads and wide mobile rows.

## P2 — CRM, commerce and delivery

### P2.1 [done] Lead pipeline

**Release** — Inquiries now share a scoped board and table with stage settings, owner, source, score, amount, probability, follow-ups and inactivity reminders. Lost leads need a reason. Reviewed same-email merges archive the duplicate and join visible history until restored. The board uses SQL window functions (MySQL 8 or compatible MariaDB). Tested 15 pipeline cases, role and CSRF checks, production build, desktop drag and table edits, and mobile merge review.

Provide configurable Kanban and table stages from new inquiry through qualification, discovery, proposal, negotiation, won or lost, active and retained. Add drag, owner, source, scoring, value, probability, follow-ups, loss reasons, stale reminders and reviewed merges.

**Acceptance** — Check conflicts, merged timelines and unauthorized stage changes.

### P2.2 [done] Client 360

**Release** — Client profiles now include up to 30 additional contacts, internal meeting and call logs, and a ten-item timeline filtered by module and assignment. Links use record IDs. Counts, notes summaries, edits and contact revisions are permission checked. Tested 14 database cases, local roles, CSRF, production build and Chromium desktop and mobile flows. Internal proposal drafts are linked as of P2.3. P2.2A completes the timeline and per-currency lifetime totals. Meetings are logged internally without sending invitations.

Connect contacts, timeline, meetings, notes, inquiries, projects, contracts, proposals, invoices, payments, support, purchases, files, tasks and lifetime value. Keep internal notes private.

**Acceptance** — Check assigned visibility and totals across linked records.

### P2.2A [done] Client history and lifetime value

**Release** — Linked agreements, proposals, billing, payment history and private file revisions to the client timeline. Lifetime value separates net receipts and verified Gumroad sales by currency. Check seller, buyer, product and sale ID before linking. Passed 25 isolated checks and eight Chromium widths. Real Gumroad verification still requires the seller setup.

**Acceptance** — Check assigned visibility, downloads, refunds and duplicate sale attribution.

### P2.3 [done] Proposals and quotes

**Release** — Staff can save private proposal revisions on the client profile with manual lines, fixed discount, tax rounded once after discount, scope, exclusions, revisions, milestones and timeline. Ten two-decimal currencies are supported. Versions preserve client and price snapshots and export as draft PDFs. Added proposal grants and assignment checks. Tested 20 cases, CSRF, build, desktop PDF and mobile revisions. Template versions shipped in P2.3A. Catalogue selection shipped in P2.3B. P2.3C adds verified decisions. P2.3D adds project conversion. P2.5 links each approved version to one invoice.

Version templates, catalogue lines, discounts, tax, currency, scope, exclusions, revisions, milestones and timelines. Export PDF. Allow expiring, secure accept, decline and change requests. Convert approved versions to projects and invoices.

**Acceptance** — Reject superseded links and duplicate conversions.

### P2.3A [done] Versioned proposal templates

Shared templates use separate view, create and edit grants. A blank template editor shares pricing rules with private drafts. Search current versions, preview history and start a proposal from the latest version. Client details never autofill a template. Drafts retain the source revision.

**Acceptance** — Passed 14 local cases including concurrent edits, privacy, permissions and pagination, the production build and Chromium desktop and 320 px mobile flows.

### P2.3B [done] Proposal catalogue lines

Drafts and team templates share a searchable picker for active, fixed-price service packages and available software. USD is used for dollar labels. Match the quote currency and retain billing units. Recheck price, description, promotion and availability on save. A manual line is an explicit override. Existing snapshots remain unchanged.

**Acceptance** — Passed 16 local cases covering CMS prices, mixed currencies, promotion expiry, paging, permissions and preserved revisions. Checked production build, Chromium desktop, 320 px mobile, picker dismissal and draft totals.

### P2.3C [done] Verified proposal decisions

Staff with sending permission can create, replace or revoke an expiring link for the latest revision and share it manually. Verify access to the recorded mailbox with a limited-use code before revealing terms. Record one acceptance, decline or change request with name and feedback. Lock accepted proposals. This records mailbox verification, not a legal signature.

**Acceptance** — 37 local checks covered expiry, code limits, superseded links, permissions and duplicate decisions. Production build and separate staff and guest Chromium sessions passed, including 320 px. Used a local mail stub. Real SMTP still needs verification.

### P2.3D [done] Approved proposals to projects

Create a planning project once from a verified, accepted proposal revision. Preserve client, scope, terms, exact deal value and currency. Restrict access to the linked project. Do not record revenue or payment.

**Acceptance** — Checked access, approval, project terms, exact totals, duplicate prevention and rollback locally. Production build and signed-in Chromium checks passed.

### P2.4 [done] Contracts

**Release** — Versioned scope, NDA and maintenance agreements have expiring email verification, explicit optional typed signature consent and 30-day staff renewal reminders. Acceptance on previous revisions is preserved. Tested 15 local cases and Chromium at eight widths with a test inbox. No legal certification or live mail delivery was tested.

Record scope, NDA and maintenance agreements with versions, acceptance evidence, renewal reminders and optional approved e-signature.

**Acceptance** — Verify signer, version and access after edits.

### P2.5 [done] Billing ledger

**Release** — Staff can issue numbered invoices from approved proposals, milestones or manual lines. Added payments, partial refunds, credits, expenses, tax, cancellations, reminders and PDF statements, invoices and receipts. Passed 39 local checks and an eight-width browser flow. Mail was simulated. Totals are separate per currency.

Number branded PDF invoices. Handle milestone and partial payments, pending, paid, overdue, refunds, cancellations, credits, receipts, expenses, tax, reminders and statements. Use exact amounts and preserve original currency.

**Acceptance** — Balance partial refunds and mixed currencies separately.

### P2.6 [done] Optional payment methods

**Release** — Super Admin can select inquiry-only, manual transfer or approved online providers. Added expiring links, payment reconciliation and staff-approved recurring invoices for subscriptions and maintenance. No automatic charges. Passed 43 local checks, a production build and Chromium tests at eight widths. Merchant onboarding and provider tests are separate.

Default custom work to manual invoicing or transfer and software to Gumroad. Offer inquiry-only, invoice links, eligible international hosted providers, JazzCash, Easypaisa, subscriptions and maintenance retainers. Ship each adapter separately with settings, sandbox, masked secrets, verified signatures, amount and currency checks, deduplication, refunds and reconciliation history.

**Acceptance** — Test disabled, sandbox, wrong amount, duplicate and out-of-order callbacks.

### P2.6A [done] Stripe hosted checkout

**Release** — Registered disabled Stripe Checkout for eligible merchants. Verify timestamp, signature, order, mode and incremental refunds. Passed 31 Stripe fixtures and 43 shared payment checks. Merchant sandbox and live approval remain external.

**Acceptance** — Verify signed payment and refund events without a real charge.

### P2.6B [done] JazzCash hosted checkout

**Release** — Added an off-by-default PKR JazzCash adapter for password-free hosted MPAY profiles. Passed 16 local form and signature checks. Verify the merchant profile, signed refunds and sandbox delivery before activation.

**Acceptance** — Reject mismatched merchant, currency, signatures and repeated events.

### P2.6C [done] Easypaisa hosted checkout

**Release** — The optional PKR adapter uses a hosted form and server order inquiry for confirmed payments and full reversals. Passed 22 local checks. Stripe and both wallets are disabled. Merchant profiles, live callback delivery and sandbox accounts remain unverified. Partial Easypaisa reversals require manual reconciliation.

**Acceptance** — Require a verified merchant order and exact amount. Ignore unconfirmed returns.

### P2.7 [done] Project delivery

**Release** — Added dependencies, workload, time and pricing, deadlines, private file revisions and staff approval, discussions, handover checks, health and retainers. Files are capped at 2 MB. Estimated margin uses project value less logged labor costs before other expenses. Passed 47 local checks, private download verification, build and eight Chromium widths.

Track tasks, dependencies, workload, time, billable costs, file versions, deadlines, discussions, approvals, handover checklists, health, margins and retainers.

**Acceptance** — Check blocked tasks, revisions and role-specific costs.

## P3 — Private client portal

### P3.1 [done] Client identity

**Release** — Invite contacts from CRM. Registration defaults to off. Optional purchase activation requires a staff-linked sale and email proof. Passed local access and eight-width browser checks. Verify SMTP, MFA key and live invitations separately.

Separate /client login, activation, security, recovery, MFA and device sessions from staff. Invite verified email contacts or confirm purchase ownership plus email. Keep open signup off by default with optional approval. Support several contacts per client.

**Acceptance** — Test expired invites, guessed record IDs, removed contacts and staff separation.

### P3.2 [done] Client overview

**Release** — Local empty and multi-project checks passed. Fluffy guidance remembers dismissal across visits at eight tested widths. File and meeting feeds populate with P3.3 and P3.6.

Personalize progress, upcoming milestones, payments, approvals, meetings, messages, files and support. Guide first visits with Fluffy.

**Acceptance** — Check first visit, empty and multi-project states.

### P3.3 [done] Project collaboration

**Release** — Staff can publish updates and approved files under Delivery → Files. Ten local checks and eight widths passed, including private downloads, revocation, comments and version decisions.

Share timelines, design previews, versioned downloads, comments, revisions, approvals, delivery acknowledgment and client-visible updates.

**Acceptance** — Verify private files stay private and approvals bind to versions.

### P3.4 [done] Client billing

**Release** — P2 balances matched after tax, credit, payment and refund. Invoice and two receipt PDFs tested locally at eight viewport widths. Enabled payment methods use existing staff-issued links. Real payments remain off.

Expose approved quotes, contracts, invoices, enabled payment methods, balances, receipts, subscriptions and renewals.

**Acceptance** — Reconcile client balances with P2.

### P3.5 [done] Software library

**Release** — Nine library checks and eight browser widths passed. Single-use ZIP tickets expire after five minutes. Revocations block prepared downloads. Real orders need Gumroad events and a private operator-managed release manifest.

Grant verified orders licenses, protected downloads, versions, changelogs, documentation, installation help, upgrades and support. Apply refund revocation.

**Acceptance** — Test expired links, revoked orders and permitted upgrades.

### P3.6 [done] Support and bookings

**Release** — Passed twelve local support checks and eight browser widths. Super Admin publishes half-hour slots. Three active appointments per organization. In-app notices cover replies and bookings. External calendars and email were not used.

Offer portal inbox, ticket priority, status, attachments, timezone-aware calendar, booking, reschedule, cancellation, notifications and feedback.

**Acceptance** — Test time collisions, cancellation and private attachments.

## P4 — Communications and growth

### P4.1 [done] Unified inbox

**Release** — The unified inbox keeps chat and phone links alongside email inquiries, portal projects and tickets. Tested row isolation, back navigation, drawer, drafts and scroll locally at eight widths. External sends were not exercised.

Keep existing routes for live chat, WhatsApp, SMS, email, portal and tickets. Use list, conversation and details on desktop and one pane with back navigation and drawer on phones.

**Acceptance** — Verify deep links, back, scroll and draft preservation.

### P4.2 [done] Readable threads

**Release** — Browser checks covered long links, keyboard submission, failed-send drafts, quoting, ticket attachments and eight widths. Saved replies stay in the current tab. Only linked tickets accept private uploads up to 2 MB.

Improve bubble contrast, dates, times, delivery receipts, reply context, formatting, long wrapping, attachments, saved replies and compact composer. Show real disconnected states.

**Acceptance** — Check long URLs, keyboard, failed send and narrow screens.

### P4.3 [done] Staff handoff

**Release** — Revision checks reject competing claims. Tested transfer, release, staff-only notes, tags, availability, archive, response targets and responsive layouts. Inbox ownership does not grant CRM access.

Claim, release, transfer and assign conversations. Track availability, internal notes, priority, tags, unread, archive, search, saved history, first response and resolution targets.

**Acceptance** — Resolve concurrent claims and protect notes.

### P4.4 [done] Channel adapters

**Release** — Tested WhatsApp reply windows and opt-out, SMS units, delayed receipts, signed relay events, duplicate submissions and uncertain-send holds. Static Meta templates, provider keys and USD estimates require operator setup. No live sends.

Support Meta templates and windows, Twilio and regional SMS, GSM-7 and Unicode segments, SMTP, optional inbound events, receipts, opt-out, suppression, usage and cost. Reconcile uncertain sends before retry.

**Acceptance** — Simulate duplicates, delayed receipts and blocked recipients.

### P4.5 [done] Integration settings

**Release** — Owner-only controls cover inbox modes, local sandbox checks, TLS probes, usage, limits and reconciliation. Tested role denial, redaction, holds and mode changes at eight widths. Live provider authentication and worker health still need operator verification.

Give each integration an enable switch, setup guide, masked credentials, connection test, sandbox, last success, failures, retries, quotas, worker and webhook health, pause, resume and audit.

**Acceptance** — Verify permission checks and secret redaction.

### P4.6 [done] Newsletter

**Release** — Tested tagged A/B drafts, consent history, opt-out and resubscription after approval, signed feedback, suppression and verified retries. Mobile checks also covered SMS composer visibility and read state. Production delivery, worker and conversion feeds require separate verification.

Use double opt-in, tags, segments, templates, preview, test, scheduling and approvals. Handle unsubscribe, suppression, bounce, complaint, consent records, campaign metrics, conversion, A/B tests and failed jobs.

**Acceptance** — Test opt-out between scheduling and delivery.

## P5 — AI and automation

### P5.1 [done] AI controls

**Release** — Local by default. Super Admin controls the OpenAI model and shared daily call cap. Tested disabled mode, redaction, exhausted quota, timeout and eight screen widths with simulated responses. No paid provider requests.

Make models and providers optional. Set budgets, track usage, redact sensitive inputs, restrict knowledge and use a local fallback on timeout.

**Acceptance** — Test disabled, exhausted budget and timeout.

### P5.2 [done] Fluffy assistant

**Release** — Added a bilingual brief builder, current package estimates and support guidance. Tested missing knowledge, price changes, handoff context and consent banner clearance at eight widths. Handoff was simulated without sending alerts.

Recommend services and packages, collect requirements and prepare editable briefs, approved estimates, FAQs, support and human handoff. Use English with optional languages. Never invent prices, guarantees, outcomes or timelines.

**Acceptance** — Check missing knowledge, revised prices and handoff context.

### P5.3 [done] Staff assistance

**Release** — Eleven local draft types support CRM, support, delivery, traffic and content. Tested access isolation, forbidden actions, editing and eight widths. Staff must verify text and use the original approval flow.

Draft replies, summaries, lead triage, proposals, requirements, task breakdowns, meeting notes, analytics, SEO, blog and next actions. Require authorized approval before sending, publishing or financial action.

**Acceptance** — Verify record scope and no automatic dispatch.

### P5.4 [done] Automation builder

**Release** — Fourteen triggers support team alerts, with optional inquiry assignment and approved welcome emails. Dry runs, delayed cancellation, replay, retry, opt-out, access revocation and eight browser widths passed. Verify the production worker and mail provider separately.

Configure trigger, conditions, delay, action and result. Cover assignment, follow-up, unanswered chats, proposal expiry, invoices, deadlines, milestones, onboarding, reviews, renewals, escalation, payment failures and welcome messages. Include dry run, retries, history, deduplication, consent and disable.

**Acceptance** — Replay events and disable a delayed job before execution.

## P6 — Portfolio, CMS and Fluffy

### P6.1 [done] Visual audit

**Release** — Captured 17 routes in both themes. Fixed the 578 px mobile overflow on missing pages and tested keyboard entry and recovery at eight widths. See docs/portfolio-audit.md.

Review hierarchy, copy, spacing, contrast, authentic imagery, responsive layouts, interaction states, dead ends and conversion on each route.

**Acceptance** — Record before and after shots across both themes.

### P6.2 [done] Hero and home journey

**Release** — Default order puts software after work and questions after the form. Preserved published layouts. Tested repeat visits, poster fallback, both paw links and calls to action at eight widths.

Introduce services and value immediately with clear actions. Use light-specific depth, cinematic lighting, Fluffy paw service chips, gentle scroll and a brief first-visit loader. Omit Earth. Order hero, technology and credibility, services before work, software, process, packages, verified reviews, Plan with Fluffy, contact, FAQ and footer.

**Acceptance** — Verify CTA, chip links, repeat visits and slow loads without freezes.

### P6.3 [done] Work showcase

**Release** — Tested responsive previews, keyboard containment, Escape, focus return, parallax and reduced motion. Before views are labelled wireframe studies. No historical client screenshots were supplied.

Use high-quality mockups, demos, scroll parallax, touch and hover equivalents, before and after views, verified case stories and accessible previews.

**Acceptance** — Check modal focus trapping, Escape, focus return and reduced motion.

### P6.3A [done] Scroll through projects

**Release** — Owner change in version 1.3. Removed preview dialogs, added a full collection and responsive 3D scrolling on both routes. Checked CTA, touch, back, filters and reduced motion. Fixed blank menu defaults.

Supersedes the P6.3 popup. Show one project per viewport on home and portfolio. Place concise context beside the image, stack it on phones and open full details from a direct CTA. Keep optional demos and the comparison on the detail page.

**Acceptance** — Check scroll-driven perspective, category changes, keyboard and touch navigation, back, reduced motion and the absence of preview dialogs.

### P6.4 [done] Inner journeys

**Release** — Added page-specific next steps, sign-in guidance and error boundaries. Checked direct entry, quick back navigation, responsive layout and offline retry. No production outage was induced.

Tailor About, service, portfolio, store, pricing, review, journal, guided contact, support, privacy, login, 404, 500 and offline screens. Keep transitions interruptible and actions clear.

**Acceptance** — Check direct entry, back, interrupted navigation and recovery.

### P6.5 [done] CMS publishing

**Release** — Tested draft isolation, scheduled publication, cancellation, rollback, hidden work, opt-in profiles and eight editor widths. Added menu, logo and credit controls, image optimization and alt text. Production worker timing remains unverified.

Group CMS navigation. Use typed sections, order, visibility, drafts, previews, version rollback, scheduling, optimized media and alt text, team profiles, CVs, portfolios, menus, branding, footer, SEO and cache refresh. Separate hidden from unavailable.

**Acceptance** — Test unpublished changes, scheduled publication and rollback.

### P6.6 [done] Footer

**Release** — Kept newsletter and navigation above the centered white mark. Tested dark and light contrast, keyboard return, responsive credit and wrapping at eight widths with newsletter enabled locally.

Organize links and newsletter above the large centered, softly faded white official wordmark. Place credit and Back to top below it.

**Acceptance** — Check contrast, wrapping and keyboard return.

### P6.7 [done] Fluffy V7 fidelity

**Release** — Compared five views, verified 27 Blender tracks, closing mouth, forward palms, artwork and six optimized models. No geometry change was needed. Frontend tree is unchanged.

Preserve the corrected Blender and GLB lineage, smooth hair and shoes, mouth closing and opening, aligned headphones, chin, single hem, clean hood, raised palm, official artwork and gestures.

**Acceptance** — Compare front, profile, back, idle and raised paw against the approved V7.

### P6.8 [done] Contextual gestures

**Release** — Checked project gestures, simulated errors and handoff, private welcome poses, repeated taps and seasonal expiry. Ramadan and Eid use Umm al-Qura in Karachi time and can differ from local sightings.

Coordinate gaze, idle, tap, drag, high five, welcome, handoff, celebration, service selection, projects, form feedback, onboarding, admin and scheduled Eid or Ramadan gestures.

**Acceptance** — Check touch, errors, repeated triggers and calendar expiry.

### P6.9 [done] Adaptive rendering

**Release** — Shared lite and full body downloads, mobile poster and context recovery. Tested offscreen pause, tab resume, retry and reduced motion in Chromium. See docs/fluffy-v7.md for software timings. Real phones remain a P7 check.

Profile shared progressive loading and texture compression against roughly 10 MB lite and 13 MB full. Pause offscreen and hidden tabs. Recover WebGL and offer a mobile poster and reduced motion.

**Acceptance** — Compare frame times, memory, tab resume and visual quality.

## P7 — Release quality and resilience

### P7.1 [active] Speed and stability

**Release** — First load JS 234 to 192 kB. Checked 21 paths and eight widths. Local Lighthouse LCP 5.6 s, CLS 0. Consent-based field measurement shipped. Physical phones, GPU frame rates and field p75 pending.

Target field p75 LCP ≤2.5s, INP ≤200ms, CLS ≤0.1, 60 fps desktop and 30 fps low-end 3D. Profile Lighthouse, bundles, fonts, images, lazy loading, queries and CDN.

**Acceptance** — Check physical iOS and Android, JavaScript errors and broken links. Separate lab and field data.

### P7.2 [done] Accessibility

**Release** — All 24 automated axe route checks passed. Verified chart announcements, table mode, focus return, reduced motion and 200% equivalent reflow. Physical assistive technology review remains separate.

Meet WCAG 2.2 AA for contrast, touch, screen reader, 200% zoom, keyboard, motion, tables, charts and dialogs.

**Acceptance** — Test core journeys manually and with automated checks.

### P7.3 [done] Security and privacy

**Release** — Clean install and npm audit passed. Report-only CSP checked on seven local surfaces including Fluffy. Retain only daily directive counts and sanitized incident logs. Review production reports before opt-in enforcement.

Stage CSP report-only before enforcement. Review dependencies, log redaction, retention, alerts, disabled demo routes, authentication and webhook verification.

**Acceptance** — Run permission regressions and check policy reports before rollout.

### P7.4 [done] Recovery drills

**Release** — Local staging restored 105 tables and 897 rows in 1.12 s. Tested retention, separate keys, uploads, corruption rejection and mocked S3 failures. Real bucket access and production rotation were not used.

Encrypt snapshots, separate keys, configure retention and optional off-site S3. Restore to staging and verify integrity and recovery times.

**Acceptance** — Document a clean restore and corrupt backup rejection.

### P7.5 [done] Monitoring

**Release** — Tested route alerts, deduplication, recovery, expiry thresholds and a clean fixture revert. 23 preflight checks passed. Schedule the monitor externally. The local worker was idle and direct TLS expiry is unverified behind the proxy.

Monitor uptime, Node, PHP, queue, errors, disk, database, backups, providers, SSL and links. Document ownership, regression checks, deployment recovery and rollback.

**Acceptance** — Rehearse alerts, route failures and restoring the last healthy release.

### P7.6 [done] Compact chart switcher

**Release** — Owner change in version 1.4. Unified trend and breakdown chart view toggles into one shared compact icon toolbar with vertical separator, arrow-key navigation, persisted breakdown mode, and anchored hint tooltips. Checked eight widths in both themes, keyboard controls, modal expand and local full-stack smoke routes.

Replace loose circular chart buttons on overview and analytics with a shared compact segmented icon switcher, preserving accessible labels, keyboard navigation, theme contrast and fullscreen expand.

**Acceptance** — Check dark and light themes, eight responsive widths from 320px, keyboard navigation, mode persistence and fullscreen dialog.

### P7.7 [done] More chart views and fewer dropdowns

**Release** — Integrated the latest ledger and outcomes changes. Tested 11 chart groups across the overview and analytics, direct filters and export controls, keyboard and saved views, and payment and backup form values. Checked eight widths in both themes with sample traffic.

Keep the shared switcher and verified revenue reports. Add direct choices to short filters and forms. Use comparable views for overlapping groups and part-to-whole views only for distinct categories.

**Acceptance** — Verify both themes at eight widths, all chart modes, keyboard, persistence, form values, table exports and expansion.

### P7.8 [done] Fluffy headset and microphone

**Release** — Straightened the ear cups from 9.82 degrees to level, reduced span by 7.18 percent and reshaped 55 microphone rings. Verified the two new Drive files by SHA-256, all 27 clips, six web models, five preview poses, animated loops, mobile tap, pause, WebGL recovery and remount. The face was preserved.

After the website changes, align both ear cups and their badges in 3D, reduce their apparent spread and smooth the microphone boom. Preserve the face, artwork and animation. Deliver separate editable and runtime files in the owner's Drive handover folder.

**Acceptance** — Check front, side and rear views, both palms, mouth closure, animations, all six compressed models, posters and new Drive copies.

### P7.9 [done] Fluffy shirt hem and blink

**Release** — V7.2 smooths the double ridge at the shirt hem, tucks the torso inside and curves the lashes with a gentle cheek lift through the blink. Verified the Blender and GLB edits, both Drive checksums, 27 clips, six web models, greeting loops, five poses and mobile browser emulation including recovery after WebGL context loss.

Keep the open eyes and headset unchanged. Give the white shirt one clean edge and maintain a warm expression during partial and full eye closure. Preserve the prior Drive editions.

**Acceptance** — Compare the front and angled wave, four stages of eyelid closure, Sleep and Giggle. Check the packed artwork, poses, mobile rendering and both new Drive files.

### P7.10 [done] Fluffy motion and camera review

**Release** — Reviewed 198 renders across 27 clips and a full turn at three elevations. Measured skinned bounds over 1,397 samples. Anchored camera scale at the soles, reduced unnecessary zoom changes and added a soft contact shadow that fades in the air. The V7.2 source rig is unchanged.

Review the whole character in motion and preserve the approved face and artwork.

**Acceptance** — Verify shoe contact, jump clearance, full and portrait views, pause and recovery.

### P7.11 [done] Footer wordmark color reveal

**Release** — The faded signature reveals the original artwork under the pointer or touch. Keyboard focus reveals the full logo. Motion preferences and the home link remain intact.

Keep the large white footer logo quiet at rest and reveal its original colors locally.

**Acceptance** — Check different pointer positions, exit, keyboard focus, touch and reduced motion in both themes.

### P7.12 [done] Full-screen work reel

**Release** — A shared sticky stage replaces stacked cards on the homepage and portfolio. Native scrolling changes the project in depth. Left and right rails select services and projects, with direct case study links.

Show one project per view. Keep the document scrollable in both directions without trapping touch, wheel or keyboard input.

**Acceptance** — Check all projects, service filters, private work requests, keyboard controls, reduced motion, mobile and exit into the next section.

### P7.13 [done] Consistent dropdown insets

**Release** — All Next.js routes inherit a single select treatment. The indicator sits inside the field with dedicated text space and mirrors for right-to-left content. Multiple selection, listboxes and forced colors retain browser affordances.

Use the shared inset for future dropdowns across public, staff and client screens.

**Acceptance** — Check desktop, mobile, native keyboard selection, RTL, forced colors and dynamic controls.

### P7.14 [done] Homepage process, catalogue and project brief

**Release** — Added an interactive four-step process illustration, aligned software and pricing headings, improved project guide choices and connected a brief checklist to the contact form. Tested both themes at five widths, pricing changes, field focus and the guide handoff.

Carry the service and work layout through the remaining homepage sections. Keep the form and real product links functional.

**Acceptance** — Verify the four deliverables, mobile layout, pricing tabs, brief transfer and keyboard navigation without sending a live inquiry.

### P7.15 [done] Studio pages and mobile intake

**Release** — Services, About, Software, Packages, Reviews, Support and Contact share responsive lighting and their own Fluffy reactions. Service navigation follows the visible section. Support forms fit narrow screens and the example scrolls independently.

Bring the homepage styling to inner pages while keeping the path to a quote, review or support ticket clear.

**Acceptance** — Build and typecheck. Check both themes at 320, 390 and 1366 px across the test set. Verify service selection, form focus, review jump, package tabs and estimator with normal and reduced motion. No live submissions.

### P7.16 [done] Portfolio, studio notes and reading layouts

**Release** — Give case studies, the journal, articles and privacy the same interactive scenes. Add clearer demo, licensing and brief actions, safe formatting for published stories, privacy shortcuts and a responsive lost-page illustration. Fit the standalone work stage below navigation without counting its height twice. Load case studies on demand instead of prefetching every hidden project.

Keep the homepage's scroll-driven work deck and use its visual language throughout the public site. Test mobile navigation and reading as well as the first screen.

**Acceptance** — Production build, types, CMS text tests, published article links, project comparison and privacy navigation. Audit 28 local guest routes at 320, 390, 768 and 1440 px in Chromium, recheck changed layouts, then verify the deployed sitemap on mobile. Keep account and payment actions untouched.

### P7.17 [done] Responsive staff desk

**Release** — Refine navigation, analytics, login, inbox, security, CRM details and shared surfaces across the 30 staff modules. Mobile tables present records with a dedicated sorting dialog, labelled selection and conditional pagination. Keep desktop column sizing and pinning.

Keep the analytics-first dashboard and rounded glass surfaces. Give staff predictable access to actions on mobile and check local authenticated screens separately from live guest health.

**Acceptance** — Production build and typecheck. Check staff login and 30 modules at 320, 390, 768 and 1366 px. Check additional CRM, CMS, settings and channel paths at 320 and 390 px. Exercise sorting, column settings, saved views, page size, navigation, theme, analytics filters and search.

### P7.18 [done] Client workspace on mobile and desktop

**Release** — Give sign-in and all six client views shared artwork, rounded cards, light and dark themes, password visibility controls and direct links between related tasks. Use a three-column phone menu with two balanced rows.

Preserve the selected view on refresh and browser navigation. Remove the invitation token from the address bar after reading it. Keep payment, software and project access on the existing PHP endpoints.

**Acceptance** — Run production build and typecheck. Check login and six views from 320 to 1366 px at seven widths. Exercise account access screens, project and support shortcuts, tickets, history, theme and sign-out locally. Check populated invoices, releases and shared files with synthetic responses at 320 and 390 px.

## P8 — Cheetah catalogue and sales

### P8.1 [done] Only two public products

**Release** — Limited new offers to Cheetah and Cheetah Lite. Retired product sales links, legacy seeds and outdated proposal selections are excluded. Earlier buyers retain support and history. Local API, sitemap, pricing, prior quotes, refunds, portal downloads, build, types and eight browser routes at four widths passed. No rows deleted or external listings changed.

Keep Cheetah (cheetah-enterprise) and Cheetah Lite (cheetah-lite). Use a single public catalogue rule in PHP. Retire Cheezify, RestroMaster POS and ViddMate from sales and discovery without deleting project rows, historical orders or files. Keep unrelated work and services intact.

**Acceptance** — Check home, software, portfolio, details, API, Fluffy, inquiry, support, sitemap, search, seeds and caches. Test both software flags, an unexpected sixth product, old buyer support and a revoked download. Roll back the visibility change without restoring a database.

### P8.2 [done] Compare the editions

**Release** — Compared both Cheetah editions on home and software with responsive cards, CMS price and availability, matching license and customization links. Production build, types, eight local routes at four widths, all eight mobile product actions and direct, unavailable and single-edition fixtures passed. P8.1 is live with two products and 23 smoke checks.

Show a balanced pair on home and software, stacked on phones. Use the Cheetah display name and keep the original Enterprise URL and aliases. Compare verified courier, warehouse and picker features. Preserve CMS prices. Show inquiry or checkout per edition.

**Acceptance** — Check both themes, keyboard and touch. Confirm each CTA preselects the right product. Never add a filler card, fictional discount or unverified demo.

### P8.3 [active] Verify checkout per edition

**Release** — Added Super Admin seller, URL and product verification per edition. Unverified mappings fall back to inquiry. Local tests covered mismatched seller, edition changes, duplicate sales, refunds, downloads, admin UI at three widths, build and types. P8.3 and P0.2 remain open for real seller and event evidence. No external verification or purchases ran.

Use P0.2 for seller, URL and product verification. Test one edition before enabling the other. Keep inquiry mode until each mapping passes. Show seller readiness only to authorized staff.

**Acceptance** — Check duplicate events, wrong edition, refund, revocation and existing buyer re-downloads with test sales. Keep P0.2 open pending external evidence.

After P12, prepare and list Cheetah and Cheetah Lite on the official Gumroad account. No listings existed at owner handoff. Recheck the connector or use the signed-in seller UI. Verify the release files, edition-specific pricing, terms, seller and product IDs, test sales and refunds before switching inquiry links to direct checkout.
Use the owner’s product details as the basis for listing copy. Check each edition against its demo before publication. [Cheetah](https://cheetah.creatsify.tech) · [Cheetah Lite](https://cheetah-lite.creatsify.tech)

### P8.4 [done] Scope estimate and PDF

**Release** — Added scope estimates, a 14-day PDF and structured one-time CRM intake. The 15% bundle discount applies to two or more individual extras, never to package rates. Unsupported currencies go to staff. Build, types, server recalculation, expiry, four viewport sizes and a local mobile PDF download with a simulated failed inquiry retry passed. Live estimates worked but PDF returned 503 without the export libraries. The aaPanel build now attempts an isolated install from the Composer lock. Tested a clean install, repeat build and PDF render locally. The autoloader was available after deployment but rendering still returned 503. Moved report font caches to application storage with a private per-request fallback. Tested writable and read-only layouts locally, including cleanup. On the live site an anonymous PDF download returned HTTP 200. Verified the $425 total and the 14-day window without submitting an inquiry.

Extend package selection and Fluffy with scope, add-ons and delivery window. Generate a dated, expiring PDF estimate with exclusions. Attach the structured brief to one CRM inquiry on submission. Keep formal quotes under staff approval.

**Acceptance** — Recalculate server-side. Test changed rates, duplicate submits, offline retry, mobile download and access isolation. Require no newsletter sign-up.

### P8.5 [done] Discovery booking and capacity

**Release** — Added expiring inquiry-email links, shared appointment slots, rescheduling, cancellation, time-zone display, calendar files and separately expiring project capacity. Passed 39 isolated checks including simultaneous claims, mock mail, CSRF and access expiry. Browser checks used simulated delivery and four widths. Real booking remains off until HTTPS, discovery key, secure SMTP and a healthy worker are configured. Before rollback pause scheduling and preserve slot guards through outstanding appointments.

Extend existing slots to verified prospects after inquiry. Offer local time, cancel, reschedule and calendar files. Maintain project start capacity separately with a staff-set expiry.

**Acceptance** — Race two bookings for one slot. Test time changes, expired confirmation, calendar updates and hidden stale capacity. Check worker and mail readiness under P0.8.

### P8.6 [done] Fixed service pilot

**Release** — Implemented an optional Logo & Identity Starter deposit. The CMS controls the base pack. The Super Admin confirms the merchant, two add-on rates, deposit percentage and cancellation terms. Staff confirm client approval before invoicing. The pilot defaults to off. Passed 24 isolated checks with simulated provider events, including duplicate refunds and reconciliation, four browser widths, a production build and type checking. Live merchant activation and provider sandbox verification remain outstanding. Before reverting, disable new links and reconcile outstanding payments.

Pilot one clearly scoped service with optional add-ons, cancellation terms and a deposit via an approved method. Keep custom projects under review and software on Gumroad.

**Acceptance** — Test disabled checkout, duplicate refunds and reconciliation in sandbox. Require verified merchant setup before accepting money.

## P9 — Portfolio and publishing

### P9.1 [active] Verified case studies

**Release** — Added a private case editor with a live preview, evidence and consent checks, version conflicts, withdrawal and draft restoration. Portfolio filters use published industries and project technology. Tested two local fixtures, keyboard switching, mobile and desktop. The first browser check found a navigation overlap and spacing was corrected. Two real cases remain pending approval and sources. The owner deferred Gumroad listing until after P12.

Pilot two approved cases with reusable problem, solution, evidence and outcome blocks. Add industry and stack filters and side-by-side editing preview to the existing CMS.

**Acceptance** — Check consent withdrawal, keyboard comparison, draft isolation and revision rollback. Never mistake a wireframe for a client baseline.

### P9.2 [done] Isolated product demos

**Release** — Both edition pages now load a sample delivery exercise on request inside a unique opaque browser origin. Only Cheetah includes picking. The exercise has no credentials, payments or messaging. It is an interactive walkthrough, not a deployment of the full courier backend. Tested both flows at four widths, text fallback, reset, no iframe before launch and no outgoing frame requests.

Offer on-demand Cheetah demos on an isolated origin with sample data, disabled paid actions and no production credentials.

**Acceptance** — Verify isolation, session reset, no external sends, mobile fallback and no demo load on initial visit.

### P9.3 [done] Responsive media and sharing

**Release** — Preserve public CMS originals and generate responsive WebP sizes, PNG fallback for WebP uploads and social JPEGs with GD. Added preview, download and rebuild in Media. Tested missing GD, retry and byte-identical recovery. The local Cheetah comparison transferred 35,760 bytes at 390px and 72,068 at 1440px with no observed layout shift. Forced WebP failure loaded JPEG. Metadata matched. No Fluffy assets changed. Remove sensitive metadata before uploading public assets. Host GD support needs confirmation. Repeat checks exposed a desktop footer shift of 0.206 during page loading and a WebP error that could precede hydration. Reserved a full viewport for the loading state and detect failed sources on mount. Retested mobile, desktop and early WebP failure twice. The image test now requires layout shift below 0.1.

Extend existing WebP optimization with responsive variants, fallback formats and social previews. Keep original files and review Fluffy variants manually.

**Acceptance** — Measure transferred bytes, layout shifts, metadata, failed retries and original recovery. Check all V7 animations if model assets change.

### P9.4 [done] Scheduled site controls

**Release** — Homepage publishers can schedule one expiring announcement. A Super Admin controls the optional maintenance view for up to 24 hours. Shared preview is private until saved. Tested permissions, stale edits, expiry, dismissal and removal. During local maintenance the admin, client, release, public API and callback handler remained reachable. Checked sharing and structured facts for four local projects. This is a public page view with normal HTTP responses, not an API shutdown. No production maintenance activated. Clear any scheduled window before rollback.

Add expiring announcements and a reversible maintenance preview to existing publishing controls. Validate social cards and structured data against published facts.

**Acceptance** — Test expiry and permissions. Keep admin access, callbacks and monitoring available. Revert without redeployment.

## P10 — Business intelligence

### P10.1 [done] Monthly recurring revenue

**Release** — Separated monthly recurring revenue from net receipts and the next invoices due within 30 days by currency. Enabled schedules use pre-tax subtotal where recorded and legacy totals otherwise. Forecast includes tax. Checked annual USD 1200 as USD 100 monthly, overlapping schedules, cancellations, refunds, scoped exports and four browser widths with local fixtures.

Separate active agreements normalized to a month from recurring cash receipts and forecast by currency. Respect finance access.

**Acceptance** — Check annual, monthly, cancelled, overlapping and refunded examples. An active annual USD 1200 contract contributes USD 100 monthly.

### P10.2 [done] Role-based action list

**Release** — Analytics stays first. The scoped action queue links to overdue invoices, late milestones, unanswered live chats and active allocations over 100%. It flags escalation for staff review without sending messages. Chat target is 15 working minutes, Mon–Fri 09:00–17:00 app time. Milestones use the largest current allocation as contact. Tested assignment, redaction, weekends, duplicates, resolution and four widths.

Keep analytics first. Show permitted overdue invoices, delayed milestones, unanswered conversations and workload risks with owners, deadlines and escalation.

**Acceptance** — Check assignments, working hours, duplicate alerts, resolved items and finance redaction including counts and exports.

### P10.3 [done] Conversion funnel

**Release** — Added consent-based conversion counts per session. Count the first estimator interaction, successful PDF generation or accepted estimate brief, accepted inquiries and confirmed discovery reservations. Later cancellations do not erase the booking event. Verified sales and project wins stay separate. Browser and SQL checks cover four widths, opt-out, typed text exclusion, skipped steps, repeated events and filters.

Build on P1.3 to count estimate starts, completions, accepted inquiries, confirmed bookings and verified outcomes. Separate product sales from agency wins.

**Acceptance** — Test consent withdrawal, duplicates and incomplete journeys. Never collect typed fields or count checkout clicks as purchases.

### P10.4 [done] Explainable lead suggestions

**Release** — Added an optional planning checklist and brief fields. Suggestions use service 40, budget present 30 and timeline 30 with reasons, manual override and no automatic rejection. Converted leads stop receiving suggestions. A separate unchecked option requests one checklist follow-up for a newly confirmed newsletter signup. Tested conversion, missing budget, consent, unsubscribe, duplicate delivery prevention and four widths. Email used a mock. Live delivery needs an enabled newsletter and worker. P10 ready for review.

Suggest a score from submitted service, budget and timeline. Allow manual override. Pilot one optional checklist and opt-in follow-up using existing newsletter tools.

**Acceptance** — Check missing budget, opt-out, conversion and unsubscribe. No automatic rejection or repeated marketing.

## P11 — Client delivery

### P11.1 [planned] Approval inbox

Add a client queue for pending milestones, file revisions and staging previews. Keep private review links and require fresh verification for consequential approvals.

**Acceptance** — Test wrong account, superseded revision, double approval, rejection and a clear decision history. Never unlock work twice.

### P11.2 [planned] Feedback and drafts

Link tickets to project and file revisions. Distinguish included changes, defects and extra scope. Preserve unsent replies across tabs using session memory and add record links.

**Acceptance** — Test browser history, draft discard, logout cleanup and direct links across accounts. Exclude credentials and attachments from drafts.

### P11.3 [planned] Project files

Group private revisions by deliverable. Add controlled uploads and expiring sharing. Keep access credentials in a dedicated password manager or delegated account.

**Acceptance** — Test upload limits, file validation, revocation, expired links and cross-client isolation.

### P11.4 [planned] Retainer usage

Show approved hours used, remaining time and reset date alongside receipts. Add an extra-work approval and a fresh payment-link request.

**Acceptance** — Match staff records at rollover. Verify pending time is excluded, no internal costs leak and a request never creates a charge.

## P12 — Reliability and operations

### P12.1 [planned] Production evidence and recovery

Begin evidence collection alongside P8.1. Track P0.2 seller, P0.5 background 503, P0.6 installed PWA, P0.8 workers and restore, P1.3 field analytics and P7.1 device performance separately. Verify offsite retention and protected audit copies.

**Acceptance** — Record each dated result or blocker in its original phase. Restore to isolation, verify files and rows, and check actual phone results. A guest health check cannot close these items.

### P12.2 [planned] Publishing cache

Invalidate affected public pages when CMS content changes. Keep timed fallback. Exclude authenticated, billing, token and preview responses.

**Acceptance** — Test publish, unpublish, rollback, invalid signatures, CDN delay and concurrent private sessions.

### P12.3 [planned] Notification delivery

Measure inbox delay and worker load. Improve queue visibility and recovery. Pilot server-sent notifications only if polling misses response targets.

**Acceptance** — Check reconnect, deduplication, permission changes and fallback. Never retry an uncertain external send blindly.
