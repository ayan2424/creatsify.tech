import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';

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
    assert.ok(face.extras.targetNames.includes('Close') && face.extras.targetNames.includes('Talk'));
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
