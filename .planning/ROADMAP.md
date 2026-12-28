# Studio migration

GSD groups dependent tasks by deployable checkpoint. Each checkpoint requires a PHP test pass, a production Next build, browser checks and matching main branches.

- [x] Staff foundation. Separate public and private layouts, session API, dashboard and analytics, reusable controls, tables and exports, account protection and roles. Queue infrastructure, consent and private backups are opt-in.
- [ ] Staff workflows. Migrate CRM, projects, inbox, CMS, configuration and operations. Enforce permissions at both action and record level.
- [ ] Site integration. Loading states, SEO, installs, public metadata and final routing. Verify old URLs, role-specific navigation and signed-out behaviour.
- [ ] Production rollout. Verify host prerequisites, encrypted restore drill, PHP worker schedules and external provider credentials in the target environment.

## Checkpoint 1

Next production compilation passed. Chromium checked overview, analytics, roles, staff, security, inquiries, campaigns, automation, backups and jobs at 320, 390 and 1430 pixels. Use isolated test records. PHP suite covers recovery, permissions, reporting, queue and consent rules. Keep the existing aaPanel routing during staged migration.
