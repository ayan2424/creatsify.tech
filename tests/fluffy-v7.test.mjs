import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';

const sources = JSON.parse(readFileSync(new URL('./fluffy-v7.json', import.meta.url)));
for (const [file, digest] of Object.entries(sources.web)) {
  test('V7 rig and artwork · ' + file, () => {
    const data = readFileSync(new URL('../frontend/public/fluffy/' + file, import.meta.url));
    assert.equal(data.toString('ascii', 0, 4), 'glTF');
    assert.equal(data.readUInt32LE(8), data.length);
    const gltf = JSON.parse(data.toString('utf8', 20, 20 + data.readUInt32LE(12)));
    const clips = new Set(gltf.animations.map(a => a.name));
    const meshes = new Set(gltf.meshes.map(m => m.name));
    const head = file.startsWith('head');
    assert.equal(clips.size, head ? 18 : file.startsWith('hero') ? 20 : 27);
    for (const name of ['Nod', 'Think', 'Wave', 'Talk', 'Idle', 'HighFive']) assert.ok(clips.has(name), name);
    for (const part of ['Headset', 'Fluffy', 'Crown', 'Cheek fluff']) assert.ok(meshes.has(part), part);
    if (!head) {
      for (const part of ['Sneaker.L','Sneaker.R','Chest embroidery','Back embroidery',
        'Paw pads.L','Paw pads.R','Hoodie','Hoodie lining']) assert.ok(meshes.has(part), part);
      assert.ok(clips.has('HighFiveR'));
    }
    const face = gltf.meshes.find(m => m.name === 'Fluffy');
    for (const [mesh, keys] of [
      [face, ['Close', 'Talk', 'Blink', 'LidFold', 'Smile']],
      ...['Lids.L', 'Lids.R'].map(name => [gltf.meshes.find(m => m.name === name), ['HalfBlink', 'Shut']]),
    ]) {
      for (const key of keys) {
        const index = mesh.extras.targetNames.indexOf(key);
        assert.ok(index >= 0, mesh.name + ' missing ' + key);
        assert.ok(mesh.primitives.some(p => {
          const delta = gltf.accessors[p.targets[index].POSITION];
          return delta.count === gltf.accessors[p.attributes.POSITION].count &&
            [...delta.min, ...delta.max].some(value => Math.abs(value) > 0.0001);
        }), mesh.name + ' has no movement for ' + key);
      }
    }
    assert.ok(gltf.extensionsUsed.includes('EXT_meshopt_compression'));
    const count = mime => gltf.images.filter(i => i.mimeType === mime).length;
    assert.equal(count('image/webp'), head ? 4 : 11);
    assert.equal(count('image/png'), head ? 9 : 11);
    if (file.startsWith('web')) {
      const lite = file.endsWith('-lite.glb');
      const textures = gltf.images.reduce((total, image) =>
        total + gltf.bufferViews[image.bufferView].byteLength, 0);
      assert.ok(textures <= (lite ? 4_500_000 : 7_600_000), 'Texture budget exceeded');
      assert.ok(data.length <= (lite ? 10_500_000 : 13_600_000), 'Shared body budget exceeded');
    }
    const start = 28 + data.readUInt32LE(12);
    for (const image of gltf.images) {
      const pos = start + (gltf.bufferViews[image.bufferView].byteOffset ?? 0);
      assert.equal(data.toString('latin1', pos, pos + 4), image.mimeType === 'image/png' ? '\x89PNG' : 'RIFF');
    }
    assert.equal(createHash('sha256').update(data).digest('hex'), digest, 'Recheck poses before replacing V7');
  });
}

test('V7.2 posters match the corresponding animated player poses', () => {
  const asset = file => readFileSync(new URL('../frontend/public/fluffy/' + file, import.meta.url));
  for (const pose of ['Wave', 'Think', 'Back']) {
    const poster = asset('poster-' + pose.toLowerCase() + '.webp');
    assert.ok(poster.equals(asset(pose + '.webp')), pose + ' preview needs updating');
  }
  for (const file of ['welcome.webp', 'welcome-hd.webp']) {
    const loop = asset(file);
    assert.equal(loop.toString('ascii', 8, 12), 'WEBP');
    let frames = 0;
    for (let offset = 12; offset + 8 <= loop.length;) {
      const size = loop.readUInt32LE(offset + 4);
      if (loop.toString('ascii', offset, offset + 4) === 'ANMF') frames++;
      offset += 8 + size + (size % 2);
    }
    assert.equal(frames, 64);
  }
});

if (process.env.FLUFFY_SOURCE_DIR) {
  test('V7.2 private editable and runtime files match the verified Drive copies', () => {
    for (const [file, digest] of Object.entries(sources.hemBlink)) {
      const bytes = readFileSync(join(process.env.FLUFFY_SOURCE_DIR, file));
      assert.equal(createHash('sha256').update(bytes).digest('hex'), digest, file);
    }
  });
}
