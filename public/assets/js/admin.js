// Admin shell: mobile sidebar (open/close, Esc), and a filter box that narrows the sidebar links as you type.
(function () {
  var root = document.querySelector('[data-adm]');
  if (!root) return;
  var scrim = root.querySelector('.adm-scrim');
  var openers = root.querySelectorAll('[data-adm-open]');
  var closers = root.querySelectorAll('[data-adm-close]');
  function setOpen(on) {
    root.classList.toggle('is-open', on);
    if (scrim) scrim.hidden = !on;
    Array.prototype.forEach.call(openers, function (b) { b.setAttribute('aria-expanded', on ? 'true' : 'false'); });
    document.body.style.overflow = on && window.matchMedia('(max-width:980px)').matches ? 'hidden' : '';
  }
  Array.prototype.forEach.call(openers, function (b) { b.addEventListener('click', function () { setOpen(true); }); });
  Array.prototype.forEach.call(closers, function (b) { b.addEventListener('click', function () { setOpen(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('is-open')) setOpen(false); });
  window.addEventListener('resize', function () { if (!window.matchMedia('(max-width:980px)').matches) setOpen(false); });

  var input = root.querySelector('[data-adm-filter]');
  var none = root.querySelector('[data-adm-none]');
  if (!input) return;
  var groups = root.querySelectorAll('[data-adm-grp]');
  var wasOpen = null;
  input.addEventListener('input', function () {
    var q = input.value.trim().toLowerCase();
    if (q !== '' && wasOpen === null) {
      wasOpen = {};
      Array.prototype.forEach.call(groups, function (g) { wasOpen[g.getAttribute('data-adm-grp')] = g.open; });
    }
    var shown = 0;
    Array.prototype.forEach.call(root.querySelectorAll('[data-adm-item]'), function (li) {
      var hit = q === '' || li.getAttribute('data-adm-item').indexOf(q) !== -1;
      li.hidden = !hit; if (hit) shown++;
    });
    Array.prototype.forEach.call(groups, function (g) {
      var any = g.querySelector('[data-adm-item]:not([hidden])');
      g.hidden = !any;
      if (q !== '') g.open = !!any;
    });
    if (q === '' && wasOpen) {
      Array.prototype.forEach.call(groups, function (g) { g.open = !!wasOpen[g.getAttribute('data-adm-grp')]; });
      wasOpen = null;
    }
    if (none) none.hidden = q === '' || shown > 0;
  });
})();
