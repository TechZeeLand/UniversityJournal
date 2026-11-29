/* Tech portal > Settings > everything: filter the list as you type. GPL-3.0-or-later. */
(function () {
  'use strict';
  var q = document.getElementById('setall-q');
  if (!q) return;
  q.addEventListener('input', function () {
    var w = q.value.trim().toLowerCase();
    document.querySelectorAll('[data-group]').forEach(function (g) {
      var shown = 0;
      g.querySelectorAll('[data-item]').forEach(function (li) {
        var ok = w === '' || li.getAttribute('data-item').indexOf(w) !== -1;
        li.hidden = !ok;
        if (ok) shown++;
      });
      g.hidden = shown === 0;
    });
  });
})();
