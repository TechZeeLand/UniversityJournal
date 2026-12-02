/* Browser notifications: the card on the notifications page. Turns them on or off for this browser.
   Needs HTTPS, a browser that supports push (on iPhone only when the site is added to the Home Screen) and the person's permission. */
(function () {
  'use strict';
  var root = document.querySelector('[data-push]');
  if (!root) return;
  var d = root.dataset;
  var meta = document.querySelector('meta[name="csrf-token"]');
  var csrf = meta ? meta.getAttribute('content') : '';
  var btnOn = root.querySelector('[data-push-on]');
  var btnOff = root.querySelector('[data-push-off]');
  var testForm = root.querySelector('[data-push-test]');
  var stateEl = root.querySelector('[data-push-state]');
  var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent) && !('MSStream' in window);
  var standalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;

  function say(m) { stateEl.textContent = m; }
  function show(on) {
    btnOn.hidden = on;
    btnOff.hidden = !on;
    testForm.hidden = !on;
  }
  function keyBytes(s) {
    var b = (s + '='.repeat((4 - s.length % 4) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    var raw = atob(b), a = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) a[i] = raw.charCodeAt(i);
    return a;
  }
  function same(buf, bytes) {
    if (!buf || buf.byteLength !== bytes.length) return false;
    var v = new Uint8Array(buf);
    for (var i = 0; i < v.length; i++) if (v[i] !== bytes[i]) return false;
    return true;
  }
  function post(url, obj) {
    return fetch(url, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
      body: JSON.stringify(obj)
    }).then(function (r) { return r.json().catch(function () { return { ok: false }; }); });
  }

  var supported = window.isSecureContext && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
  if (!supported) {
    say(!window.isSecureContext ? d.mInsecure : (isIos && !standalone ? d.mIos : d.mUnsupported));
    return;
  }

  var appKey = keyBytes(d.key);
  function render() {
    if (Notification.permission === 'denied') { show(false); btnOn.hidden = true; say(d.mDenied); return; }
    var on = d.here === '1' && Notification.permission === 'granted';
    show(on);
    say(on ? d.mOn : d.mOff);
  }
  render();

  btnOn.addEventListener('click', async function () {
    btnOn.disabled = true;
    try {
      var perm = Notification.permission === 'granted' ? 'granted' : await Notification.requestPermission();
      if (perm !== 'granted') { say(perm === 'denied' ? d.mDenied : d.mAsk); btnOn.disabled = false; return; }
      var reg = await navigator.serviceWorker.ready;
      var sub = await reg.pushManager.getSubscription();
      if (sub && !same(sub.options && sub.options.applicationServerKey, appKey)) { await sub.unsubscribe(); sub = null; }
      if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: appKey });
      var j = sub.toJSON();
      var res = await post('/push/subscribe', { endpoint: j.endpoint, keys: j.keys });
      if (!res.ok) throw new Error('server');
      d.here = '1';
      render();
    } catch (err) {
      say(d.mFail);
    }
    btnOn.disabled = false;
  });

  btnOff.addEventListener('click', async function () {
    btnOff.disabled = true;
    try {
      var reg = await navigator.serviceWorker.ready;
      var sub = await reg.pushManager.getSubscription();
      await post('/push/unsubscribe', { endpoint: sub ? sub.endpoint : '' });
      if (sub) await sub.unsubscribe();
      d.here = '0';
      render();
    } catch (err) {
      say(d.mFail);
    }
    btnOff.disabled = false;
  });
})();
