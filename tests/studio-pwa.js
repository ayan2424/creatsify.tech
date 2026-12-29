const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const publicApp = JSON.parse(fs.readFileSync('public/site.webmanifest'));
const adminApp = JSON.parse(fs.readFileSync('frontend/public/studio.webmanifest'));
assert.equal(publicApp.start_url,'/');
assert.equal(adminApp.start_url,'/admin');
assert.notEqual(adminApp.id,publicApp.id);
for (const icon of [...publicApp.icons,...adminApp.icons]) assert.ok(fs.existsSync('public'+icon.src));

const listeners = {};
const origin='https://studio.example';
const self={location:{origin},addEventListener:(event,fn)=>{listeners[event]=fn}};
vm.runInNewContext(fs.readFileSync('frontend/public/studio-sw.js','utf8'),{
  self,URL,caches:{match:async name=>name},fetch:async ()=>{throw Error('offline')}
});
async function handle(path,mode='cors',method='GET'){
  let result;
  const request={url:new URL(path,origin).href,method,mode,headers:new Headers()};
  listeners.fetch({request,respondWith:p=>{result=p}});
  return result;
}
(async()=>{
  for(const url of ['/api/v1/admin/session','/api/v1/admin/studio/backups/test','/api/v1/csrf','/uploads/test.pdf','https://cdn.example/test.woff2']){
    assert.equal(await handle(url),undefined);
  }
  assert.equal(await handle('/admin/login','navigate','POST'),undefined);
  assert.equal(await handle('/admin','navigate'),'/offline.html');
  assert.equal(await handle('/','navigate'),'/offline.html');
  console.log('PASS app identities, offline fallback and private cache exclusions');
})().catch(error=>{console.error(error);process.exitCode=1});
