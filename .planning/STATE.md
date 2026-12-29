# Where to resume

**Version 1.1 · M00 review · Next P0.1**

M00 records the bilingual plan and migration history. The next release addresses catalogue pricing. No production data, credentials, hosting configuration or pricing changes belong to M00.

1. Review [history](CHANGELOG.md), [decisions](DECISIONS.md), the [English](MASTER-PLAN-EN.md) and [Roman Urdu](MASTER-PLAN-ROMAN-URDU.md) plans and the [P0 checklist](phases/P0.md).
2. For P0.1, start with the duplicated license choices in `frontend/src/components/home/ContactSection.tsx`, the public API's project mapping and the existing CMS project values. Check landing links, software previews, contact, assistant and quote behavior before touching prices. Preserve existing customer records.
3. Use local fixtures for edits, staff access checks and outbound adapters. Live guest checks do not establish authenticated access, aaPanel deployment SHA, backup recoverability, cron execution or provider readiness. Record these separately in P0.7 and P0.8.
4. Record release evidence here and in history. Keep the next ID, plan statuses, checklist and roadmap counts aligned. Run `node --test tests/plans.test.mjs` and `node tools/check-plans.mjs --staged` from the repository root.
