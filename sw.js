// Conserva solo grafica e caratteri: mai prenotazioni, pagine personali o admin.
const V='natura-1',F=['offline.html','fonts/figtree.woff2','fonts/rosarivo.woff2','img/erba1.svg','img/erba2.svg'];
self.addEventListener('install',e=>{self.skipWaiting();e.waitUntil(caches.open(V).then(c=>c.addAll(F)))});
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==V).map(x=>caches.delete(x)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',e=>{const u=new URL(e.request.url);if(e.request.method!=='GET'||u.origin!==location.origin)return;
 if(e.request.mode==='navigate')return e.respondWith(fetch(e.request).catch(()=>caches.match('offline.html')));
 if(/\/(fonts|img)\/.*\.(woff2|svg)$/.test(u.pathname))e.respondWith(caches.match(e.request).then(r=>r||fetch(e.request)))});
