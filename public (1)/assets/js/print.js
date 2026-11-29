/* Article print page: option switches, print button, optional auto-open of the print window. GPL-3.0-or-later. */
(function () {
  'use strict';
  var body = document.body;
  var map = { cover: 'no-cover', qr: 'no-qr', links: 'no-links' };
  document.querySelectorAll('[data-pp]').forEach(function (cb) {
    cb.addEventListener('change', function () {
      body.classList.toggle(map[cb.getAttribute('data-pp')], !cb.checked);
    });
  });
  var btn = document.querySelector('[data-pp-print]');
  if (btn) btn.addEventListener('click', function () { window.print(); });
  if (body.getAttribute('data-auto') === '1') {
    // wait for fonts and pictures so the first print preview is complete
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });
  }
})();
