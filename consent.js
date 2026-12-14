/* Marketing consent: banner, persisted choice, Google Consent Mode update. */
(function () {
  var KEY = 'fibodo_marketing_consent';

  function read() {
    try { return localStorage.getItem(KEY); } catch (e) { return null; }
  }
  function write(v) {
    try { localStorage.setItem(KEY, v); } catch (e) {}
  }

  var KEY_A = 'fibodo_analytics_consent';
  var base = (function () {
    var sc = document.currentScript;
    var src = sc && sc.getAttribute('src');
    return src ? src.replace(/consent\.js.*$/, '') : '';
  })();

  function readA() {
    try { return localStorage.getItem(KEY_A); } catch (e) { return null; }
  }
  function writeA(v) {
    try { localStorage.setItem(KEY_A, v); } catch (e) {}
  }

  function apply(v, a) {
    window.dataLayer = window.dataLayer || [];
    function gtag() { window.dataLayer.push(arguments); }
    var s = v === 'granted' ? 'granted' : 'denied';
    var an = (a || v) === 'granted' ? 'granted' : 'denied';
    gtag('consent', 'update', { ad_storage: s, ad_user_data: s, ad_personalization: s, analytics_storage: an });
    window.fibodoMarketingConsent = v;
    document.dispatchEvent(new CustomEvent('fibodo:consent', { detail: v }));
  }

  function banner() {
    var css = document.createElement('style');
    css.textContent =
      '.fb-consent{position:fixed;left:16px;right:16px;bottom:16px;z-index:2147483000;max-width:640px;max-height:calc(100vh - 32px);overflow:auto;margin:0 auto;background:#151615;color:#fff;border-radius:14px;padding:18px 20px;font:500 14px/1.5 Inter,system-ui,sans-serif;box-shadow:0 12px 40px rgba(0,0,0,.35)}' +
      '.fb-consent p{margin:0 0 14px}.fb-consent a{color:#fff;text-decoration:underline}' +
      '.fb-consent .fb-actions{display:flex;gap:10px;flex-wrap:wrap}' +
      '.fb-consent button{font:700 14px Inter,system-ui,sans-serif;border-radius:10px;padding:10px 18px;cursor:pointer;border:1px solid #fff;background:transparent;color:#fff}' +
      '.fb-consent button[data-v=granted],.fb-consent button[data-save]{background:#fff;color:#151615}' +
      '.fb-consent label{display:flex;gap:10px;align-items:flex-start;margin:0 0 12px;font-weight:500}' +
      '.fb-consent input{margin-top:4px;width:16px;height:16px;flex:none}' +
      '.fb-consent small{display:block;opacity:.75;font-weight:400}' +
      '.fb-consent button:focus-visible,.fb-consent input:focus-visible,.fb-consent a:focus-visible{outline:2px solid #ff8a3d;outline-offset:2px}';
    document.head.appendChild(css);
    var el = document.createElement('div');
    el.className = 'fb-consent';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-label', 'Cookie consent');
    var main =
      '<p>We use cookies to improve performance, to keep this site working, analyse traffic, and personalise content or ads. Essential cookies are always active so the site functions properly. Choose <strong>Accept All</strong> to allow all cookies, or <strong>Manage</strong> to customise your preferences. Read our <a href="' + base + 'cookie-policy.html">Cookie Policy</a> and <a href="' + base + 'privacy-policy.html">Privacy Policy</a> for details.</p>' +
      '<div class="fb-actions"><button type="button" data-v="granted">Accept All</button><button type="button" data-manage>Manage</button></div>';
    var prefs =
      '<p><strong>Manage cookie preferences</strong></p>' +
      '<label><input type="checkbox" checked disabled><span>Essential<small>Always active. Keeps the site working.</small></span></label>' +
      '<label><input type="checkbox" id="fb-an"><span>Performance and analytics<small>Helps us analyse traffic and improve the site.</small></span></label>' +
      '<label><input type="checkbox" id="fb-mk"><span>Marketing and personalisation<small>Measures advertising (Meta Pixel) and personalises content or ads.</small></span></label>' +
      '<div class="fb-actions"><button type="button" data-save>Save preferences</button><button type="button" data-v="denied">Reject non-essential</button></div>';
    el.innerHTML = main;
    el.addEventListener('click', function (ev) {
      var t = ev.target;
      if (!t || !t.getAttribute) return;
      if (t.hasAttribute('data-manage')) {
        el.innerHTML = prefs;
        var first = el.querySelector('#fb-an');
        if (first) first.focus();
        return;
      }
      var v = t.getAttribute('data-v');
      var a = v;
      if (t.hasAttribute('data-save')) {
        v = el.querySelector('#fb-mk').checked ? 'granted' : 'denied';
        a = el.querySelector('#fb-an').checked ? 'granted' : 'denied';
      } else if (!v) return;
      write(v);
      writeA(a);
      el.remove();
      apply(v, a);
    });
    document.body.appendChild(el);
  }

  function init() {
    if (read() === null) banner();
  }

  var stored = read();
  if (stored) apply(stored, readA() || stored);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
