(function () {
  var root = document.querySelector('.wps-scan');
  if (!root || !window.WPS) return;
  var form = root.querySelector('.wps-form'), out = root.querySelector('.wps-out'), btn = form.querySelector('button');
  var left = root.querySelector('.wps-left');
  function showLeft(n, user) { left.textContent = n + ' free scan' + (n === 1 ? '' : 's') + ' left today'; var m = root.querySelector('.wps-more'); if (m && user) m.hidden = true; }
  var hint = root.querySelector('.wps-hint'); form.consent.addEventListener('change', function () { btn.disabled = !form.consent.checked; hint.textContent = form.consent.checked ? '' : 'Tick the box to start the scan.'; });
  fetch(WPS.quota, { credentials: 'same-origin', headers: { 'X-WP-Nonce': WPS.nonce } }).then(function (r) { return r.json(); }).then(function (q) { showLeft(q.remaining, q.user); window.WPS_USER = q.user; }).catch(function () {});
  var CHECKS = ['HTTPS and certificate', 'Security headers and cookies', 'WordPress core version', 'Plugins and themes', 'Exposed files and backups', 'User exposure', 'Login and XML-RPC', 'Info leaks', 'Email and DNS', 'Reputation and WAF'];
  function progress() {
    var box = el('div', 'wps-progress'); box.setAttribute('role', 'status');
    var sm = document.createElementNS('http://www.w3.org/2000/svg', 'svg'); sm.setAttribute('viewBox', '0 0 120 90'); sm.setAttribute('class', 'wps-smoke'); sm.setAttribute('aria-hidden', 'true');
    sm.innerHTML = '<path d="M60 80c-10-6-12-16-4-24s16-8 14-18-12-10-10-24"/><path d="M58 80c8-8 6-16-2-22s-10-14-2-22 10-10 6-14"/><path d="M62 80c-4-10 6-14 10-22s-2-14-8-18"/><path d="M38 84h44" stroke="#e7b54a"/>';
    box.appendChild(sm); box.appendChild(el('strong', null, 'The genie is checking ' + form.url.value.trim() + '...'));
    var track = el('div', 'wps-track'), bar = el('div', 'wps-bar'), fill = el('span'); bar.appendChild(fill); track.appendChild(bar);
    var cp = document.createElementNS('http://www.w3.org/2000/svg', 'svg'); cp.setAttribute('viewBox', '0 0 200 60'); cp.setAttribute('aria-hidden', 'true'); cp.innerHTML = '<use href="/wp-content/themes/wp-secure-site/assets/icons.svg#carpet"/>'; track.appendChild(cp); box.appendChild(track);
    var ul = el('ul', 'wps-ticks'); CHECKS.forEach(function (c) { ul.appendChild(el('li', null, c)); }); box.appendChild(ul);
    out.appendChild(box); var i = 0, lis = ul.children;
    var t = setInterval(function () { if (i < lis.length - 1) { lis[i].className = 'on'; i++; var pc = Math.round(i / lis.length * 90); fill.style.width = pc + '%'; track.style.setProperty('--p', pc + '%'); } }, 900);
    return function () { clearInterval(t); track.style.setProperty('--p', '92%'); fill.style.width = '100%'; track.classList.add('landed'); setTimeout(function () { box.remove(); }, 450); };
  }
  function gauge(score) {
    var ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS(ns, 'svg'), C = 2 * Math.PI * 46;
    svg.setAttribute('viewBox', '0 0 112 112'); svg.setAttribute('class', 'wps-gauge'); svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'Score ' + score + ' out of 100');
    var col = score >= 80 ? '#059669' : score >= 50 ? '#d97706' : '#dc2626';
    svg.innerHTML = '<circle class="t" cx="56" cy="56" r="46"/><circle class="v" cx="56" cy="56" r="46" stroke="' + col + '" stroke-dasharray="' + C + '" stroke-dashoffset="' + C + '"/><text x="56" y="60" text-anchor="middle">0</text><text class="s" x="56" y="78" text-anchor="middle">/ 100</text>';
    var v = svg.querySelector('.v'), tx = svg.querySelector('text');
    requestAnimationFrame(function () { requestAnimationFrame(function () { v.style.strokeDashoffset = C * (1 - score / 100); }); });
    var n = 0, step = Math.max(1, Math.round(score / 30)), t = setInterval(function () { n = Math.min(score, n + step); tx.textContent = n; if (n >= score) clearInterval(t); }, 30);
    return svg;
  }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; }
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var url = form.url.value.trim();
    if (!url) { form.url.focus(); return; }
    if (!form.consent.checked) { out.textContent = ''; out.appendChild(el('p', 'wps-err', 'Please tick the authorisation box first.')); form.consent.focus(); return; }
    btn.disabled = true; btn.textContent = 'Scanning...'; out.textContent = ''; var stop = progress();
    fetch(WPS.endpoint, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': WPS.nonce }, body: JSON.stringify({ url: url, consent: true, email: form.email.value.trim(), ga_cid: window.wpsCid ? wpsCid() : '' }) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) { stop(); if (res.ok) { window.wpsTrack && wpsTrack('scan_submit', { scan_score: res.j && res.j.score }); }
        if (!res.ok) {
          out.appendChild(el('p', 'wps-err', res.j.message || 'Scan failed.'));
          if (res.j.code === 'quota') { showLeft(0, window.WPS_USER); if (res.j.data && res.j.data.signup) { var s = el('a', 'wps-btn', 'Create a free account to keep scanning'); s.href = '/account/'; out.appendChild(s); } }
          return;
        }
        var d = res.j, scroll = el('div', 'wps-scroll'); out.appendChild(scroll); var outer = out; out = scroll;
        if (typeof d.remaining === 'number') showLeft(d.remaining, window.WPS_USER);
        var head = el('div', 'wps-result-head');
        if (d.score !== null && d.score !== undefined) head.appendChild(gauge(d.score));
        var hx = el('div'); if (d.grade) hx.appendChild(el('div', 'wps-grade wps-grade-' + d.grade, 'Grade ' + d.grade));
        hx.appendChild(el('h3', null, d.site));
        hx.appendChild(el('p', null, d.score === null ? 'Could not check this site (see below).' : (d.score >= 80 ? 'Good public surface.' : d.score >= 60 ? 'Some easy wins to fix.' : 'Several open doors. Fix these first.')));
        if (d.requests) hx.appendChild(el('p', 'wps-sm', d.requests + ' requests to your site, ' + (d.scanned_at || '').slice(0, 16).replace('T', ' ') + ' UTC. Passive checks only.'));
        head.appendChild(hx); out.appendChild(head);
        if (d.categories) { var cg = el('div', 'wps-cats'); Object.keys(d.categories).forEach(function (k) { var v = d.categories[k], b = el('span', 'wps-cat'); b.appendChild(el('strong', null, k)); b.appendChild(document.createTextNode(' ' + (v.fail || 0) + ' fail · ' + (v.warn || 0) + ' warn · ' + (v.pass || 0) + ' pass' + (v.unknown ? ' · ' + v.unknown + ' n/a' : ''))); cg.appendChild(b); }); out.appendChild(cg); }
        if (d.top5 && d.top5.length) { out.appendChild(el('h3', null, 'Top ' + d.top5.length + ' fixes')); var t5 = el('ol', 'wps-fixes'); d.top5.forEach(function (c) { var li = el('li'); li.appendChild(el('span', 'wps-badge wps-sev-' + c.severity, c.severity)); li.appendChild(el('strong', null, ' ' + c.label + ': ')); li.appendChild(el('code', null, c.fix)); t5.appendChild(li); }); out.appendChild(t5); }
        out.appendChild(el('h3', null, 'All findings'));
        var ul = el('ul', 'wps-list'), fixes = [], SEV = { critical: 'ruby', high: 'ruby', medium: 'amber', low: 'amber', info: 'sapphire', none: 'emerald' };
        d.checks.forEach(function (c) {
          var li = el('li', 'wps-' + c.status), dt = el('details'), sm = el('summary');
          sm.appendChild(el('strong', null, c.label + ' '));
          var lab = c.status === 'unknown' ? 'Could not check' : c.status === 'pass' ? 'Pass' : c.status === 'info' ? 'Info' : c.severity;
          sm.appendChild(el('span', 'wps-badge wps-sev-' + (c.status === 'pass' ? 'pass' : c.status === 'unknown' ? 'unknown' : c.severity), lab));
          sm.appendChild(el('p', null, c.detail)); dt.appendChild(sm);
          if (c.evidence && c.evidence.url) { var e = el('p', 'wps-evi'); e.appendChild(el('b', null, 'Evidence: ')); e.appendChild(el('code', null, c.evidence.url)); e.appendChild(document.createTextNode(' ' + (c.evidence.detail || ''))); dt.appendChild(e); }
          if (c.why) { var w = el('p'); w.appendChild(el('b', null, 'Why it matters: ')); w.appendChild(document.createTextNode(c.why)); dt.appendChild(w); }
          if (c.fix) { var fx = el('p'); fx.appendChild(el('b', null, 'How to fix: ')); fx.appendChild(el('code', null, c.fix)); dt.appendChild(fx); }
          li.appendChild(dt); ul.appendChild(li);
          if (c.status === 'fail' || c.status === 'warn') fixes.push(c);
        });
        out.appendChild(ul);
        var tools = el('div', 'wps-report-tools'); var pr = el('button', 'wps-btn', 'Download PDF / print'); pr.type = 'button';
        pr.addEventListener('click', function () { document.body.classList.add('wps-printing'); out.querySelectorAll('details').forEach(function (x) { x.open = true; }); window.print(); setTimeout(function () { document.body.classList.remove('wps-printing'); }, 500); });
        tools.appendChild(pr); if (d.emailed) tools.appendChild(el('span', 'wps-sm', d.emailed === 'sent' ? 'A copy was emailed to you.' : 'Email copy not sent (' + d.emailed + ').'));
        out.appendChild(tools);
        var cta = el('div', 'wps-cta');
        cta.appendChild(el('p', null, fixes.length ? 'Want these fixed for you, plus the checks a public scan cannot see?' : 'Clean public surface. The deeper risks (plugins, users, backups) need an inside audit.'));
        var a = el('a', 'wps-btn', 'See audit and care plans'); a.href = WPS.cta; cta.appendChild(a);
        out.appendChild(cta);
        var help = el('div', 'wps-helpme'); help.appendChild(el('span', null, 'Need help fixing these? Contact Ahmed, who built this scanner.'));
        var ha = el('a', null, 'Contact Ahmed →'); ha.href = '/contact/'; help.appendChild(ha); out.appendChild(help);
        if (!window.WPS_USER) { var acc = el('p', 'wps-sm'); var al = el('a', null, 'Create a free account to save your scans and get alerts'); al.href = '/account/'; acc.appendChild(al); out.appendChild(acc); }
        out = outer;
      })
      .catch(function () { stop(); out.appendChild(el('p', 'wps-err', 'Network error. Try again.')); })
      .finally(function () { btn.disabled = !form.consent.checked; btn.textContent = 'Scan my site'; });
  });
})();
