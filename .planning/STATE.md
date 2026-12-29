# Where to resume

**Version 1.1 · P0 · Latest release P0.1**

Open items — P0.2, P0.3, P0.4, P0.5, P0.6, P0.7, P0.8. Check the release notes for external verification and remaining work.

1. Review [history](CHANGELOG.md), [decisions](DECISIONS.md), the [English](MASTER-PLAN-EN.md) and [Roman Urdu](MASTER-PLAN-ROMAN-URDU.md) plans and the [P0 checklist](phases/P0.md).
2. Use local fixtures for edits, staff access checks and outbound adapters. Live guest checks do not establish authenticated access, aaPanel deployment SHA, backup recoverability, cron execution or provider readiness. Record these separately in P0.7 and P0.8.
3. Record release evidence here and in history. Keep the next ID, plan statuses, checklist and roadmap counts aligned. Run `node --test tests/plans.test.mjs` and `node tools/check-plans.mjs --staged` from the repository root.
