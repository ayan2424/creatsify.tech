import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { checkPlans } from '../tools/check-plans.mjs';

const read = name => readFileSync(new URL('../.planning/' + name, import.meta.url), 'utf8');
const modify = (file, change) => name => file === name ? change(read(name)) : read(name);
const english = 'MASTER-PLAN-EN.md';

test('current plans match', () => assert.ok(checkPlans(read) >= 53));
test('reject a one-language edit even when headings match', () => {
  const edited = modify(english, text => text.replace('**Acceptance**', 'Additional scope.\n\n**Acceptance**'));
  assert.throws(() => checkPlans(edited, read), /corresponding sections/);
});
test('reject version or phase status drift', () => {
  assert.throws(() => checkPlans(modify(english, s => s.replace(/^Version .+$/m, 'Version 999.0'))), /Version mismatch/);
  const change = s => s.replace(/### M00 \[\w+\]/, '### M00 [blocked]');
  assert.throws(() => checkPlans(modify(english, change)), /status mismatch/);
});
test('reject missing and duplicated stable IDs', () => {
  assert.throws(() => checkPlans(name => read(name).replace('### P0.1 ', '### P0.1A ')), /Baseline/);
  assert.throws(() => checkPlans(modify(english, s => s.replace('### P0.2 ', '### P0.1 '))), /Duplicate/);
});
test('reject stale checklists, counts and links', () => {
  assert.throws(() => checkPlans(modify('phases/M00.md', s => s.replace('[x]', '[ ]'))), /out of sync/);
  assert.throws(() => checkPlans(modify('ROADMAP.md', s => s.replace('1\/1 |', '0\/1 |'))), /count mismatch/);
  assert.throws(() => checkPlans(modify('STATE.md', s => s + '[oops](missing.md)')), /ENOENT/);
});
