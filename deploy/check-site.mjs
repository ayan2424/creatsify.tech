// Read-only smoke test for either the local Next server or the public Nginx URL.
import assert from 'node:assert/strict';

const origin = new URL(process.argv[2] || 'https://www.creatsify.tech').origin;

async function check(path, type, inspect, options = {}) {
  const response = await fetch(origin + path, { ...options, signal: AbortSignal.timeout(20000) });
  try {
    assert(response.ok, `${path} returned HTTP ${response.status}`);
    assert.match(response.headers.get('content-type') || '', type, `${path} returned the wrong content type`);
    if (inspect) await inspect(response);
    console.log(response.status, path);
  } finally {
    if (!response.bodyUsed) await response.body?.cancel();
  }
}

try {
  if (process.env.EXPECTED_FRONTEND_TREE) {
    await check('/release', /application\/json/i, async response => {
      const release = await response.json();
      assert.equal(release.frontend, process.env.EXPECTED_FRONTEND_TREE, 'Running Next build does not match frontend source');
    });
    await check('/creatsify.webmanifest', /application\/manifest\+json/i);
    await check('/studio-worker', /javascript/i, async response => {
      assert.match(response.headers.get('cache-control') || '', /no-store/i);
    });
  }
  await check('/api/v1/home', /application\/json/i, async r => {
    const data = await r.json();
    assert(data.success && data.site?.name && Array.isArray(data.projects), 'PHP home data missing');
  });
  await check('/', /text\/html/i, async r => {
    const html = await r.text();
    const chunk = html.match(/src="(\/_next\/static\/[^"]+\.js)"/)?.[1];
    assert(chunk, 'Next.js scripts missing from homepage');
    await check(chunk, /javascript/i);
  });
  for (const path of ['/admin', '/admin/login', '/admin/crm/clients', '/services', '/portfolio', '/contact', '/client']) {
    await check(path, /text\/html/i, async r => {
      assert((await r.text()).includes('/_next/static/'), `${path} must be served by Next.js`);
    });
  }
  await check('/api/v1/admin/session', /application\/json/i, async r => {
    const guest = await r.json();
    assert(guest.user === null && guest.csrf && !guest.permissions.length, 'Expected a guest staff session');
    assert.match(r.headers.get('cache-control') || '', /no-store/i);
  });
  await check('/studio-sw.js', /javascript/i);
  await check('/studio.webmanifest', /json|manifest/i);
  await check('/offline.html', /text\/html/i);
  await check('/sitemap.xml', /xml/i);
  await check('/assets/brand/creatsify-logo-dark.svg', /image\/svg\+xml/i);
  await check('/studio-base.css', /text\/css/i);
  await check('/fonts/sora.woff2', /woff2|octet-stream/i);
  await check('/fluffy/index.html', /text\/html/i);
  await check('/fluffy/web-lite.glb', /model\/gltf-binary|octet-stream/i, async r => {
    const reader = r.body.getReader();
    const { value } = await reader.read();
    await reader.cancel();
    assert.equal(Buffer.from(value.subarray(0, 4)).toString(), 'glTF', 'Invalid Fluffy model');
  }, { headers: { Range: 'bytes=0-3' } });
} catch (error) {
  console.error(origin, error.message, error.cause?.message || '');
  process.exitCode = 1;
}
