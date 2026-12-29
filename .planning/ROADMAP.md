# Studio migration

GSD groups dependent tasks by deployable checkpoint. Each checkpoint requires a PHP test pass, a production Next build, browser checks and matching main branches.

- [x] Staff foundation. Separate public and private layouts, session API, dashboard and analytics, reusable controls, tables and exports, account protection and roles. Queue infrastructure, consent and private backups are opt-in.
- [x] Staff workflows. Migrate CRM, projects, inbox, CMS, configuration and operations. Enforce permissions at both action and record level.
- [x] Site integration. Loading states, SEO, installs, public metadata and final routing. Verify old URLs, role-specific navigation and signed-out behaviour.
- [ ] Production rollout. Verify host prerequisites, encrypted restore drill, PHP worker schedules and external provider credentials in the target environment.

## Checkpoint 1

Next production compilation passed. Chromium checked overview, analytics, roles, staff, security, inquiries, campaigns, automation, backups and jobs at 320, 390 and 1430 pixels. Use isolated test records. PHP suite covers recovery, permissions, reporting, queue and consent rules. Keep the existing aaPanel routing during staged migration.

## Checkpoint 2

CRM, delivery, inbox, CMS, integrations and settings now run inside the staff shell. The site uses shared metadata, a first-visit transition and separate public and staff sessions. Production build passed. Verified CRM API writes with local fixtures and checked denial of cross-staff reads and edits. No external messages sent.

## Checkpoint 3

Removed the PHP staff templates, UI assets and page routes. The remaining MVC actions sit behind the permission-checked staff API. Local Nginx ran with the production Next build and a PHP development server. Verified homepage, login, guest session, PWA, sitemap, brand assets, Fluffy, and 29 staff routes at 320, 390 and 1430 px. Checked private deep links, saved pagination, mobile dialogs, logout, idle timeout, account recovery, and optional two-factor sign-in. Use INSTALL_GUIDE.md for the coordinated production switch. Hosting changes and provider verification remain separate from the Git release.
