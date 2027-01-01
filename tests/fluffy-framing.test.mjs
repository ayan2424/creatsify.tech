import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

// Exercise the player's own math without loading Three or creating a WebGL context.
const html = readFileSync(new URL('../frontend/public/fluffy/index.html', import.meta.url), 'utf8');
const helpers = html.slice(html.indexOf('function gestureScale('), html.indexOf('function registerFace('));
const { gestureScale, framingOffset, groundShadow } = runInNewContext(helpers + '\n({ gestureScale, framingOffset, groundShadow })');

test('V7.2 camera leaves the floor fixed while clearing each measured jump apex', () => {
  const center = -.146;
  for (const [clip, apex] of Object.entries({ Idle: .962, Flip: 1.352, Hop: 1.126, Wake: 1.126, Hover: 1.127, Cheer: 1.126, Celebrate: 1.127 })) {
    const scale = gestureScale(clip, false);
    assert.equal(gestureScale(clip, true), 1);
    assert.ok(apex * scale + framingOffset(center, 1, scale) < 1.24, clip);
    for (const zoom of [.8, 1, 1.4]) {
      for (const frame of [scale, (scale + 1) / 2, 1]) {
        const sole = -1.24 * frame * zoom + framingOffset(center, zoom, frame);
        assert.ok(Math.abs(sole - (-1.24 - center) * zoom) < 1e-6, clip);
      }
    }
  }
});

test('shadow stays on the ground, fades in the air and disappears in portraits', () => {
  const floor = { style: { setProperty(key, value) { this[key] = value; } } };
  const draw = (height, portrait = false) => groundShadow(floor, height, 1.094, 140, 360, 360, portrait);
  draw(0);
  const { top } = floor.style;
  assert.equal(floor.style.opacity, '1');
  draw(.22);
  assert.equal(floor.style.top, top);
  assert.ok(+floor.style.opacity < .5 && +floor.style['--spread'] > 1);
  draw(0, true);
  assert.equal(floor.style.opacity, '0');
});
