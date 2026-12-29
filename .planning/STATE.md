# Where to resume

**Version 1.2 · P0 · Latest release P0.8**

Open items — P0.2, P0.5, P0.6, P0.8. Check the release notes for external verification and remaining work.

1. Review [history](CHANGELOG.md), [decisions](DECISIONS.md), the [English](MASTER-PLAN-EN.md) and [Roman Urdu](MASTER-PLAN-ROMAN-URDU.md) plans and the [P0 checklist](phases/P0.md).
2. Use local fixtures for edits, staff access checks and outbound adapters. Live guest checks do not establish authenticated access, aaPanel deployment SHA, backup recoverability, cron execution or provider readiness. Record these separately in P0.7 and P0.8.
3. Record release evidence here and in history. Keep the next ID, plan statuses, checklist and roadmap counts aligned. Run `node --test tests/plans.test.mjs` and `node tools/check-plans.mjs --staged` from the repository root.

## P0 review

P0.1, P0.3, P0.4, P0.6A and P0.7 have passed their local checks. P0.2, P0.5, P0.6 and P0.8 have code releases with external checks open. Keep these items open until there is evidence.

- P0.2 needs official product IDs, URLs and isolated seller verification. Leave unconfigured products in inquiry mode.
- P0.5 needs historical CDN and origin evidence for the two earlier background 503s. Two subsequent live mobile checks were healthy.
- P0.6 needs Search Console access, an upgrade check on an installed device and the optional aaPanel rule for the legacy static alias. The current public manifest and worker endpoints passed live MIME and cache checks.
- P0.8 needs host access for the CLI checklist, real schedules, provider readiness and an isolated restore using production settings. See [deployment checks](../INSTALL_GUIDE.md).
- Before showing WhatsApp, confirm an owner-controlled number in General settings. Before publishing reviews, collect evidence and permission for each one. Keep the previous assets private until reviewed.
