(function () {
  var f = document.querySelector('.wps-contact');
  try { var q0 = new URLSearchParams(location.search); ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach(function (k) { if (q0.get(k)) sessionStorage.setItem(k, q0.get(k)); }); } catch (e) {}
  if (!f || !window.WPSC) return;
  var out = f.querySelector('.wps-cout'), btn = f.querySelector('button[type=submit]'), cnt = document.getElementById('wpsc-count');
  f.message.addEventListener('input', function () { cnt.textContent = f.message.value.length + ' / 4000'; });
  function setErr(name, msg) {
    var i = f.querySelector('[name=' + name + ']'), e = document.getElementById('wpsc-' + name + '-err');
    if (e) e.textContent = msg || '';
    if (i) { var w = i.closest('.wps-field'); if (msg) { i.setAttribute('aria-invalid', 'true'); w.classList.remove('wps-shake'); void w.offsetWidth; w.classList.add('wps-shake'); } else i.removeAttribute('aria-invalid'); }
  }
  function check() {
    var err = {}, v = function (n) { return f[n].value.trim(); };
    if (v('name').length < 2) err.name = 'Please enter your name.';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v('email'))) err.email = 'Please enter a valid email.';
    if (v('message').length < 10) err.message = 'Please write at least 10 characters.';
    return err;
  }
  f.addEventListener('submit', function (ev) {
    ev.preventDefault(); out.textContent = ''; out.className = 'wps-cout';
    ['name', 'email', 'message'].forEach(function (n) { setErr(n, ''); });
    var err = check(), keys = Object.keys(err);
    if (keys.length) { keys.forEach(function (k) { setErr(k, err[k]); }); f.querySelector('[name=' + keys[0] + ']').focus(); return; }
    btn.disabled = true; btn.classList.add('is-flying'); btn.querySelector('span').textContent = 'Flying off...';
    var sent = { name: f.name.value, email: f.email.value, message: f.message.value };
    fetch(WPSC.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({
      nonce: WPSC.nonce, name: f.name.value, email: f.email.value, message: f.message.value, company: f.company.value, ga_cid: window.wpsCid ? wpsCid() : '' }) })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.ok) {
          try { var q = new URLSearchParams(location.search), u = {}; ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach(function (k) { var v = q.get(k) || sessionStorage.getItem(k); if (v) { u[k] = v; sessionStorage.setItem(k, v); } });
            fetch('https://contact.aladdinpop.com/', { method: 'POST', keepalive: true, headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.assign({ name: sent.name, email: sent.email, message: sent.message, site: 'secure', page: location.href.split('?')[0] }, u)) }).catch(function () {}); } catch (e) {} window.wpsTrack && wpsTrack('generate_lead', { form: 'contact' }); f.innerHTML = '<div class="wps-success" role="status" tabindex="-1"><h3>Your wish is on its way</h3><p>' + (j.message || 'Thanks!') + '</p><a class="wps-btn" href="/scanner/">Scan your site meanwhile</a></div>'; f.querySelector('.wps-success').focus(); return; }
        if (j.data && j.data.fields) Object.keys(j.data.fields).forEach(function (k) { setErr(k, j.data.fields[k]); });
        out.className = 'wps-cout wps-err'; out.textContent = j.message || 'Something went wrong.';
      })
      .catch(function () { out.className = 'wps-cout wps-err'; out.textContent = 'Network error. Please try again.'; })
      .finally(function () { if (document.body.contains(btn)) { btn.disabled = false; btn.classList.remove('is-flying'); btn.querySelector('span').textContent = 'Send my wish'; } });
  });
})();
