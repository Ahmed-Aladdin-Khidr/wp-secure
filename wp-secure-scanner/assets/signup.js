(function () {
  var f = document.querySelector('.wps-signup'); if (!f || !window.WPSU) return;
  var out = f.querySelector('.wps-su-out');
  f.addEventListener('submit', function (e) {
    e.preventDefault(); out.textContent = '';
    if (!f.terms.checked) { out.textContent = 'Please accept the privacy terms.'; return; }
    fetch(WPSU.endpoint, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: f.email.value.trim(), password: f.password.value, optin: f.optin.checked, terms: true, website: f.website.value, ga_cid: window.wpsCid ? wpsCid() : '' }) })
      .then(function (r) { return r.json(); })
      .then(function (j) { out.textContent = j.message || 'Something went wrong.'; if (j.ok) { if (j.user_id) window.wpsUid = j.user_id; window.wpsTrack && wpsTrack('sign_up', { method: 'email' }); f.querySelector('button').disabled = true; } })
      .catch(function () { out.textContent = 'Network error.'; });
  });
})();
