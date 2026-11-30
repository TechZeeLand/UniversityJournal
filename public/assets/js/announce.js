/* Announcement pop-up (set in the moderator portal). Shown once per announcement version by default; the choice is remembered in this browser
   (localStorage for "once", sessionStorage for "once per visit"). Esc, the close buttons or a click outside close it. Focus stays inside while open. */
(function () {
  'use strict';
  var box = document.getElementById('ann-modal');
  if (!box) return;
  var id = box.getAttribute('data-id'), ver = box.getAttribute('data-ver'), mode = box.getAttribute('data-mode');
  var preview = box.getAttribute('data-preview') === '1';
  var key = 'uj-ann-' + id + '-' + ver;
  var store = null;
  try { store = mode === 'session' ? window.sessionStorage : (mode === 'once' ? window.localStorage : null); } catch (e) { store = null; }
  function seen() { try { return !preview && store && store.getItem(key) === '1'; } catch (e) { return false; } }
  function remember() { try { if (!preview && store) store.setItem(key, '1'); } catch (e) { /* storage may be blocked: it will simply show again */ } }
  if (seen()) return;

  var last = null;
  function focusables() {
    return Array.prototype.slice.call(box.querySelectorAll('a[href], button:not([disabled])')).filter(function (n) { return n.offsetParent !== null; });
  }
  function close() {
    remember();
    box.hidden = true;
    document.documentElement.classList.remove('ann-open');
    document.removeEventListener('keydown', onKey, true);
    if (last && last.focus) { try { last.focus(); } catch (e) { /* ignore */ } }
  }
  function onKey(e) {
    if (e.key === 'Escape') { e.preventDefault(); close(); return; }
    if (e.key !== 'Tab') return;
    var f = focusables();
    if (!f.length) return;
    var first = f[0], lastEl = f[f.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); lastEl.focus(); }
    else if (!e.shiftKey && document.activeElement === lastEl) { e.preventDefault(); first.focus(); }
  }
  function open() {
    last = document.activeElement;
    box.hidden = false;
    document.documentElement.classList.add('ann-open');
    document.addEventListener('keydown', onKey, true);
    var go = box.querySelector('[data-ann-go]') || box.querySelector('.ann-actions button');
    if (go) go.focus();
  }
  box.addEventListener('mousedown', function (e) { if (e.target === box) close(); });
  box.querySelectorAll('[data-ann-close]').forEach(function (b) { b.addEventListener('click', close); });
  var go = box.querySelector('[data-ann-go]');
  if (go) go.addEventListener('click', function () { remember(); });
  setTimeout(open, preview ? 100 : 700);
})();
