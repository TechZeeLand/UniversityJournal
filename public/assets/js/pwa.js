/* The installable app: service worker, install button, online/offline messages, clearing saved pages on sign-out, offline page list.
   Browsers only allow this on HTTPS (or localhost); on plain HTTP it quietly does nothing. */
(function () {
  'use strict';
  var cfgEl = document.getElementById('uj-cfg');
  var cfg = null;
  try { cfg = cfgEl ? JSON.parse(cfgEl.textContent).pwa : null; } catch (e) { cfg = null; }
  if (!cfg) return;
  var toast = function (m, o) { if (window.ujToast) window.ujToast(m, o); };
  var link = document.querySelector('[data-install-app]');
  var deferred = null;
  var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent) && !('MSStream' in window);
  var standalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;

  if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(cfg.sw, { scope: '/' }).catch(function () { /* not available here */ });
    });
  }

  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferred = e;
    if (link && cfg.install && !standalone) link.hidden = false;
  });
  window.addEventListener('appinstalled', function () {
    deferred = null;
    if (link) link.hidden = true;
    toast(cfg.t.installed);
  });
  window.ujInstall = {
    available: function () { return !!deferred; },
    prompt: function () {
      if (!deferred) return false;
      var d = deferred;
      deferred = null;
      d.prompt();
      if (link) link.hidden = true;
      return true;
    }
  };
  if (link) {
    // iPhone and iPad have no install button: show the link with the "Share, then Add to Home Screen" hint instead.
    if (isIos && cfg.install && !standalone) link.hidden = false;
    link.addEventListener('click', function (e) {
      e.preventDefault();
      if (!window.ujInstall.prompt()) toast(cfg.t.ios, { ms: 9000 });
    });
  }

  window.addEventListener('offline', function () { toast(cfg.t.offline); });
  window.addEventListener('online', function () { toast(cfg.t.online); });

  // Signing out removes the pages kept for offline reading from this device.
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f && f.getAttribute && f.getAttribute('action') === '/logout') {
      if (window.caches) caches.delete('uj-pages');
      if (navigator.serviceWorker && navigator.serviceWorker.controller) navigator.serviceWorker.controller.postMessage('clear-pages');
    }
  }, true);

  // The offline page: a retry button and the list of pages kept on this device.
  var retry = document.querySelector('[data-reload]');
  if (retry) retry.addEventListener('click', function () { window.location.reload(); });
  var box = document.querySelector('[data-offline-list]');
  var ul = document.querySelector('[data-offline-items]');
  if (box && ul && window.caches) {
    caches.open('uj-pages').then(function (c) {
      return c.keys().then(function (keys) {
        return Promise.all(keys.map(function (req) {
          return c.match(req).then(function (res) { return res ? res.text() : ''; }).then(function (html) {
            var title = html ? new DOMParser().parseFromString(html, 'text/html').title : '';
            var u = new URL(req.url);
            return { href: u.pathname + u.search, title: title || u.pathname };
          });
        }));
      });
    }).then(function (rows) {
      rows.forEach(function (r) {
        var li = document.createElement('li');
        var a = document.createElement('a');
        a.href = r.href;
        a.textContent = r.title;
        li.appendChild(a);
        ul.appendChild(li);
      });
      if (rows.length) box.hidden = false;
    }).catch(function () { /* nothing kept */ });
  }
})();
