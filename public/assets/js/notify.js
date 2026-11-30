/* The notification bell: unread count, dropdown with the latest items, mark all as read, gentle polling. */
(function () {
  'use strict';
  var cfgEl = document.getElementById('uj-cfg');
  var cfg = null;
  try { cfg = cfgEl ? JSON.parse(cfgEl.textContent).bell : null; } catch (e) { cfg = null; }
  var root = document.querySelector('[data-bell]');
  if (!cfg || !root) return;
  var btn = root.querySelector('[data-bell-btn]');
  var badge = root.querySelector('[data-bell-badge]');
  var panel = root.querySelector('[data-bell-panel]');
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
  var baseTitle = document.title.replace(/^\(\d+\+?\)\s*/, '');
  var count = parseInt((badge && badge.textContent) || '0', 10) || 0;
  var open = false;

  function api(url, method) {
    return fetch(url, {
      method: method || 'GET', credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf }
    }).then(function (r) {
      var ct = r.headers.get('Content-Type') || '';
      if (!r.ok || ct.indexOf('json') < 0) throw new Error('bad response');
      return r.json();
    });
  }

  function setCount(n) {
    count = n;
    if (badge) {
      badge.textContent = n > 99 ? '99+' : String(n);
      badge.hidden = n <= 0;
    }
    document.title = (n > 0 ? '(' + (n > 99 ? '99+' : n) + ') ' : '') + baseTitle;
  }

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  function render(items) {
    panel.textContent = '';
    var head = el('div', 'bell-head');
    head.appendChild(el('span', '', cfg.t.title));
    var mark = el('button', '', cfg.t.mark);
    mark.type = 'button';
    mark.hidden = count <= 0;
    mark.addEventListener('click', function () {
      api(cfg.readAll, 'POST').then(function () {
        setCount(0);
        panel.querySelectorAll('.is-unread').forEach(function (li) { li.classList.remove('is-unread'); });
        mark.hidden = true;
      }).catch(function () {});
    });
    head.appendChild(mark);
    panel.appendChild(head);
    if (!items.length) {
      panel.appendChild(el('div', 'bell-empty', cfg.t.empty));
    } else {
      var ul = el('ul', 'bell-list');
      items.forEach(function (it) {
        var li = el('li', it.read ? '' : 'is-unread');
        var a = el('a');
        a.href = it.go;
        var ico = el('span', 'notif-ico');
        var i = el('i', 'zi zi-' + String(it.icon).replace(/[^a-z0-9-]/g, ''));
        i.setAttribute('aria-hidden', 'true');
        ico.appendChild(i);
        var body = el('span', 'notif-body');
        body.appendChild(el('span', 'notif-text', it.text));
        body.appendChild(el('span', 'notif-time muted small', it.time));
        a.appendChild(ico);
        a.appendChild(body);
        li.appendChild(a);
        ul.appendChild(li);
      });
      panel.appendChild(ul);
    }
    var foot = el('div', 'bell-foot');
    var all = el('a', '', cfg.t.all);
    all.href = cfg.all;
    foot.appendChild(all);
    panel.appendChild(foot);
  }

  function load() {
    return api(cfg.feed).then(function (d) {
      setCount(d.count || 0);
      render(d.items || []);
    }).catch(function () {
      panel.textContent = '';
      panel.appendChild(el('div', 'bell-empty', cfg.t.error));
    });
  }

  function show() {
    open = true;
    panel.hidden = false;
    btn.setAttribute('aria-expanded', 'true');
    load();
  }
  function hide(focus) {
    open = false;
    panel.hidden = true;
    btn.setAttribute('aria-expanded', 'false');
    if (focus) btn.focus();
  }

  btn.addEventListener('click', function (e) {
    if (e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1) return;   // let "open in new tab" work
    e.preventDefault();
    if (open) hide(false); else show();
  });
  document.addEventListener('click', function (e) { if (open && !root.contains(e.target)) hide(false); });
  document.addEventListener('keydown', function (e) { if (open && e.key === 'Escape') hide(true); });

  // Polling: only while the tab is visible, never faster than every 20 seconds.
  if (cfg.poll > 0) {
    var every = Math.max(20, cfg.poll) * 1000;
    var check = function () {
      if (document.hidden || open) return;
      api(cfg.feed + '?count=1').then(function (d) {
        var n = d.count || 0;
        if (n > count && window.ujToast) window.ujToast(cfg.t.fresh, { label: cfg.t.title, onclick: show });
        setCount(n);
      }).catch(function () {});
    };
    setInterval(check, every);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });
  }
  setCount(count);
})();
