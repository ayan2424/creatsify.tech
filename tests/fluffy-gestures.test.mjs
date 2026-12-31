import test from 'node:test';
import assert from 'node:assert/strict';
import { seasonalGesture, gestureGate } from '../frontend/src/lib/fluffyGestures.ts';

test('seasonal greeting uses Karachi days and expires', () => {
  const on = d => seasonalGesture(new Date(d));
  assert.equal(on('2026-02-22'), 'Nod');
  assert.equal(on('2026-03-20'), 'Celebrate');
  assert.equal(on('2026-03-22T19:00:00Z'), undefined);
  assert.equal(on('2026-05-27'), 'Celebrate');
  assert.equal(on('2026-05-30'), undefined);
  assert.equal(on('2026-08-01'), undefined);
});

test('repeated events coalesce while a changed outcome plays immediately', () => {
  const allow = gestureGate();
  assert.ok(allow('Think', 0));
  assert.ok(!allow('Think', 800));
  assert.ok(allow('Celebrate', 850));
  assert.ok(allow('Celebrate', 1750));
});
