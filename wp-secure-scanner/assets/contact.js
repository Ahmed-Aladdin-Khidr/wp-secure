(function () {
  var f = document.querySelector('.wps-contact'); if (!f || !window.WPSC) return;
  var out = f.querySelector('.wps-cout'), btn = f.querySelector('button[type=submit]');
  function setErr(name, msg) {
    var i = f.querySelector('[name=' + name + ']'), e = document.getElementById('wpsc-' + name + '-err');
    if (e) e.textContent = msg || '';
    if (i) { if (msg) i.setAttribute('aria-invalid', 'true'); else i.removeAttribute('aria-invalid'); }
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
    btn.disabled = true; btn.textContent = 'Sending...';
    fetch(WPSC.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({
      nonce: WPSC.nonce, name: f.name.value, email: f.email.value, message: f.message.value, company: f.company.value, ga_cid: window.wpsCid ? wpsCid() : '' }) })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.ok) { window.wpsTrack && wpsTrack('generate_lead', { form: 'contact' }); f.innerHTML = '<div class="wps-success" role="status" tabindex="-1"><h3>Message sent</h3><p>' + (j.message || 'Thanks!') + '</p></div>'; f.querySelector('.wps-success').focus(); return; }
        if (j.data && j.data.fields) Object.keys(j.data.fields).forEach(function (k) { setErr(k, j.data.fields[k]); });
        out.className = 'wps-cout wps-err'; out.textContent = j.message || 'Something went wrong.';
      })
      .catch(function () { out.className = 'wps-cout wps-err'; out.textContent = 'Network error. Please try again.'; })
      .finally(function () { if (document.body.contains(btn)) { btn.disabled = false; btn.textContent = 'Send'; } });
  });
})();
