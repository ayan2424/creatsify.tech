import { test } from 'node:test';
import assert from 'node:assert/strict';
import { publicChecks, transitions, validLifetime, probe } from '../deploy/monitor.mjs';

const expected = 'b'.repeat(40);
function fixture(url) {
  const path = new URL(url).pathname;
  if (path === '/api/v1/home') return Response.json({success:true,site:{name:'Test'},projects:[]});
  if (path === '/release') return Response.json({frontend:expected});
  return new Response('<script src="/_next/static/app.js"></script>',{headers:{'content-type':'text/html'}});
}

test('Detect an outage once, stay in failure and signal recovery',async () => {
  const good=await publicChecks(fixture,expected);
  assert.ok(Object.values(good).every(Boolean));
  const outage=await publicChecks(url=>url.endsWith('/portfolio') ? new Response('',{status:502}) : fixture(url),expected);
  assert.deepEqual(transitions(good,outage),['ALERT /portfolio']);
  assert.deepEqual(transitions(outage,outage),[]);
  assert.deepEqual(transitions(outage,good),['RECOVERED /portfolio']);
});
test('Detect stale assets, incorrect API payload, redirects and timeouts',async () => {
  const bad=await publicChecks(url=>url.endsWith('/home') ? Response.json({success:false}) : fixture(url),'c'.repeat(40));
  assert.equal(bad.release,false);
  assert.equal(bad.publicApi,false);
  assert.equal(await probe('https://test.invalid',()=>true,()=>new Response('',{status:302})),false);
  assert.equal(await probe('https://test.invalid',()=>true,()=>{throw Error('timeout');}),false);
});
test('Certificate must have more than two weeks left',() => {
  assert.equal(validLifetime('2026-01-15',Date.parse('2026-01-01')),false);
  assert.equal(validLifetime('2026-01-16',Date.parse('2026-01-01')),true);
  assert.equal(validLifetime('invalid'),false);
});
