/* Command palette: Ctrl+K (or Cmd+K, or "/") opens quick search. Pages and actions are filtered here; articles, authors and tags
   come from /palette/search as you type. Keys: arrows to move, Enter to open, Esc to close. */
(function () {
  'use strict';
  var cfgEl = document.getElementById('uj-cfg');
  var all = null;
  try { all = cfgEl ? JSON.parse(cfgEl.textContent) : null; } catch (e) { all = null; }
  var cfg = all && all.palette;
  if (!cfg) return;
  var T = cfg.t;
  var root, input, list, lastFocus, items = [], sel = 0, remote = null, timer = null, ctrl = null, loading = false, uid = 0;

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }
  function icon(name) {
    var i = el('i', 'zi zi-' + String(name || 'arrow-right').replace(/[^a-z0-9-]/g, ''));
    i.setAttribute('aria-hidden', 'true');
    return i;
  }
  function standalone() {
    return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
  }

  function build() {
    root = el('div', 'palette');
    root.hidden = true;
    root.setAttribute('role', 'dialog');
    root.setAttribute('aria-modal', 'true');
    root.setAttribute('aria-label', T.label);
    var box = el('div', 'palette-box');
    var row = el('div', 'palette-input');
    row.appendChild(icon('search'));
    input = el('input');
    input.type = 'text';
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-expanded', 'true');
    input.setAttribute('aria-controls', 'palette-list');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('autocapitalize', 'off');
    input.setAttribute('spellcheck', 'false');
    input.placeholder = T.ph;
    row.appendChild(input);
    row.appendChild(el('kbd', '', 'Esc'));
    list = el('div', 'palette-list');
    list.id = 'palette-list';
    list.setAttribute('role', 'listbox');
    var foot = el('div', 'palette-foot');
    foot.appendChild(el('span', '', T.hint));
    var close = el('button', 'btn btn-ghost btn-sm', T.close);
    close.type = 'button';
    close.addEventListener('click', hide);
    foot.appendChild(close);
    box.appendChild(row); box.appendChild(list); box.appendChild(foot);
    root.appendChild(box);
    document.body.appendChild(root);
    root.addEventListener('mousedown', function (e) { if (e.target === root) hide(); });
    input.addEventListener('input', onInput);
    input.addEventListener('keydown', onKey);
  }

  function matches(link, words) {
    var hay = (link.label + ' ' + (link.kw || '')).toLowerCase();
    for (var i = 0; i < words.length; i++) if (hay.indexOf(words[i]) < 0) return false;
    return true;
  }

  function collect() {
    var q = input.value.trim();
    var qq = q.replace(/^#+\s*/, '');
    var words = qq.toLowerCase().split(/\s+/).filter(Boolean);
    var groups = [];
    var pages = [], acts = [];
    cfg.links.forEach(function (l) {
      if (l.act === 'install' && standalone()) return;
      if (words.length && !matches(l, words)) return;
      var it = { title: l.label, icon: l.icon, url: l.url, act: l.act };
      (l.act ? acts : pages).push(it);
    });
    var limit = words.length ? 6 : 100;
    if (pages.length) groups.push({ name: T.go, items: pages.slice(0, limit) });
    if (remote) {
      if (remote.articles && remote.articles.length) groups.push({ name: T.articles, items: remote.articles.map(function (r) { return { title: r.title, meta: r.meta, icon: 'file-text', url: r.url }; }) });
      if (remote.authors && remote.authors.length) groups.push({ name: T.authors, items: remote.authors.map(function (r) { return { title: r.title, meta: r.meta, icon: 'user', url: r.url }; }) });
      if (remote.tags && remote.tags.length) groups.push({ name: T.tags, items: remote.tags.map(function (r) { return { title: r.title, meta: r.meta, icon: 'hash', url: r.url }; }) });
    }
    if (acts.length) groups.push({ name: T.actions, items: acts.slice(0, limit) });
    if (q.length >= cfg.min) groups.push({ name: '', items: [{ title: T.all.replace('{q}', q), icon: 'search', url: '/explore?q=' + encodeURIComponent(q) }] });
    return groups;
  }

  function render() {
    var groups = collect();
    list.textContent = '';
    items = [];
    groups.forEach(function (g) {
      if (!g.items.length) return;
      if (g.name) list.appendChild(el('div', 'palette-group', g.name));
      g.items.forEach(function (it) {
        var node = it.act ? el('button', 'palette-item') : el('a', 'palette-item');
        if (it.act) node.type = 'button'; else node.href = it.url;
        node.id = 'pal-' + (++uid);
        node.setAttribute('role', 'option');
        node.appendChild(icon(it.icon));
        node.appendChild(el('span', 'pi-t', it.title));
        if (it.meta) node.appendChild(el('span', 'pi-m', it.meta));
        var idx = items.length;
        node.addEventListener('mousemove', function () { if (sel !== idx) { sel = idx; mark(); } });
        node.addEventListener('click', function (e) {
          if (it.act) { e.preventDefault(); run(it.act); } else { hide(); }
        });
        list.appendChild(node);
        items.push({ node: node, it: it });
      });
    });
    if (loading) list.appendChild(el('div', 'palette-empty', T.loading));
    else if (!items.length) list.appendChild(el('div', 'palette-empty', T.none));
    if (sel >= items.length) sel = Math.max(0, items.length - 1);
    mark();
  }

  function mark() {
    items.forEach(function (x, i) { x.node.setAttribute('aria-selected', i === sel ? 'true' : 'false'); });
    if (items[sel]) {
      input.setAttribute('aria-activedescendant', items[sel].node.id);
      items[sel].node.scrollIntoView({ block: 'nearest' });
    }
  }

  function run(act) {
    hide();
    if (act === 'theme') {
      var t = document.querySelector('.theme-toggle');
      if (t) t.click();
    } else if (act === 'logout') {
      var b = document.querySelector('form[action="/logout"] button');
      if (b) b.click();
    } else if (act === 'install') {
      if (!(window.ujInstall && window.ujInstall.prompt()) && window.ujToast && all.pwa) window.ujToast(all.pwa.t.ios, { ms: 9000 });
    }
  }

  function onInput() {
    sel = 0;
    var q = input.value.trim();
    if (timer) clearTimeout(timer);
    if (ctrl) { ctrl.abort(); ctrl = null; }
    if (q.replace(/^#+\s*/, '').length < cfg.min) { remote = null; loading = false; render(); return; }
    loading = true;
    render();
    timer = setTimeout(function () {
      ctrl = window.AbortController ? new AbortController() : null;
      fetch(cfg.search + '?q=' + encodeURIComponent(q), {
        credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' }, signal: ctrl ? ctrl.signal : undefined
      }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
        if (input.value.trim() !== q) return;
        remote = d; loading = false; render();
      }).catch(function (err) {
        if (err && err.name === 'AbortError') return;
        loading = false; render();
      });
    }, 180);
  }

  function onKey(e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); if (items.length) { sel = (sel + 1) % items.length; mark(); } }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (items.length) { sel = (sel - 1 + items.length) % items.length; mark(); } }
    else if (e.key === 'Enter') { e.preventDefault(); if (items[sel]) items[sel].node.click(); }
    else if (e.key === 'Tab') {   // keep the focus inside the box
      e.preventDefault();
      if (items.length) { sel = (sel + (e.shiftKey ? -1 : 1) + items.length) % items.length; mark(); }
    }
  }

  function show() {
    if (!root) build();
    if (!root.hidden) return;
    lastFocus = document.activeElement;
    root.hidden = false;
    document.documentElement.style.overflow = 'hidden';
    input.value = '';
    remote = null; loading = false; sel = 0;
    render();
    input.focus();
  }
  function hide() {
    if (!root || root.hidden) return;
    root.hidden = true;
    document.documentElement.style.overflow = '';
    if (timer) clearTimeout(timer);
    if (ctrl) { ctrl.abort(); ctrl = null; }
    if (lastFocus && lastFocus.focus) { try { lastFocus.focus(); } catch (e) { /* ignore */ } }
  }

  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && !e.altKey && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); if (root && !root.hidden) hide(); else show(); return; }
    if (e.key === 'Escape' && root && !root.hidden) { e.preventDefault(); hide(); return; }
    if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey) {
      var t = e.target, tag = t && t.tagName ? t.tagName.toLowerCase() : '';
      if (tag === 'input' || tag === 'textarea' || tag === 'select' || (t && t.isContentEditable)) return;
      e.preventDefault(); show();
    }
  });
  document.querySelectorAll('[data-palette-open]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); show(); }); });
})();
