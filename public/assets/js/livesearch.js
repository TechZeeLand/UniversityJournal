/* Live search for the home page and Explore.
   form[data-live="dropdown"]  (home): a list of matching articles, authors and tags opens under the box as you type.
   form[data-live="grid"]      (Explore): the article grid below updates as you type; the address bar follows.
   Texts and the switch come from the #uj-cfg JSON block (key "live"); without it nothing happens and the forms work as plain forms. */
(function () {
  'use strict';
  var cfgEl = document.getElementById('uj-cfg');
  var all = null;
  try { all = cfgEl ? JSON.parse(cfgEl.textContent) : null; } catch (e) { all = null; }
  var cfg = all && all.live;
  if (!cfg) return;
  var T = cfg.t;

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }
  function debounce(fn, ms) {
    var t = null;
    return function () {
      var a = arguments, self = this;
      clearTimeout(t);
      t = setTimeout(function () { fn.apply(self, a); }, ms);
    };
  }

  // ---------- dropdown (home) ----------
  function dropdown(form) {
    var input = form.querySelector('input[name="q"]');
    var box = form.querySelector('.search-big');
    if (!input || !box) return;
    var panel = el('div', 'live-panel');
    panel.id = 'live-panel-' + Math.random().toString(36).slice(2, 7);
    panel.hidden = true;
    panel.setAttribute('role', 'listbox');
    box.appendChild(panel);
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-controls', panel.id);
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('autocomplete', 'off');
    var ctrl = null, sel = -1, token = 0;

    function items() { return Array.prototype.slice.call(panel.querySelectorAll('a.live-item')); }
    function mark(i) {
      var list = items();
      list.forEach(function (a, k) { a.classList.toggle('on', k === i); a.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
      sel = i;
      if (list[i]) { list[i].scrollIntoView({ block: 'nearest' }); input.setAttribute('aria-activedescendant', list[i].id); }
      else input.removeAttribute('aria-activedescendant');
    }
    function close() { panel.hidden = true; input.setAttribute('aria-expanded', 'false'); sel = -1; }
    function open() { panel.hidden = false; input.setAttribute('aria-expanded', 'true'); }
    function group(title, rows, n) {
      if (!rows || !rows.length) return n;
      panel.appendChild(el('div', 'live-h', title));
      rows.forEach(function (r) {
        var a = el('a', 'live-item');
        a.href = r.url; a.id = panel.id + '-' + (n++); a.setAttribute('role', 'option');
        a.appendChild(el('span', 'live-t', r.title));
        if (r.meta) a.appendChild(el('span', 'live-m', r.meta));
        panel.appendChild(a);
      });
      return n;
    }
    function render(data, q) {
      panel.textContent = '';
      var n = 0;
      n = group(T.articles, data.articles, n);
      n = group(T.authors, data.authors, n);
      n = group(T.tags, data.tags, n);
      if (!n) panel.appendChild(el('div', 'live-none', T.none));
      var a = el('a', 'live-item live-all');
      a.href = '/explore?q=' + encodeURIComponent(q); a.id = panel.id + '-all'; a.setAttribute('role', 'option');
      a.appendChild(el('span', 'live-t', T.all + ' “' + q + '”'));
      panel.appendChild(a);
      sel = -1;
      open();
    }
    var run = debounce(function () {
      var q = input.value.trim();
      if (ctrl) ctrl.abort();
      if (q.replace(/^#+\s*/, '').length < cfg.min) { close(); return; }
      var my = ++token;
      ctrl = window.AbortController ? new AbortController() : null;
      panel.textContent = '';
      panel.appendChild(el('div', 'live-none', T.loading));
      open();
      fetch(cfg.search + '?q=' + encodeURIComponent(q), { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined, headers: { 'Accept': 'application/json' } })
        .then(function (r) { if (!r.ok) throw new Error('http'); return r.json(); })
        .then(function (d) { if (my === token) render(d, q); })
        .catch(function (e) {
          if (e && e.name === 'AbortError') return;
          if (my !== token) return;
          panel.textContent = '';
          panel.appendChild(el('div', 'live-none', T.error));
        });
    }, 200);
    input.addEventListener('input', run);
    input.addEventListener('focus', function () { if (panel.childNodes.length && input.value.trim()) open(); });
    input.addEventListener('keydown', function (e) {
      var list = items();
      if (e.key === 'Escape') { close(); return; }
      if (panel.hidden || !list.length) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); mark(sel + 1 >= list.length ? 0 : sel + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); mark(sel <= 0 ? list.length - 1 : sel - 1); }
      else if (e.key === 'Enter' && sel >= 0) { e.preventDefault(); window.location.href = list[sel].href; }
    });
    document.addEventListener('mousedown', function (e) { if (!form.contains(e.target)) close(); });
  }

  // ---------- live grid (Explore) ----------
  function grid(form) {
    var input = form.querySelector('input[name="q"]');
    var target = document.getElementById('explore-results');
    if (!input || !target || !window.fetch || !window.DOMParser) return;
    var ctrl = null, token = 0;
    function urlFor() {
      var p = new URLSearchParams();
      new FormData(form).forEach(function (v, k) {
        v = String(v).trim();
        if (v === '' || v === '0' || k === 'page') return;
        if (k === 'sort' && v === 'newest') return;
        p.append(k, v);
      });
      var s = p.toString();
      return '/explore' + (s ? '?' + s : '');
    }
    var run = debounce(function () {
      var url = urlFor(), my = ++token;
      if (ctrl) ctrl.abort();
      ctrl = window.AbortController ? new AbortController() : null;
      target.setAttribute('aria-busy', 'true');
      target.classList.add('is-loading');
      fetch(url, { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined, headers: { 'X-Requested-With': 'fetch' } })
        .then(function (r) { if (!r.ok) throw new Error('http'); return r.text(); })
        .then(function (html) {
          if (my !== token) return;
          var doc = new DOMParser().parseFromString(html, 'text/html');
          var fresh = doc.getElementById('explore-results');
          if (!fresh) throw new Error('shape');
          target.innerHTML = fresh.innerHTML;
          try { history.replaceState(null, '', url); } catch (e) { /* ignore */ }
        })
        .catch(function (e) {
          if (e && e.name === 'AbortError') return;
          if (my === token) form.submit();   // anything unexpected: fall back to a normal page load
        })
        .then(function () {
          if (my !== token) return;
          target.removeAttribute('aria-busy');
          target.classList.remove('is-loading');
        });
    }, 280);
    input.addEventListener('input', run);
    form.addEventListener('submit', function () { token++; if (ctrl) ctrl.abort(); });
  }

  document.querySelectorAll('form[data-live]').forEach(function (f) {
    var mode = f.getAttribute('data-live');
    if (mode === 'dropdown') dropdown(f);
    else if (mode === 'grid') grid(f);
  });
})();
