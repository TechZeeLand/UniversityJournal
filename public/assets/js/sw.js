/* University Journal service worker. Served by PHP at /sw.js (the words __VERSION__ and __CONFIG__ are filled in there).
   - Keeps the design files (CSS, JS, fonts, icons, images) so the site opens fast and the shell works offline.
   - Keeps the last public pages that the site marks for offline reading (header X-UJ-Offline) and shows them without a connection.
   - Never keeps private pages (sign-in, account, writing, portals, notifications) or anything that is not a plain GET. */
'use strict';
var VERSION = '__VERSION__';
var CFG = __CONFIG__;
var STATIC = 'uj-static-' + VERSION;
var PAGES = 'uj-pages';          // survives updates so saved reading is not lost
var OFFLINE = '/offline';

function isPrivate(path) {
  for (var i = 0; i < CFG.private.length; i++) {
    var p = CFG.private[i];
    if (path === p || path.indexOf(p + '/') === 0) return true;
  }
  return /\/(pdf|print)$/.test(path);
}
function isStatic(path) {
  return path.indexOf('/assets/') === 0 || path.indexOf('/tzl-fonts/') === 0 || path.indexOf('/icons-cdn/') === 0 ||
         path.indexOf('/uploads/') === 0 || path.indexOf('/pwa-icon/') === 0 || path === '/theme.css' || path === '/brand-logo.svg';
}

self.addEventListener('install', function (e) {
  e.waitUntil((async function () {
    var cache = await caches.open(STATIC);
    try {
      var res = await fetch(OFFLINE, { credentials: 'same-origin' });
      if (res.ok) {
        var html = await res.clone().text();
        await cache.put(OFFLINE, res);
        var urls = [], re = /(?:href|src)="(\/[^"#]+\.(?:css|js)[^"#]*)"/g, m;
        while ((m = re.exec(html)) !== null) urls.push(m[1].replace(/&amp;/g, '&'));
        await Promise.all(urls.map(function (u) { return cache.add(u).catch(function () {}); }));
      }
    } catch (err) { /* installing offline is fine; the page is stored the first time it is opened */ }
    await self.skipWaiting();
  })());
});

self.addEventListener('activate', function (e) {
  e.waitUntil((async function () {
    var keys = await caches.keys();
    await Promise.all(keys.filter(function (k) { return k.indexOf('uj-static-') === 0 && k !== STATIC; }).map(function (k) { return caches.delete(k); }));
    await self.clients.claim();
  })());
});

self.addEventListener('message', function (e) {
  if (e.data === 'clear-pages') e.waitUntil(caches.delete(PAGES));
});

async function trim(cache) {
  var keys = await cache.keys();
  while (keys.length > CFG.max) { await cache.delete(keys.shift()); }
}

self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  var url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  var path = url.pathname;

  // A page: network first; keep a copy when the site marks it for offline reading; fall back to the copy, then to the offline page.
  if (req.mode === 'navigate') {
    if (isPrivate(path)) return;
    e.respondWith((async function () {
      try {
        var res = await fetch(req);
        if (CFG.offline && res.ok && !res.redirected && res.headers.get('X-UJ-Offline') === '1') {
          var copy = res.clone();
          e.waitUntil((async function () {
            var cache = await caches.open(PAGES);
            await cache.put(req.url.split('#')[0], copy);
            await trim(cache);
          })());
        }
        return res;
      } catch (err) {
        var hit = await caches.match(req.url.split('#')[0], { cacheName: PAGES });
        if (hit) return hit;
        var off = await caches.match(OFFLINE, { cacheName: STATIC });
        return off || new Response('Offline', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
      }
    })());
    return;
  }

  // Design files: show the kept copy at once and refresh it in the background.
  if (isStatic(path)) {
    e.respondWith((async function () {
      var cache = await caches.open(STATIC);
      var hit = await cache.match(req);
      var net = fetch(req).then(function (res) {
        if (res && res.ok && res.type === 'basic') cache.put(req, res.clone());
        return res;
      }).catch(function () { return hit; });
      return hit || net;
    })());
  }
});
