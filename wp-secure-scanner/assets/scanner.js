(function () {
  var root = document.querySelector('.wps-scan');
  if (!root || !window.WPS) return;
  var form = root.querySelector('.wps-form'), out = root.querySelector('.wps-out'), btn = form.querySelector('button');
  var left = root.querySelector('.wps-left');
  function showLeft(n, user) { left.textContent = n + ' free scan' + (n === 1 ? '' : 's') + ' left today' + (user ? '.' : ' (create a free account for 20 a day).'); }
  fetch(WPS.quota, { credentials: 'same-origin', headers: { 'X-WP-Nonce': WPS.nonce } }).then(function (r) { return r.json(); }).then(function (q) { showLeft(q.remaining, q.user); window.WPS_USER = q.user; }).catch(function () {});
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; }
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var url = form.url.value.trim();
    if (!url) { form.url.focus(); return; }
    if (!form.consent.checked) { out.textContent = ''; out.appendChild(el('p', 'wps-err', 'Please tick the authorisation box first.')); form.consent.focus(); return; }
    btn.disabled = true; btn.textContent = 'Scanning...'; out.textContent = '';
    fetch(WPS.endpoint, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': WPS.nonce }, body: JSON.stringify({ url: url, consent: true, email: form.email.value.trim(), ga_cid: window.wpsCid ? wpsCid() : '' }) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) { if (res.ok) { window.wpsTrack && wpsTrack('scan_submit', { scan_score: res.j && res.j.score }); }
        if (!res.ok) {
          out.appendChild(el('p', 'wps-err', res.j.message || 'Scan failed.'));
          if (res.j.code === 'quota') { showLeft(0, window.WPS_USER); if (res.j.data && res.j.data.signup) { var s = el('a', 'wps-btn', 'Create a free account to keep scanning'); s.href = '/account/'; out.appendChild(s); } }
          return;
        }
        var d = res.j;
        if (typeof d.remaining === 'number') showLeft(d.remaining, window.WPS_USER);
        out.appendChild(el('h3', null, d.site + ': ' + (d.score === null ? 'could not check' : d.score + '/100')));
        var ul = el('ul', 'wps-list'), fixes = [];
        d.checks.forEach(function (c) {
          var li = el('li', 'wps-' + c.status);
          li.appendChild(el('strong', null, c.label + ' '));
          var lab = c.status === 'unknown' ? 'COULD NOT CHECK' : c.status.toUpperCase() + (c.severity && c.severity !== 'none' ? ' · ' + c.severity : '');
          li.appendChild(el('span', 'wps-badge wps-sev-' + c.severity, lab));
          li.appendChild(el('p', null, c.detail));
          ul.appendChild(li);
          if (c.status === 'fail' || c.status === 'warn') fixes.push(c);
        });
        out.appendChild(ul);
        if (fixes.length) {
          out.appendChild(el('h3', null, 'Your fix list'));
          var rank = { critical: 0, high: 1, medium: 2, low: 3 }; fixes.sort(function (a, b) { return rank[a.severity] - rank[b.severity]; });
          var ol = el('ol', 'wps-fixes');
          fixes.forEach(function (c) { var li = el('li'); li.appendChild(el('strong', null, '[' + c.severity + '] ' + c.label + ': ')); li.appendChild(document.createTextNode(c.fix)); ol.appendChild(li); });
          out.appendChild(ol);
        }
        var cta = el('div', 'wps-cta');
        cta.appendChild(el('p', null, fixes.length ? 'Want these fixed for you, plus the checks a public scan cannot see?' : 'Clean public surface. The deeper risks (plugins, users, backups) need an inside audit.'));
        var a = el('a', 'wps-btn', 'See audit and care plans'); a.href = WPS.cta; cta.appendChild(a);
        out.appendChild(cta);
        if (!window.WPS_USER) { var acc = el('p', 'wps-sm'); var al = el('a', null, 'Create a free account to save your scans and get alerts'); al.href = '/account/'; acc.appendChild(al); out.appendChild(acc); }
      })
      .catch(function () { out.appendChild(el('p', 'wps-err', 'Network error. Try again.')); })
      .finally(function () { btn.disabled = false; btn.textContent = 'Scan my site'; });
  });
})();
