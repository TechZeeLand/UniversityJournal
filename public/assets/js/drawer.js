// Account drawer: profile picture opens it, Esc / outside click / close button close it,
// Tab stays inside while it is open. Also drives the dark-theme switch inside it.
(function () {
  var drawer = document.getElementById('acct-drawer');
  var scrim = document.querySelector('[data-drawer-scrim]');
  var opener = document.querySelector('[data-drawer-open]');
  var root = document.documentElement;
  var sw = document.querySelector('[data-theme-switch]');

  function syncSwitch() { if (sw) sw.setAttribute('aria-checked', root.getAttribute('data-theme') === 'dark' ? 'true' : 'false'); }
  syncSwitch();
  if (sw) sw.addEventListener('click', function () {
    var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    document.cookie = 'theme=' + next + ';path=/;max-age=31536000;samesite=lax';
    syncSwitch();
  });
  if (!drawer || !opener || !scrim) return;

  var logout = drawer.querySelector('[data-logout]');
  function focusables() {
    return Array.prototype.filter.call(drawer.querySelectorAll('a[href],button:not([disabled]),summary,input,select'), function (el) { return el.offsetParent !== null; });
  }
  function open() {
    drawer.hidden = false; scrim.hidden = false;
    document.body.classList.add('drawer-open');
    opener.setAttribute('aria-expanded', 'true');
    requestAnimationFrame(function () {
      drawer.classList.add('show'); scrim.classList.add('show');
      var f = focusables(); if (f.length) f[0].focus();
    });
  }
  function close(refocus) {
    drawer.classList.remove('show'); scrim.classList.remove('show');
    document.body.classList.remove('drawer-open');
    opener.setAttribute('aria-expanded', 'false');
    if (logout) logout.open = false;
    setTimeout(function () { drawer.hidden = true; scrim.hidden = true; }, 220);
    if (refocus !== false) opener.focus();
  }
  opener.addEventListener('click', function () { drawer.hidden ? open() : close(); });
  scrim.addEventListener('click', function () { close(); });
  drawer.querySelectorAll('[data-drawer-close]').forEach(function (b) { b.addEventListener('click', function () { close(); }); });
  var cancel = drawer.querySelector('[data-logout-cancel]');
  if (cancel && logout) cancel.addEventListener('click', function () { logout.open = false; var s = logout.querySelector('summary'); if (s) s.focus(); });
  document.addEventListener('keydown', function (ev) {
    if (drawer.hidden) return;
    if (ev.key === 'Escape') { ev.preventDefault(); close(); return; }
    if (ev.key !== 'Tab') return;
    var f = focusables(); if (!f.length) return;
    var first = f[0], last = f[f.length - 1];
    if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
    else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
  });
})();
