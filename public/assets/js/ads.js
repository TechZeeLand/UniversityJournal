/* Google ads loader: loads Google's script only after the visitor agrees (when the consent banner is on), and shows the ad boxes once it is loaded. */
(function () {
  var boot = document.getElementById('gads-boot');
  if (!boot) return;
  var KEY = 'gads_consent';
  function read() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
  function write(v) { try { localStorage.setItem(KEY, v); } catch (e) {} }

  function load() {
    if (window.__gadsLoaded) return;
    window.__gadsLoaded = true;
    window.adsbygoogle = window.adsbygoogle || [];
    if (boot.getAttribute('data-npa') === '1') window.adsbygoogle.requestNonPersonalizedAds = 1;
    var s = document.createElement('script');
    s.async = true;
    s.crossOrigin = 'anonymous';
    s.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' + encodeURIComponent(boot.getAttribute('data-client') || '');
    document.head.appendChild(s);
    document.querySelectorAll('aside.gad').forEach(function (box) { box.hidden = false; });
    document.querySelectorAll('ins.adsbygoogle').forEach(function () {
      try { (window.adsbygoogle = window.adsbygoogle || []).push({}); } catch (e) {}
    });
  }

  if (boot.getAttribute('data-consent') !== '1') { load(); return; }
  var c = read();
  if (c === 'yes') { load(); return; }
  if (c === 'no') return;

  var bar = document.createElement('div');
  bar.className = 'gad-consent';
  bar.setAttribute('role', 'dialog');
  var p = document.createElement('p');
  p.textContent = boot.getAttribute('data-t-msg') || '';
  var yes = document.createElement('button');
  yes.type = 'button'; yes.className = 'btn btn-primary btn-sm'; yes.textContent = boot.getAttribute('data-t-yes') || 'OK';
  var no = document.createElement('button');
  no.type = 'button'; no.className = 'btn btn-ghost btn-sm'; no.textContent = boot.getAttribute('data-t-no') || 'No';
  yes.addEventListener('click', function () { write('yes'); bar.remove(); load(); });
  no.addEventListener('click', function () { write('no'); bar.remove(); });
  bar.appendChild(p); bar.appendChild(yes); bar.appendChild(no);
  document.body.appendChild(bar);
})();
