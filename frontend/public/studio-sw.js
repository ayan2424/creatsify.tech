// Deliberately cache only immutable Next assets, local typefaces and an offline notice.
const CACHE = 'creatsify-shell-v1';
const OFFLINE = '/offline.html';
self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE).then(cache=>cache.add(new Request(OFFLINE,{credentials:'omit'}))));
});
self.addEventListener('activate', event=>{
  event.waitUntil((async()=>{
    for (const id of await caches.keys()) {
      if (id.startsWith('creatsify-shell-') && id!==CACHE) await caches.delete(id);
    }
    await self.clients.claim();
  })());
});
self.addEventListener('message',event=>{
  if (event.data==='activate') event.waitUntil(self.skipWaiting());
});
self.addEventListener('fetch', event=>{
  const req=event.request;
  if (req.method!=='GET') return;
  const url=new URL(req.url);
  if (url.origin!==self.location.origin || url.pathname.startsWith('/api/')) return;
  if (req.mode==='navigate') {
    event.respondWith(fetch(req).catch(async()=>await caches.match(OFFLINE) || Response.error()));
    return;
  }
  if (url.search || req.headers.has('range') || req.headers.has('authorization')) return;
  const immutable=/^\/_next\/static\/(chunks|css|media)\/.*\.(js|css|woff2)$/.test(url.pathname);
  if (!immutable && !/^\/fonts\/[\w.-]+\.woff2$/.test(url.pathname)) return;
  event.respondWith((async()=>{
    const cache=await caches.open(CACHE);
    const hit=await cache.match(req);
    if(hit) return hit;
    const fresh=await fetch(req);
    if(fresh.ok && !fresh.redirected && !/private|no-store/i.test(fresh.headers.get('cache-control')||'') &&
       /^(text\/css|(application|text)\/javascript|font\/woff2)/i.test(fresh.headers.get('content-type')||'')){
      try{
        await cache.put(req,fresh.clone());
        const keys=await cache.keys();
        if(keys.length>80) await cache.delete(keys.find(k=>new URL(k.url).pathname!==OFFLINE));
      }catch{ /* Storage quota is optional. */ }
    }
    return fresh;
  })());
});
