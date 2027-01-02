# Release history

## P10.4 · creatsify-p10.4 · done

Added an optional planning checklist and brief fields. Suggestions use service 40, budget present 30 and timeline 30 with reasons, manual override and no automatic rejection. Converted leads stop receiving suggestions. A separate unchecked option requests one checklist follow-up for a newly confirmed newsletter signup. Tested conversion, missing budget, consent, unsubscribe, duplicate delivery prevention and four widths. Email used a mock. Live delivery needs an enabled newsletter and worker. P10 ready for review.

Baseline `da76cd9`. To roll back, run `git revert creatsify-p10.4`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P10.3 · creatsify-p10.3 · done

Added consent-based conversion counts per session. Count the first estimator interaction, successful PDF generation or accepted estimate brief, accepted inquiries and confirmed discovery reservations. Later cancellations do not erase the booking event. Verified sales and project wins stay separate. Browser and SQL checks cover four widths, opt-out, typed text exclusion, skipped steps, repeated events and filters.

Baseline `ed178ef`. To roll back, run `git revert creatsify-p10.3`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P10.2 · creatsify-p10.2 · done

Analytics stays first. The scoped action queue links to overdue invoices, late milestones, unanswered live chats and active allocations over 100%. It flags escalation for staff review without sending messages. Chat target is 15 working minutes, Mon–Fri 09:00–17:00 app time. Milestones use the largest current allocation as contact. Tested assignment, redaction, weekends, duplicates, resolution and four widths.

Baseline `38fc411`. To roll back, run `git revert creatsify-p10.2`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P10.1 · creatsify-p10.1 · done

Separated monthly recurring revenue from net receipts and the next invoices due within 30 days by currency. Enabled schedules use pre-tax subtotal where recorded and legacy totals otherwise. Forecast includes tax. Checked annual USD 1200 as USD 100 monthly, overlapping schedules, cancellations, refunds, scoped exports and four browser widths with local fixtures.

Baseline `e96b502`. To roll back, run `git revert creatsify-p10.1`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P9.3A · creatsify-p9.3a · Image fallback and loading stability

Repeat checks exposed a desktop footer shift of 0.206 during page loading and a WebP error that could precede hydration. Reserved a full viewport for the loading state and detect failed sources on mount. Retested mobile, desktop and early WebP failure twice. The image test now requires layout shift below 0.1.

Baseline `e3eaaaa`. To roll back, run `git revert creatsify-p9.3a`, rebuild and repeat the image tests.

## P9.4 · creatsify-p9.4 · done

Homepage publishers can schedule one expiring announcement. A Super Admin controls the optional maintenance view for up to 24 hours. Shared preview is private until saved. Tested permissions, stale edits, expiry, dismissal and removal. During local maintenance the admin, client, release, public API and callback handler remained reachable. Checked sharing and structured facts for four local projects. This is a public page view with normal HTTP responses, not an API shutdown. No production maintenance activated. Clear any scheduled window before rollback.

Baseline `bee2628`. To roll back, run `git revert creatsify-p9.4`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P9.3 · creatsify-p9.3 · done

Preserve public CMS originals and generate responsive WebP sizes, PNG fallback for WebP uploads and social JPEGs with GD. Added preview, download and rebuild in Media. Tested missing GD, retry and byte-identical recovery. The local Cheetah comparison transferred 35,760 bytes at 390px and 72,068 at 1440px with no observed layout shift. Forced WebP failure loaded JPEG. Metadata matched. No Fluffy assets changed. Remove sensitive metadata before uploading public assets. Host GD support needs confirmation.

Baseline `4d80b04`. To roll back, run `git revert creatsify-p9.3`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P9.2 · creatsify-p9.2 · done

Both edition pages now load a sample delivery exercise on request inside a unique opaque browser origin. Only Cheetah includes picking. The exercise has no credentials, payments or messaging. It is an interactive walkthrough, not a deployment of the full courier backend. Tested both flows at four widths, text fallback, reset, no iframe before launch and no outgoing frame requests.

Baseline `a17be96`. To roll back, run `git revert creatsify-p9.2`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P9.1 · creatsify-p9.1 · active

Added a private case editor with a live preview, evidence and consent checks, version conflicts, withdrawal and draft restoration. Portfolio filters use published industries and project technology. Tested two local fixtures, keyboard switching, mobile and desktop. The first browser check found a navigation overlap and spacing was corrected. Two real cases remain pending approval and sources. The owner deferred Gumroad listing until after P12.

Baseline `99ba1f0`. To roll back, run `git revert creatsify-p9.1`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P8.6 · creatsify-p8.6 · done

Implemented an optional Logo & Identity Starter deposit. The CMS controls the base pack. The Super Admin confirms the merchant, two add-on rates, deposit percentage and cancellation terms. Staff confirm client approval before invoicing. The pilot defaults to off. Passed 24 isolated checks with simulated provider events, including duplicate refunds and reconciliation, four browser widths, a production build and type checking. Live merchant activation and provider sandbox verification remain outstanding. Before reverting, disable new links and reconcile outstanding payments.

Baseline `afc7207`. To roll back, run `git revert creatsify-p8.6`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P8.4B · creatsify-p8.4b · PDF cache recovery

Use a writable report cache or a private disposable directory. Tested normal generation, a read-only application path and cleanup on exit. Log error type and source location without request contents. Revert this commit to use the former export cache.

## P8.5 · creatsify-p8.5 · done

Added expiring inquiry-email links, shared appointment slots, rescheduling, cancellation, time-zone display, calendar files and separately expiring project capacity. Passed 39 isolated checks including simultaneous claims, mock mail, CSRF and access expiry. Browser checks used simulated delivery and four widths. Real booking remains off until HTTPS, discovery key, secure SMTP and a healthy worker are configured. Before rollback pause scheduling and preserve slot guards through outstanding appointments.

Baseline `e3bce66`. To roll back, run `git revert creatsify-p8.5`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P8.4A · creatsify-p8.4a · PDF dependency recovery

Live PDF generation returned 503. Bootstrap missing Composer libraries during aaPanel builds. Tested clean install, autoload, PDF output and repeat-build behavior locally. Revert the commit to stop bootstrapping. Keep existing dependencies for historical exports.

## P8.4 · creatsify-p8.4 · done

Added scope estimates, a 14-day PDF and structured one-time CRM intake. The 15% bundle discount applies to two or more individual extras, never to package rates. Unsupported currencies go to staff. Build, types, server recalculation, expiry, four viewport sizes and a local mobile PDF download with a simulated failed inquiry retry passed. Production PDF rendering depends on the existing export libraries.

Baseline `5330e6b`. To roll back, run `git revert creatsify-p8.4`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P8.3 · creatsify-p8.3 · active

Added Super Admin seller, URL and product verification per edition. Unverified mappings fall back to inquiry. Local tests covered mismatched seller, edition changes, duplicate sales, refunds, downloads, admin UI at three widths, build and types. P8.3 and P0.2 remain open for real seller and event evidence. No external verification or purchases ran.

Baseline `770595b`. To roll back, run `git revert creatsify-p8.3`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P8.2 · creatsify-p8.2 · done

Compared both Cheetah editions on home and software with responsive cards, CMS price and availability, matching license and customization links. Production build, types, eight local routes at four widths, all eight mobile product actions and direct, unavailable and single-edition fixtures passed. P8.1 is live with two products and 23 smoke checks.

Baseline `cde02ef`. To roll back, run `git revert creatsify-p8.2`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## P8.1 · creatsify-p8.1 · done

Limited new offers to Cheetah and Cheetah Lite. Retired product sales links, legacy seeds and outdated proposal selections are excluded. Earlier buyers retain support and history. Local API, sitemap, pricing, prior quotes, refunds, portal downloads, build, types and eight browser routes at four widths passed. No rows deleted or external listings changed.

Baseline `904ad8b`. To roll back, run `git revert creatsify-p8.1`, rebuild, verify both remotes and recheck live routes. Preserve existing buyer and inquiry records.

## Plan v1.16 · planning only

P8–P12 add 21 planned steps. Start with two Cheetah editions. Six earlier checks remain active. No product, price, database or runtime change in this revision. Baseline a9f6eca. Revert the plan commit to restore v1.15.

## P7.18 · creatsify-p7.18 · done

Give sign-in and all six client views shared artwork, rounded cards, light and dark themes, password visibility controls and direct links between related tasks. Use a three-column phone menu with two balanced rows.

Baseline `2d7a905`. Roll back with `git revert creatsify-p7.18`, rebuild and verify both remotes and the live pages.

## P7.17 · creatsify-p7.17 · done

Refine navigation, analytics, login, inbox, security, CRM details and shared surfaces across the 30 staff modules. Mobile tables present records with a dedicated sorting dialog, labelled selection and conditional pagination. Keep desktop column sizing and pinning.

Baseline `25b2a79`. Roll back with `git revert creatsify-p7.17`, rebuild and verify both remotes and the live pages.

## P7.16 · creatsify-p7.16 · done

Give case studies, the journal, articles and privacy the same interactive scenes. Add clearer demo, licensing and brief actions, safe formatting for published stories, privacy shortcuts and a responsive lost-page illustration. Fit the standalone work stage below navigation without counting its height twice. Load case studies on demand instead of prefetching every hidden project.

Baseline `97aec29`. Roll back with `git revert creatsify-p7.16`, rebuild and verify both remotes and the live pages.

## P7.15 · creatsify-p7.15 · done

Services, About, Software, Packages, Reviews, Support and Contact share responsive lighting and their own Fluffy reactions. Service navigation follows the visible section. Support forms fit narrow screens and the example scrolls independently.

Baseline `eee2d3d`. Roll back with `git revert creatsify-p7.15`, rebuild and verify both remotes and the live pages.

## P7.14 · creatsify-p7.14 · done

Added an interactive four-step process illustration, aligned software and pricing headings, improved project guide choices and connected a brief checklist to the contact form. Tested both themes at five widths, pricing changes, field focus and the guide handoff.

Baseline `fc4b26a`. Roll back with `git revert creatsify-p7.14`, rebuild and verify both remotes and the live pages.

## P7.13 · creatsify-p7.13 · done

All Next.js routes inherit a single select treatment. The indicator sits inside the field with dedicated text space and mirrors for right-to-left content. Multiple selection, listboxes and forced colors retain browser affordances.

Baseline `052af8d`. Roll back with `git revert creatsify-p7.13`, rebuild and verify both remotes and the live pages.

## P7.12 · creatsify-p7.12 · done

A shared sticky stage replaces stacked cards on the homepage and portfolio. Native scrolling changes the project in depth. Left and right rails select services and projects, with direct case study links.

Baseline `4ac7572`. Roll back with `git revert creatsify-p7.12`, rebuild and verify both remotes and the live pages.

## P7.11 · creatsify-p7.11 · done

The faded signature reveals the original artwork under the pointer or touch. Keyboard focus reveals the full logo. Motion preferences and the home link remain intact.

Baseline `f43b473`. Roll back with `git revert creatsify-p7.11`, rebuild and verify both remotes and the live pages.

## P7.10 · creatsify-p7.10 · done

Reviewed 198 renders across 27 clips and a full turn at three elevations. Measured skinned bounds over 1,397 samples. Anchored camera scale at the soles, reduced unnecessary zoom changes and added a soft contact shadow that fades in the air. The V7.2 source rig is unchanged.

Baseline `619d9f9`. Roll back with `git revert creatsify-p7.10`, rebuild and verify both remotes and the live pages.

## P7.9 · creatsify-p7.9 · done

V7.2 smooths the double ridge at the shirt hem, tucks the torso inside and curves the lashes with a gentle cheek lift through the blink. Verified the Blender and GLB edits, both Drive checksums, 27 clips, six web models, greeting loops, five poses and mobile browser emulation including recovery after WebGL context loss.

Baseline `952ec7e`. Roll back with `git revert creatsify-p7.9`, rebuild and verify the model and poster URLs. The V7.1 pair remains in Drive.

## P7.8 · creatsify-p7.8 · done

Straightened the ear cups from 9.82 degrees to level, reduced span by 7.18 percent and reshaped 55 microphone rings. Verified the two new Drive files by SHA-256, all 27 clips, six web models, five preview poses, animated loops, mobile tap, pause, WebGL recovery and remount. The face was preserved.

Baseline `4b5373e`. Roll back with `git revert creatsify-p7.8`, rebuild and verify both remotes and live routes. Original model files remain separate.

## P7.7 · creatsify-p7.7 · done

Integrated the latest ledger and outcomes changes. Tested 11 chart groups across the overview and analytics, direct filters and export controls, keyboard and saved views, and payment and backup form values. Checked eight widths in both themes with sample traffic.

Baseline `f3b7ddd`. Roll back with `git revert creatsify-p7.7`, rebuild and verify both remotes and live routes. Original model files remain separate.

## P1.5 · creatsify-p1.5-ledger · done

Activated P2-ledger business performance and revenue intelligence on `/api/v1/admin/business` and `/admin`. Added per-currency net cash receipts (invoices minus refunds plus verified Gumroad sales), outstanding and overdue receivables, recurring billing revenue and active schedules, order averages, expenses, delivery labor costs, conditional gross margins (hidden when labor entries are unpriced or restricted), verified proposal wins/losses/win rate and averages, client/service/source breakdowns, project profitability and permission-gated CSV export. Passed 21 isolated SQL/role tests, build, types and eight-width dark/light Chromium verification. Unrecorded ad-spend ROI stays hidden.

Baseline `c11adad`. Run `git revert creatsify-p1.5-ledger` for code rollback, rebuild, check both remotes and live routes. Keep private backups and additive tables intact.

## P1.3 · creatsify-p1.3-outcomes · active

Aligned `traffic_context` and `traffic_sessions` to `utf8mb4_unicode_ci` with self-healing migration on MariaDB/MySQL and wired permission-scoped server-verified outcomes (`first_staff_reply`, `purchase_verified`, `project_won`) into `/api/v1/admin/traffic?detail=1` and `/admin/analytics`, kept strictly separate from visitor session attribution. All 45 assertions in `tests/traffic.php`, frontend typecheck/build and Chromium dark/light checks passed. Host GeoIP, approved campaign slugs and 90-day pruning remain operator setup.

Baseline `630199e`. Run `git revert creatsify-p1.3-outcomes` for code rollback, rebuild, check both remotes and live routes. Keep private backups and additive tables intact.

## P7.6 · creatsify-p7.6 · done

Owner change in version 1.4. Unified trend and breakdown chart view toggles into one shared compact icon toolbar with vertical separator, arrow-key navigation, persisted breakdown mode, and anchored hint tooltips. Checked eight widths in both themes, keyboard controls, modal expand and local full-stack smoke routes.

Baseline `29974e8`. Run `git revert creatsify-p7.6` for code rollback, rebuild, check both remotes and live routes. Keep private backups and additive tables intact.

## P7.5 · creatsify-p7.5 · done

Tested route alerts, deduplication, recovery, expiry thresholds and a clean fixture revert. 23 preflight checks passed. Schedule the monitor externally. The local worker was idle and direct TLS expiry is unverified behind the proxy.

Baseline `f120727`. Run `git revert creatsify-p7.5` for code rollback, rebuild, check both remotes and live routes. Keep private backups and additive tables intact. Review external settings separately.

## P7.4 · creatsify-p7.4 · done

Local staging restored 105 tables and 897 rows in 1.12 s. Tested retention, separate keys, uploads, corruption rejection and mocked S3 failures. Real bucket access and production rotation were not used.

Baseline `817b55f`. Run `git revert creatsify-p7.4` for code rollback, rebuild, check both remotes and live routes. Keep private backups and additive tables intact. Review external settings separately.

## P7.3 · creatsify-p7.3 · done

Clean install and npm audit passed. Report-only CSP checked on seven local surfaces including Fluffy. Retain only daily directive counts and sanitized incident logs. Review production reports before opt-in enforcement.

Baseline `b94e5ba`. Run `git revert creatsify-p7.3` for code rollback, rebuild, check both remotes and live routes. Keep private backups and additive tables intact. Review external settings separately.

## P7.2 · creatsify-p7.2 · done

All 24 automated axe route checks passed. Verified chart announcements, table mode, focus return, reduced motion and 200% equivalent reflow. Physical assistive technology review remains separate.

Baseline `48a140a`. Run `git revert creatsify-p7.2` for code rollback, rebuild, check both remotes and live routes. Keep private backups and additive tables intact. Review external settings separately.

## P7.1 · creatsify-p7.1 · active

First load JS 234 to 192 kB. Checked 21 paths and eight widths. Local Lighthouse LCP 5.6 s, CLS 0. Consent-based field measurement shipped. Physical phones, GPU frame rates and field p75 pending.

Baseline `7a451dc`. Run `git revert creatsify-p7.1` for code rollback, rebuild, check both remotes and live routes. Keep private backups and additive tables intact. Review external settings separately.

## P6.9 · creatsify-p6.9 · done

Shared lite and full body downloads, mobile poster and context recovery. Tested offscreen pause, tab resume, retry and reduced motion in Chromium. See docs/fluffy-v7.md for software timings. Real phones remain a P7 check.

Baseline `10df11b`. Run `git revert creatsify-p6.9` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P6.8 · creatsify-p6.8 · done

Checked project gestures, simulated errors and handoff, private welcome poses, repeated taps and seasonal expiry. Ramadan and Eid use Umm al-Qura in Karachi time and can differ from local sightings.

Baseline `9de296c`. Run `git revert creatsify-p6.8` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P6.7 · creatsify-p6.7 · done

Compared five views, verified 27 Blender tracks, closing mouth, forward palms, artwork and six optimized models. No geometry change was needed. Frontend tree is unchanged.

Baseline `7c4c3da`. Run `git revert creatsify-p6.7` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P6.6 · creatsify-p6.6 · done

Kept newsletter and navigation above the centered white mark. Tested dark and light contrast, keyboard return, responsive credit and wrapping at eight widths with newsletter enabled locally.

Baseline `ad4a9fa`. Run `git revert creatsify-p6.6` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P6.3A · creatsify-p6.3a · done

Owner change in version 1.3. Removed preview dialogs, added a full collection and responsive 3D scrolling on both routes. Checked CTA, touch, back, filters and reduced motion. Fixed blank menu defaults.

Baseline `9820786`. Run `git revert creatsify-p6.3a` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P6.5 · creatsify-p6.5 · done

Tested draft isolation, scheduled publication, cancellation, rollback, hidden work, opt-in profiles and eight editor widths. Added menu, logo and credit controls, image optimization and alt text. Production worker timing remains unverified.

Baseline `32c2f7a`. Run `git revert creatsify-p6.5` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P6.4 · creatsify-p6.4 · done

Added page-specific next steps, sign-in guidance and error boundaries. Checked direct entry, quick back navigation, responsive layout and offline retry. No production outage was induced.

Baseline `3ac18a6`. Run `git revert creatsify-p6.4` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P6.3 · creatsify-p6.3 · done

Tested responsive previews, keyboard containment, Escape, focus return, parallax and reduced motion. Before views are labelled wireframe studies. No historical client screenshots were supplied.

Baseline `85c4171`. Run `git revert creatsify-p6.3` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P6.2 · creatsify-p6.2 · done

Default order puts software after work and questions after the form. Preserved published layouts. Tested repeat visits, poster fallback, both paw links and calls to action at eight widths.

Baseline `f02fc6d`. Run `git revert creatsify-p6.2` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P6.1 · creatsify-p6.1 · done

Captured 17 routes in both themes. Fixed the 578 px mobile overflow on missing pages and tested keyboard entry and recovery at eight widths. See docs/portfolio-audit.md.

Baseline `f7e8843`. Run `git revert creatsify-p6.1` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P5.4 · creatsify-p5.4 · done

Fourteen triggers support team alerts, with optional inquiry assignment and approved welcome emails. Dry runs, delayed cancellation, replay, retry, opt-out, access revocation and eight browser widths passed. Verify the production worker and mail provider separately.

Baseline `c3532bc`. Run `git revert creatsify-p5.4` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P5.3 · creatsify-p5.3 · done

Eleven local draft types support CRM, support, delivery, traffic and content. Tested access isolation, forbidden actions, editing and eight widths. Staff must verify text and use the original approval flow.

Baseline `4b3a090`. Run `git revert creatsify-p5.3` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P5.2 · creatsify-p5.2 · done

Added a bilingual brief builder, current package estimates and support guidance. Tested missing knowledge, price changes, handoff context and consent banner clearance at eight widths. Handoff was simulated without sending alerts.

Baseline `fdf0aa6`. Run `git revert creatsify-p5.2` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P5.1 · creatsify-p5.1 · done

Local by default. Super Admin controls the OpenAI model and shared daily call cap. Tested disabled mode, redaction, exhausted quota, timeout and eight screen widths with simulated responses. No paid provider requests.

Baseline `879ba42`. Run `git revert creatsify-p5.1` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P4.6 · creatsify-p4.6 · done

Tested tagged A/B drafts, consent history, opt-out and resubscription after approval, signed feedback, suppression and verified retries. Mobile checks also covered SMS composer visibility and read state. Production delivery, worker and conversion feeds require separate verification.

Baseline `de40177`. Run `git revert creatsify-p4.6` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P4.5 · creatsify-p4.5 · done

Owner-only controls cover inbox modes, local sandbox checks, TLS probes, usage, limits and reconciliation. Tested role denial, redaction, holds and mode changes at eight widths. Live provider authentication and worker health still need operator verification.

Baseline `be4cab8`. Run `git revert creatsify-p4.5` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P4.4 · creatsify-p4.4 · done

Tested WhatsApp reply windows and opt-out, SMS units, delayed receipts, signed relay events, duplicate submissions and uncertain-send holds. Static Meta templates, provider keys and USD estimates require operator setup. No live sends.

Baseline `a704358`. Run `git revert creatsify-p4.4` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P4.3 · creatsify-p4.3 · done

Revision checks reject competing claims. Tested transfer, release, staff-only notes, tags, availability, archive, response targets and responsive layouts. Inbox ownership does not grant CRM access.

Baseline `9f3a4a2`. Run `git revert creatsify-p4.3` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P4.2 · creatsify-p4.2 · done

Browser checks covered long links, keyboard submission, failed-send drafts, quoting, ticket attachments and eight widths. Saved replies stay in the current tab. Only linked tickets accept private uploads up to 2 MB.

Baseline `ce808af`. Run `git revert creatsify-p4.2` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P4.1 · creatsify-p4.1 · done

The unified inbox keeps chat and phone links alongside email inquiries, portal projects and tickets. Tested row isolation, back navigation, drawer, drafts and scroll locally at eight widths. External sends were not exercised.

Baseline `0ad1e99`. Run `git revert creatsify-p4.1` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P3.6 · creatsify-p3.6 · done

Passed twelve local support checks and eight browser widths. Super Admin publishes half-hour slots. Three active appointments per organization. In-app notices cover replies and bookings. External calendars and email were not used.

Baseline `f4c927c`. Run `git revert creatsify-p3.6` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P3.5 · creatsify-p3.5 · done

Nine library checks and eight browser widths passed. Single-use ZIP tickets expire after five minutes. Revocations block prepared downloads. Real orders need Gumroad events and a private operator-managed release manifest.

Baseline `8cfe0c3`. Run `git revert creatsify-p3.5` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P3.4 · creatsify-p3.4 · done

P2 balances matched after tax, credit, payment and refund. Invoice and two receipt PDFs tested locally at eight viewport widths. Enabled payment methods use existing staff-issued links. Real payments remain off.

Baseline `c3d0ed8`. Run `git revert creatsify-p3.4` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P3.3 · creatsify-p3.3 · done

Staff can publish updates and approved files under Delivery → Files. Ten local checks and eight widths passed, including private downloads, revocation, comments and version decisions.

Baseline `a8df5c4`. Run `git revert creatsify-p3.3` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P3.2 · creatsify-p3.2 · done

Local empty and multi-project checks passed. Fluffy guidance remembers dismissal across visits at eight tested widths. File and meeting feeds populate with P3.3 and P3.6.

Baseline `6373179`. Run `git revert creatsify-p3.2` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P3.1 · creatsify-p3.1 · done

Invite contacts from CRM. Registration defaults to off. Optional purchase activation requires a staff-linked sale and email proof. Passed local access and eight-width browser checks. Verify SMTP, MFA key and live invitations separately.

Baseline `c63922e`. Run `git revert creatsify-p3.1` for code rollback, rebuild, verify both branches and check live routes. Preserve private data and reconcile external actions separately.

## P2.2A · creatsify-p2.2a · done

Linked agreements, proposals, billing, payment history and private file revisions to the client timeline. Lifetime value separates net receipts and verified Gumroad sales by currency. Check seller, buyer, product and sale ID before linking. Passed 25 isolated checks and eight Chromium widths. Real Gumroad verification still requires the seller setup.

Baseline `e9168a6`. Use `git revert creatsify-p2.2a` for code rollback, rebuild and recheck both branches and live routes. Retain history and reconcile external activity separately.

## P2.7 · creatsify-p2.7 · done

Added dependencies, workload, time and pricing, deadlines, private file revisions and staff approval, discussions, handover checks, health and retainers. Files are capped at 2 MB. Estimated margin uses project value less logged labor costs before other expenses. Passed 47 local checks, private download verification, build and eight Chromium widths.

Baseline `6a0fa98`. Use `git revert creatsify-p2.7` for code rollback, rebuild and recheck both branches and live routes. Retain history and reconcile external activity separately.

## P2.6C · creatsify-p2.6c · done

The optional PKR adapter uses a hosted form and server order inquiry for confirmed payments and full reversals. Passed 22 local checks. Stripe and both wallets are disabled. Merchant profiles, live callback delivery and sandbox accounts remain unverified. Partial Easypaisa reversals require manual reconciliation.

Baseline `4a597d2`. Use `git revert creatsify-p2.6c` for code rollback, rebuild and recheck both branches and live routes. Retain history and reconcile external activity separately.

## P2.6B · creatsify-p2.6b · done

Added an off-by-default PKR JazzCash adapter for password-free hosted MPAY profiles. Passed 16 local form and signature checks. Verify the merchant profile, signed refunds and sandbox delivery before activation.

Baseline `971e26d`. Use `git revert creatsify-p2.6b` for code rollback, rebuild and recheck both branches and live routes. Retain history and reconcile external activity separately.

## P2.6A · creatsify-p2.6a · done

Registered disabled Stripe Checkout for eligible merchants. Verify timestamp, signature, order, mode and incremental refunds. Passed 31 Stripe fixtures and 43 shared payment checks. Merchant sandbox and live approval remain external.

Baseline `5cd1cc0`. Use `git revert creatsify-p2.6a` for code rollback, rebuild and recheck both branches and live routes. Retain history and reconcile external activity separately.

## P2.6 · creatsify-p2.6 · active

Super Admin can select inquiry-only, manual transfer or approved online providers. Added expiring links, payment reconciliation and staff-approved recurring invoices for subscriptions and maintenance. No automatic charges. Passed 43 local checks, a production build and Chromium tests at eight widths. Merchant onboarding and provider tests are separate.

Baseline `5af977f`. Use `git revert creatsify-p2.6` for code rollback, rebuild and recheck both branches and live routes. Retain history and reconcile external activity separately.

## P2.5 · creatsify-p2.5 · done

Staff can issue numbered invoices from approved proposals, milestones or manual lines. Added payments, partial refunds, credits, expenses, tax, cancellations, reminders and PDF statements, invoices and receipts. Passed 39 local checks and an eight-width browser flow. Mail was simulated. Totals are separate per currency.

Baseline `48f2272`. Use `git revert creatsify-p2.5` for code rollback, rebuild and recheck both branches and live routes. Retain history and reconcile external activity separately.

## P2.4 · creatsify-p2.4 · done

Versioned scope, NDA and maintenance agreements have expiring email verification, explicit optional typed signature consent and 30-day staff renewal reminders. Acceptance on previous revisions is preserved. Tested 15 local cases and Chromium at eight widths with a test inbox. No legal certification or live mail delivery was tested.

Baseline `3b3202c`. Use `git revert creatsify-p2.4` for code rollback, rebuild and recheck both branches and live routes. Retain history and reconcile external activity separately.

## P2.3D · creatsify-p2.3d · done

Create a planning project once from a verified, accepted proposal revision. Preserve client, scope, terms, exact deal value and currency. Restrict access to the linked project. Do not record revenue or payment.

**Acceptance** — Checked access, approval, project terms, exact totals, duplicate prevention and rollback locally. Production build and signed-in Chromium checks passed.

Baseline `6937a8d`. Roll back code with `git revert creatsify-p2.3d`, then repeat build, tests and live checks. Preserve the records and decision history.

## P2.3C · creatsify-p2.3c · done

Staff with sending permission can create, replace or revoke an expiring link for the latest revision and share it manually. Verify access to the recorded mailbox with a limited-use code before revealing terms. Record one acceptance, decline or change request with name and feedback. Lock accepted proposals. This records mailbox verification, not a legal signature.

**Acceptance** — 37 local checks covered expiry, code limits, superseded links, permissions and duplicate decisions. Production build and separate staff and guest Chromium sessions passed, including 320 px. Used a local mail stub. Real SMTP still needs verification.

Baseline `704e3bf`. Roll back code with `git revert creatsify-p2.3c`, then repeat build, tests and live checks. Preserve the records and decision history.

## P2.3B · creatsify-p2.3b · done

Drafts and team templates share a searchable picker for active, fixed-price service packages and available software. USD is used for dollar labels. Match the quote currency and retain billing units. Recheck price, description, promotion and availability on save. A manual line is an explicit override. Existing snapshots remain unchanged.

**Acceptance** — Passed 16 local cases covering CMS prices, mixed currencies, promotion expiry, paging, permissions and preserved revisions. Checked production build, Chromium desktop, 320 px mobile, picker dismissal and draft totals.

Baseline `c04600a`. Roll back code with `git revert creatsify-p2.3b`, then repeat build, tests and live checks. Preserve existing data.

## P2.3A · creatsify-p2.3a · done

Shared templates use separate view, create and edit grants. A blank template editor shares pricing rules with private drafts. Search current versions, preview history and start a proposal from the latest version. Client details never autofill a template. Drafts retain the source revision.

**Acceptance** — Passed 14 local cases including concurrent edits, privacy, permissions and pagination, the production build and Chromium desktop and 320 px mobile flows.

Baseline `5ae81ca`. Roll back code with `git revert creatsify-p2.3a`, then repeat build, tests and live checks. Preserve existing data.

## P2.3 · creatsify-p2.3 · active

Staff can save private proposal revisions on the client profile with manual lines, fixed discount, tax rounded once after discount, scope, exclusions, revisions, milestones and timeline. Ten two-decimal currencies are supported. Versions preserve client and price snapshots and export as draft PDFs. Added proposal grants and assignment checks. Tested 20 cases, CSRF, build, desktop PDF and mobile revisions. Catalogue and template versions, expiring decisions and approved conversions remain open.

Baseline `2abe5e9`. Run `git revert creatsify-p2.3` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P2.2 · creatsify-p2.2 · active

Client profiles now include up to 30 additional contacts, internal meeting and call logs, and a ten-item timeline filtered by module and assignment. Links use record IDs. Counts, notes summaries, edits and contact revisions are permission checked. Tested 14 database cases, local roles, CSRF, production build and Chromium desktop and mobile flows. Proposals, contracts, billing, verified purchase attribution, files and lifetime value remain open. Meetings are logged internally without sending invitations.

Baseline `50f107c`. Run `git revert creatsify-p2.2` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P2.1 · creatsify-p2.1 · done

Inquiries now share a scoped board and table with stage settings, owner, source, score, amount, probability, follow-ups and inactivity reminders. Lost leads need a reason. Reviewed same-email merges archive the duplicate and join visible history until restored. The board uses SQL window functions (MySQL 8 or compatible MariaDB). Tested 15 pipeline cases, role and CSRF checks, production build, desktop drag and table edits, and mobile merge review.

Baseline `c569981`. Run `git revert creatsify-p2.1` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P1.6 · creatsify-p1.6 · done

Ctrl/Cmd K searches permitted pages and five record types with arrow keys and six session-only recents. Search and locked inquiry edits recheck row scope. Chromium checked wide mobile content, hidden and pinned columns, saved widths, page boundaries and keyboard navigation. Local exports generated CSV, XLSX and PDF. Expired and reassigned data tests passed. Production worker verification remains under P0.8.

Baseline `6cd2328`. Run `git revert creatsify-p1.6` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P1.5 · creatsify-p1.5 · blocked

Released six weekly or monthly activity periods for inquiries, CRM transfers, new projects, deliveries and first staff replies. Local SQL, role checks and desktop/mobile Chromium passed, including the year boundary. Financial and win/loss reporting still requires P2 transaction and outcome records. No deal values are presented as payments.

Baseline `8c92fbd`. Run `git revert creatsify-p1.5` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P1.4 · creatsify-p1.4 · done

Added line, pie, donut and radial views alongside area, bars and tables. Twelve cohort breakdowns include landing and exit pages, geography, first service and inquiry rates. Missing days have an observed flag and gaps. SQL fixtures and Chromium checked shared filters, expanded views, empty results and totals against both CSV exports. Build and types passed.

Baseline `6525c46`. Run `git revert creatsify-p1.4` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P1.3 · creatsify-p1.3 · active

Consent, withdrawal, DNT/GPC, bot filtering, event aliases, first touch, normalized pages and browser families, repeat estimates, service, package, chat, handoff and checkout intent added. Local PHP and Chromium checks passed. Verified orders and staff replies remain separate from visitor attribution. P2 must supply project wins. Host GeoIP, approved campaign slugs and opt-in 90-day pruning need operator setup.

Baseline `10b937a`. Run `git revert creatsify-p1.3` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P1.2 · creatsify-p1.2 · done

Traffic filters and saved chart preferences precede workload cards. Active allocations, handoffs, blocked tasks, alerts and owner-only worker health and audit events are separate from traffic. Financial totals stay hidden until P2. Chromium passed 320–1920 px. Local owner, admin, editor and assigned-role tests, build and types passed.

Baseline `39cb435`. Run `git revert creatsify-p1.2` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P1.1 · creatsify-p1.1 · done

Shared glass and control tokens, navigation focus, notification drawer, search focus, dismissible messages and section retry. Local Chromium covered both themes at 320 and 1440 px, reduced motion, keyboard and a simulated session failure. Production build and types passed.

Baseline `10397aa`. Run `git revert creatsify-p1.1` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P0.8 · creatsify-p0.8 · active

Added read-only readiness checks, build revision reporting, webhook verification and both upload folders in encrypted backups. Tested seven mock deployments, cron heartbeat, Composer requirements, 1,100 rows each in CSV, XLSX and PDF and a 52-table staging restore. Production PM2 ownership, cron, keys, provider delivery and restore still need host verification.

Baseline `a01b908`. Run `git revert creatsify-p0.8` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P0.7 · creatsify-p0.7 · done

Local authenticated HTTP checks passed for owner, admin, editor, assigned role, inactive and guest, including CSRF, rotation, MFA replay, reset, upload and export denials. Added automated session expiry and attachment checks and fixed the CMS photo path. No production account used. The new service worker route also returned no-store live.

Baseline `fdae2d2`. Run `git revert creatsify-p0.7` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## v1.2 · P0.6A · creatsify-p0.6a

The live manifest now returns application/manifest+json. The CDN still cached the JavaScript worker for four hours, so the new registration uses a no-store route. Checked build, headers, offline navigation and reconnect. Revert with `git revert creatsify-p0.6a` and retest against baseline `2ac857d`.

## P0.6 · creatsify-p0.6 · active

Added a correctly typed public manifest, worker revalidation, reconnect update and www sitemap URLs. Nginx syntax, both app identities, offline recovery and headers passed locally. Crawled 23 live sitemap URLs, titles and social images. Edge cache, legacy aaPanel rule, installed device upgrade and Search Console still need verification.

Baseline `10ec67e`. Run `git revert creatsify-p0.6` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P0.5 · creatsify-p0.5 · active

Contact and support now save once before dispatch, reuse receipts on retry and offer optional Turnstile. Tested rollback, provider outage and mobile draft retention after a failed request. Two live mobile loads returned 200 with no observed background failure. Original 503 cause needs edge and origin logs. Turnstile keys are optional and untested live.

Baseline `aea9f67`. Run `git revert creatsify-p0.5` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P0.4 · creatsify-p0.4 · done

Evidence and consent now gate all reviews, media and case links. Legacy reviews remain private until checked. Removed invented claims, exposed private fields, automatic seeds and the rating cap. Added manual invitations. Tested zero, eight perfect, mixed ratings, withdrawal and four mobile views. Owner review of existing evidence is outstanding.

Baseline `9180268`. Run `git revert creatsify-p0.4` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P0.3 · creatsify-p0.3 · done

Public WhatsApp now requires owner confirmation, suppresses the sample and never inherits internal numbers. Validated email, social links, hours and location. Tested invalid and confirmed settings plus mobile fallbacks on home, contact and detail. The owner still needs to confirm a real number to show WhatsApp.

Baseline `7bb2744`. Run `git revert creatsify-p0.3` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P0.2 · creatsify-p0.2 · active

Added Gumroad product mapping, license terms, checkout modes and a server-confirmed sales ledger with refund revocation. Local fixtures cover invalid links, wrong seller, duplicate and refunded sales. Mobile checked five inquiry fallbacks. All five public URLs were missing. Provider account verification and real event delivery remain pending. No entitlements issued.

Baseline `1c5bffc`. Run `git revert creatsify-p0.2` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## P0.1 · creatsify-p0.1 · done

CMS price labels, optional UTC promotions, availability and checkout mode now feed catalogue views, Fluffy and license inquiries. The service estimator stays separate. Tested expiry, changed prices, unavailable items, legacy price links and five routes at 360 and 1440 px. Existing orders and quotes were untouched.

Baseline `d87e5d0`. Run `git revert creatsify-p0.1` to roll back code, leaving additive database fields intact. Repeat regression, build and live checks.

## v1.1 · M00 · creatsify-m00

- Added synchronized English and Roman Urdu plans, per-milestone checklists, release tracking and structural tests. Updated the staff component guide. The previous migration record is [archived](STUDIO-MIGRATION.md).
- Baseline `4150e63`. Resolve the release commit with `git rev-parse creatsify-m00^{commit}`. Revert with `git revert creatsify-m00` on a clean branch and repeat the release checks. This release changes documentation and development checks only.
- Verification includes the plan tests, staged parity check, PHP suites, SMS segments, PWA checks, Next production build, TypeScript, 16 public route checks and guest login rendering in Chromium at 360 and 1440 px. Authenticated production actions, server logs and provider dispatch remain unverified.

## v1.0 · Planning baseline

Initial Roman Urdu proposal after live review. Earlier delivery checkpoints include staff foundation `5c237b6`, scoped APIs `f92d027`, Next desk migration `5858688`, aaPanel routing `2ad88c1`, webhook retries `7062b17` and separate Config and URL rewrite guidance `4150e63`.
