// Aladdin Secure scan engine: passive, public checks only (GET/HEAD, plus one XML-RPC system.listMethods POST).
// Budget: at most MAX_REQ requests to the target site per scan. Third-party lookups (wordpress.org API, DNS-over-HTTPS,
// crt.sh, optional WPScan/Safe Browsing) do not touch the target and are counted separately.
export const MAX_REQ = 40;
export const UA = 'Aladdin-Secure-Scanner/0.3 (+https://secure.aladdinpop.com/methodology/)';
const CHALLENGE = /\/aes\.js|slowAES|Just a moment\.\.\.|cf-chl-|challenge-platform|g-recaptcha.*challenge/i;
const SEV_W = { critical: 25, high: 15, medium: 8, low: 3, info: 0, none: 0 };
const PHP_EOL = { '5': 1, '7.0': 1, '7.1': 1, '7.2': 1, '7.3': 1, '7.4': 1, '8.0': 1, '8.1': 1 }; // EOL as of Dec 2026
const BAD_SCRIPT = /coinhive|crypto-loot|coin-hive|cryptoloot|jsecoin|webmine|minero\.cc|coinimp|deepminer|monerominer/i;
const SPAM_WORDS = /viagra|cialis|casino|porn|payday loan|replica watches|essay writing|slot gacor|judi online/i;
const SECURITY_PLUGINS = /wordfence|limit-login-attempts|loginizer|wp-cerber|ithemes-security|better-wp-security|all-in-one-wp-security|two-factor|wp-2fa|google-authenticator|miniorange-2-factor|sucuri-scanner|jetpack|really-simple-ssl|solid-security|cleantalk|hcaptcha|recaptcha|turnstile/i;

export function finding(o) {
  const f = { category: 'general', status: 'info', severity: 'info', evidence: null, why: '', fix: '', ...o };
  if (f.status === 'pass') f.severity = 'none';
  if (f.status === 'unknown') { f.severity = 'none'; f.detail = 'Could not check: ' + (o.reason || 'no response'); }
  else if (!f.detail) f.detail = f.evidence?.detail || '';
  delete f.reason;
  return f;
}

export function makeFetcher(base, fetchImpl = fetch) {
  let count = 0, lastWhy = '';
  async function req(path, { method = 'GET', body, headers = {}, range = true, raw = false } = {}) {
    if (count >= MAX_REQ) { lastWhy = 'request budget reached'; return null; }
    count++;
    const url = /^https?:/.test(path) ? path : base + path;
    try {
      const h = { 'user-agent': UA, ...headers };
      if (range && method === 'GET') h.range = 'bytes=0-299999';
      const r = await fetchImpl(url, { method, body, headers: h, redirect: 'manual', signal: AbortSignal.timeout(7000) });
      const text = method === 'HEAD' ? '' : (await r.text()).slice(0, 300000);
      if (!raw && CHALLENGE.test(text.slice(0, 20000))) { lastWhy = 'the site answered with a bot check / challenge page'; return { url, challenged: true, code: r.status, h: r.headers, body: '' }; }
      return { url, code: r.status, h: r.headers, body: text, cookies: typeof r.headers.getSetCookie === 'function' ? r.headers.getSetCookie() : (r.headers.get('set-cookie') ? [r.headers.get('set-cookie')] : []) };
    } catch (e) { lastWhy = 'request failed (' + (e.name === 'TimeoutError' ? 'timeout' : e.message) + ')'; return null; }
  }
  return { req, get count() { return count; }, get why() { return lastWhy; } };
}

const ok = r => r && !r.challenged && r.code >= 200 && r.code < 300;
const cmpVer = (a, b) => { const x = String(a).split('.').map(Number), y = String(b).split('.').map(Number); for (let i = 0; i < 3; i++) { const d = (x[i] || 0) - (y[i] || 0); if (d) return d; } return 0; };
const ev = (url, detail) => ({ url, detail: String(detail).slice(0, 300) });

export function parseAssets(html) {
  const plugins = {}, themes = {};
  for (const m of html.matchAll(/\/wp-content\/plugins\/([a-z0-9_-]+)\/[^"'\s)]*?(?:\?ver=([\d.]+))?["'\s)]/gi)) { const s = m[1].toLowerCase(); if (!plugins[s] || (m[2] && !plugins[s].ver)) plugins[s] = { slug: s, ver: m[2] || plugins[s]?.ver || null }; }
  for (const m of html.matchAll(/\/wp-content\/themes\/([a-z0-9_-]+)\//gi)) themes[m[1].toLowerCase()] = { slug: m[1].toLowerCase() };
  return { plugins: Object.values(plugins), themes: Object.values(themes) };
}

export function coreVersionHints(html, feed, readme) {
  const hints = [];
  let m = html.match(/<meta[^>]+name=["']generator["'][^>]+content=["']WordPress\s*([\d.]+)/i); if (m) hints.push(['generator meta tag', m[1]]);
  m = (feed || '').match(/<generator>https?:\/\/wordpress\.org\/\?v=([\d.]+)<\/generator>/i); if (m) hints.push(['RSS feed generator', m[1]]);
  m = (readme || '').match(/Version\s+([\d.]+)/i); if (m) hints.push(['readme.html', m[1]]);
  m = html.match(/wp-includes\/[^"']+\?ver=(\d+\.\d+(?:\.\d+)?)["'&]/); if (m) hints.push(['?ver= on wp-includes assets', m[1]]);
  return hints;
}

export function parseHsts(v) {
  if (!v) return null;
  const age = +(v.match(/max-age=(\d+)/i) || [])[1] || 0;
  return { age, sub: /includesubdomains/i.test(v), preload: /preload/i.test(v) };
}

export function cookieFlags(list) {
  return (list || []).filter(Boolean).map(c => { const name = c.split('=')[0].trim(); return { name, secure: /;\s*secure/i.test(c), httponly: /;\s*httponly/i.test(c), samesite: (c.match(/;\s*samesite=(\w+)/i) || [])[1] || null }; });
}

export function hiddenSpam(html) {
  const out = [];
  for (const m of html.matchAll(/<(div|span|p)[^>]+style=["'][^"']*(display\s*:\s*none|visibility\s*:\s*hidden|left\s*:\s*-\d{3,}px)[^"']*["'][^>]*>([\s\S]{0,800}?)<\/\1>/gi)) if (SPAM_WORDS.test(m[3]) && /<a\s/i.test(m[3])) out.push(m[3].replace(/<[^>]+>/g, ' ').trim().slice(0, 120));
  return out;
}

export function scoreOf(findings) {
  let pen = 0; const cats = {};
  for (const f of findings) { cats[f.category] ||= { pass: 0, warn: 0, fail: 0, info: 0, unknown: 0 }; cats[f.category][f.status] = (cats[f.category][f.status] || 0) + 1; if (f.status === 'fail' || f.status === 'warn') pen += SEV_W[f.severity] || 0; }
  const score = Math.max(0, 100 - pen);
  const grade = score >= 90 ? 'A' : score >= 80 ? 'B' : score >= 70 ? 'C' : score >= 60 ? 'D' : score >= 45 ? 'E' : 'F';
  const rank = { critical: 0, high: 1, medium: 2, low: 3, info: 4 };
  const top5 = findings.filter(f => f.status === 'fail' || f.status === 'warn').sort((a, b) => rank[a.severity] - rank[b.severity]).slice(0, 5).map(f => ({ id: f.id, label: f.label, severity: f.severity, fix: f.fix }));
  return { score, grade, categories: cats, top5 };
}

async function cached(env, key, ttl, fn) {
  if (env?.WPS_CACHE) { const v = await env.WPS_CACHE.get(key, 'json'); if (v) return v; }
  const v = await fn(); if (v && env?.WPS_CACHE) await env.WPS_CACHE.put(key, JSON.stringify(v), { expirationTtl: ttl });
  return v;
}

async function doh(name, type, fetchImpl) {
  try { const r = await fetchImpl(`https://cloudflare-dns.com/dns-query?name=${encodeURIComponent(name)}&type=${type}&do=1`, { headers: { accept: 'application/dns-json' }, signal: AbortSignal.timeout(5000) }); return await r.json(); } catch { return null; }
}

export async function scan(host, { env = {}, fetchImpl = fetch } = {}) {
  const base = 'https://' + host, F = makeFetcher(base, fetchImpl), out = [], add = f => out.push(finding(f));
  const home = await F.req('/');
  const plain = await F.req('http://' + host + '/', { range: false });

  // --- HTTPS / TLS
  if (!home) add({ id: 'https', category: 'https', label: 'HTTPS', status: 'fail', severity: 'high', evidence: ev(base + '/', F.why), why: 'Without HTTPS, logins and form data travel in clear text.', fix: 'Install a free certificate (Let\'s Encrypt or Cloudflare) and redirect all HTTP to HTTPS.' });
  if (home?.challenged) {
    add({ id: 'all', category: 'general', label: 'All checks', status: 'unknown', reason: 'the site answered with a bot check / challenge page, so the real pages were not visible. Try again later.' });
    return finalize(host, out, F, {});
  }
  if (!home) return finalize(host, out, F, {});
  const loc = plain?.h.get('location') || '';
  if (!plain) add({ id: 'https_redirect', category: 'https', label: 'HTTP to HTTPS redirect', status: 'pass', evidence: ev('http://' + host + '/', 'port 80 did not answer'), why: '', fix: '' });
  else if ([301, 302, 307, 308].includes(plain.code) && /^https:\/\//i.test(loc)) add({ id: 'https_redirect', category: 'https', label: 'HTTP to HTTPS redirect', status: 'pass', evidence: ev(plain.url, `${plain.code} → ${loc}`) });
  else add({ id: 'https_redirect', category: 'https', label: 'HTTP to HTTPS redirect', status: 'fail', severity: 'medium', evidence: ev(plain.url, `HTTP ${plain.code}${loc ? ' → ' + loc : ''}`), why: 'Visitors who type the address without https stay on an unencrypted page.', fix: 'In Settings → General use https:// URLs and add a 301 redirect (Really Simple SSL, .htaccess or Cloudflare "Always Use HTTPS").' });
  const hsts = parseHsts(home.h.get('strict-transport-security'));
  if (!hsts) add({ id: 'hsts', category: 'https', label: 'HSTS', status: 'fail', severity: 'low', evidence: ev(base + '/', 'no Strict-Transport-Security header'), why: 'Without HSTS a first visit can be downgraded to HTTP by an attacker on the network.', fix: 'Send `Strict-Transport-Security: max-age=31536000; includeSubDomains` (add preload once every subdomain is HTTPS).' });
  else add({ id: 'hsts', category: 'https', label: 'HSTS', status: hsts.age >= 15552000 ? 'pass' : 'warn', severity: 'low', evidence: ev(base + '/', home.h.get('strict-transport-security')), why: 'Short max-age leaves a downgrade window.', fix: 'Use max-age of at least 15552000 (180 days), ideally 31536000, with includeSubDomains.' });
  const mixed = [...home.body.matchAll(/<(?:script|img|link|iframe|source)[^>]+(?:src|href)=["'](http:\/\/[^"']+)["']/gi)].map(m => m[1]).filter(u => !/^http:\/\/(www\.)?w3\.org/.test(u));
  add({ id: 'mixed', category: 'https', label: 'Mixed content on the home page', status: mixed.length ? 'warn' : 'pass', severity: 'low', evidence: ev(base + '/', mixed.slice(0, 3).join(', ') || 'no http:// resources'), why: 'Insecure resources on an HTTPS page can be tampered with and trigger browser warnings.', fix: 'Replace http:// asset URLs with https:// (Better Search Replace on the database, then clear caches).' });
  try {
    const ct = await cached(env, 'crt:' + host, 43200, async () => { const r = await fetchImpl(`https://crt.sh/?q=${encodeURIComponent(host)}&output=json&exclude=expired`, { signal: AbortSignal.timeout(6000) }); if (!r.ok) return null; const j = await r.json(); const na = j.map(c => c.not_after).sort().pop(); return na ? { not_after: na } : null; });
    if (!ct) throw new Error('no data');
    const days = Math.round((Date.parse(ct.not_after + 'Z') - Date.now()) / 864e5);
    add({ id: 'cert', category: 'https', label: 'Certificate expiry', status: days < 7 ? 'fail' : days < 21 ? 'warn' : 'pass', severity: days < 7 ? 'high' : 'low', evidence: ev('https://crt.sh/?q=' + host, `latest certificate in CT logs expires in ${days} days (${ct.not_after})`), why: 'An expired certificate blocks visitors with a full-page browser warning.', fix: 'Make sure auto-renewal (Let\'s Encrypt / host / Cloudflare) is on and working.' });
  } catch { add({ id: 'cert', category: 'https', label: 'Certificate expiry', status: 'unknown', reason: 'Certificate Transparency lookup (crt.sh) did not answer' }); }

  // --- Headers
  const H = n => home.h.get(n) || '';
  const csp = H('content-security-policy');
  add({ id: 'csp', category: 'headers', label: 'Content-Security-Policy', status: !csp ? 'fail' : /unsafe-inline|unsafe-eval|\*/.test(csp) && !/nonce-|strict-dynamic/.test(csp) ? 'warn' : 'pass', severity: !csp ? 'low' : 'info', evidence: ev(base + '/', csp ? csp.slice(0, 160) : 'header not set'), why: 'CSP limits what scripts can run, which blunts cross-site scripting.', fix: 'Start with `Content-Security-Policy-Report-Only` listing your script/style origins, then enforce. Avoid unsafe-inline where you can.' });
  const xfo = H('x-frame-options') || (/frame-ancestors/i.test(csp) ? 'CSP frame-ancestors' : '');
  add({ id: 'xfo', category: 'headers', label: 'Clickjacking protection', status: xfo ? 'pass' : 'fail', severity: 'medium', evidence: ev(base + '/', xfo || 'no X-Frame-Options or frame-ancestors'), why: 'Other sites could frame your pages and trick users into clicks.', fix: 'Send `X-Frame-Options: SAMEORIGIN` (or CSP `frame-ancestors \'self\'`).' });
  for (const [id, name, fix] of [['xcto', 'X-Content-Type-Options', 'Send `X-Content-Type-Options: nosniff`.'], ['refpol', 'Referrer-Policy', 'Send `Referrer-Policy: strict-origin-when-cross-origin`.'], ['permpol', 'Permissions-Policy', 'Send `Permissions-Policy: camera=(), microphone=(), geolocation=()`.']])
    add({ id, category: 'headers', label: name, status: H(name.toLowerCase()) ? 'pass' : 'fail', severity: 'low', evidence: ev(base + '/', H(name.toLowerCase()) || 'header not set'), why: 'A cheap browser-level hardening header.', fix: fix + ' In WordPress: a small mu-plugin on the `send_headers` hook, or Cloudflare Transform Rules.' });
  const server = H('server'), xpb = H('x-powered-by');
  const php = (xpb.match(/PHP\/(\d+)\.(\d+)/i) || server.match(/PHP\/(\d+)\.(\d+)/i));
  const leak = /\d/.test(server) || xpb;
  add({ id: 'server_leak', category: 'headers', label: 'Server / X-Powered-By version leak', status: leak ? 'warn' : 'pass', severity: 'low', evidence: ev(base + '/', [server && 'Server: ' + server, xpb && 'X-Powered-By: ' + xpb].filter(Boolean).join('; ') || 'no version in headers'), why: 'Exact versions help attackers pick known exploits.', fix: 'Set `expose_php = Off` in php.ini and `ServerTokens Prod` (Apache) or `server_tokens off` (nginx).' });
  if (php) { const v = php[1] + '.' + php[2]; const eol = PHP_EOL[v] || PHP_EOL[php[1]]; add({ id: 'php_eol', category: 'headers', label: 'PHP version', status: eol ? 'fail' : 'pass', severity: 'high', evidence: ev(base + '/', 'PHP ' + v), why: 'End-of-life PHP gets no security fixes.', fix: 'Switch to PHP 8.3 or newer in your hosting panel after testing on staging.' }); }
  else add({ id: 'php_eol', category: 'headers', label: 'PHP version', status: 'unknown', reason: 'PHP version is not exposed in headers (good)' });
  const waf = [];
  if (H('cf-ray') || /cloudflare/i.test(server)) waf.push('Cloudflare'); if (H('x-sucuri-id') || /sucuri/i.test(server)) waf.push('Sucuri'); if (/wordfence/i.test(home.body)) waf.push('Wordfence'); if (H('x-akamai-transformed') || /akamai/i.test(server)) waf.push('Akamai');
  add({ id: 'waf', category: 'headers', label: 'WAF / CDN', status: waf.length ? 'pass' : 'info', evidence: ev(base + '/', waf.join(', ') || 'no WAF/CDN signature seen'), why: 'A firewall/CDN in front absorbs attacks and bad bots.', fix: waf.length ? '' : 'Consider Cloudflare (free) or a security plugin firewall.' });

  // --- Cookies
  const ck = cookieFlags(home.cookies);
  const weak = ck.filter(c => !c.secure || !c.httponly || !c.samesite);
  add({ id: 'cookies', category: 'headers', label: 'Cookie flags', status: !ck.length ? 'pass' : weak.length ? 'warn' : 'pass', severity: 'low', evidence: ev(base + '/', ck.length ? ck.map(c => `${c.name}: ${c.secure ? 'Secure' : 'no Secure'}, ${c.httponly ? 'HttpOnly' : 'no HttpOnly'}, SameSite=${c.samesite || 'none set'}`).join(' | ') : 'no cookies set on the home page'), why: 'Cookies without Secure/HttpOnly/SameSite are easier to steal or misuse.', fix: 'Set Secure, HttpOnly and SameSite=Lax on cookies (session.cookie_* in php.ini, or the plugin that sets them).' });

  // --- WordPress fingerprint, core version
  const isWp = /\/wp-content\/|\/wp-includes\//.test(home.body) || /<meta[^>]+WordPress/i.test(home.body);
  const feed = await F.req('/feed/');
  const readme = await F.req('/readme.html');
  const hints = coreVersionHints(home.body, ok(feed) ? feed.body : '', ok(readme) && /wordpress/i.test(readme.body) ? readme.body : '');
  if (ok(readme) && /wordpress/i.test(readme.body)) add({ id: 'readme', category: 'leaks', label: 'readme.html present', status: 'warn', severity: 'low', evidence: ev(readme.url, 'HTTP 200, WordPress readme'), why: 'It confirms WordPress and often the version.', fix: 'Delete readme.html after each core update (or block it in .htaccess).' });
  else add({ id: 'readme', category: 'leaks', label: 'readme.html present', status: readme ? 'pass' : 'unknown', reason: F.why, evidence: readme && ev(readme.url, 'HTTP ' + readme.code) });
  const lic = await F.req('/license.txt', { method: 'GET' });
  add({ id: 'license', category: 'leaks', label: 'license.txt present', status: lic ? (ok(lic) && /WordPress/.test(lic.body) ? 'warn' : 'pass') : 'unknown', severity: 'info', reason: F.why, evidence: lic && ev(lic.url, 'HTTP ' + lic.code), why: 'Confirms WordPress; low risk on its own.', fix: 'Remove license.txt after updates if you want less fingerprinting.' });
  let latest = null;
  try { latest = await cached(env, 'wpcore', 86400, async () => { const r = await fetchImpl('https://api.wordpress.org/core/version-check/1.7/', { signal: AbortSignal.timeout(5000) }); const j = await r.json(); return { current: j.offers[0].current, offers: j.offers.map(o => o.current) }; }); } catch {}
  if (hints.length) {
    const v = hints[0][1];
    const branch = v.split('.').slice(0, 2).join('.');
    const branchLatest = latest?.offers.find(o => o.startsWith(branch + '.') || o === branch);
    const outdated = latest && cmpVer(v, latest.current) < 0;
    const insecure = latest && branchLatest && cmpVer(v, branchLatest) < 0;
    add({ id: 'core_version', category: 'core', label: 'WordPress core version', status: !latest ? 'warn' : outdated ? 'fail' : 'warn', severity: !latest ? 'low' : insecure ? 'high' : outdated ? 'medium' : 'low', evidence: ev(base + '/', hints.map(h => `${h[0]}: ${h[1]}`).join('; ') + (latest ? `. Latest: ${latest.current}` : '')), why: outdated ? 'Older core versions have published vulnerabilities.' : 'Your version is visible to anyone, which helps attackers target you when a new hole appears.', fix: (outdated ? 'Update WordPress core (Dashboard → Updates) and enable automatic minor updates. ' : '') + "Hide it: `remove_action('wp_head','wp_generator');` and `add_filter('the_generator','__return_empty_string');`, strip `?ver=` from core assets, delete readme.html." });
  } else add({ id: 'core_version', category: 'core', label: 'WordPress core version', status: isWp ? 'pass' : 'info', evidence: ev(base + '/', isWp ? 'version not exposed in meta, feed, readme or assets' : 'no WordPress fingerprints found'), why: '', fix: '' });

  // --- Plugins / themes
  const assets = parseAssets(home.body);
  const pl = assets.plugins.slice(0, 6), plOut = [];
  for (const p of pl) {
    const rd = await F.req(`/wp-content/plugins/${p.slug}/readme.txt`);
    const stable = ok(rd) ? (rd.body.match(/Stable tag:\s*([\d.]+)/i) || [])[1] : null;
    const ver = p.ver || stable || null;
    let info = null;
    try { info = await cached(env, 'wporg:' + p.slug, 86400, async () => { const r = await fetchImpl(`https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request%5Bslug%5D=${p.slug}&request%5Bfields%5D%5Bsections%5D=0`, { signal: AbortSignal.timeout(5000) }); const j = await r.json(); return j.error ? { error: j.error, closed: !!j.closed } : { version: j.version, last_updated: j.last_updated, closed: !!j.closed }; }); } catch {}
    plOut.push({ ...p, ver, readmeVer: stable, info });
    if (rd && ok(rd)) add({ id: 'plugin_readme_' + p.slug, category: 'plugins', label: `Plugin readme exposed: ${p.slug}`, status: 'info', evidence: ev(rd.url, stable ? 'Stable tag: ' + stable : 'readme.txt readable'), why: 'readme.txt reveals the plugin version.', fix: 'Block readme.txt in plugin folders at the server if you want less fingerprinting.' });
    if (info?.closed) add({ id: 'plugin_closed_' + p.slug, category: 'plugins', label: `Plugin closed on WordPress.org: ${p.slug}`, status: 'fail', severity: 'high', evidence: ev('https://wordpress.org/plugins/' + p.slug + '/', 'plugin is closed on wordpress.org'), why: 'Closed plugins get no updates, often after a security issue.', fix: 'Replace it with a maintained alternative and remove it.' });
    else if (info?.last_updated) {
      const age = (Date.now() - Date.parse(info.last_updated.replace(/(\d+)(am|pm) GMT/i, ' GMT'))) / 864e5;
      if (age > 730) add({ id: 'plugin_abandoned_' + p.slug, category: 'plugins', label: `Plugin not updated for 2+ years: ${p.slug}`, status: 'warn', severity: 'medium', evidence: ev('https://wordpress.org/plugins/' + p.slug + '/', 'last updated ' + info.last_updated), why: 'Abandoned plugins are a common way in.', fix: 'Replace it with a maintained plugin.' });
      if (ver && info.version && cmpVer(ver, info.version) < 0) add({ id: 'plugin_outdated_' + p.slug, category: 'plugins', label: `Outdated plugin: ${p.slug}`, status: 'warn', severity: 'medium', evidence: ev(base + '/', `seen ${ver}, latest ${info.version}`), why: 'Most WordPress hacks use known holes in outdated plugins.', fix: 'Update it (Plugins → Update) and turn on auto-updates for it.' });
    }
    if (env.WPSCAN_TOKEN && ver) {
      try {
        const v = await cached(env, 'wpscan:' + p.slug, 86400, async () => { const r = await fetchImpl(`https://wpscan.com/api/v3/plugins/${p.slug}`, { headers: { Authorization: 'Token token=' + env.WPSCAN_TOKEN }, signal: AbortSignal.timeout(6000) }); return r.ok ? await r.json() : null; });
        const vulns = (v?.[p.slug]?.vulnerabilities || []).filter(x => x.fixed_in && cmpVer(ver, x.fixed_in) < 0);
        if (vulns.length) add({ id: 'plugin_vuln_' + p.slug, category: 'plugins', label: `Known vulnerabilities: ${p.slug} ${ver}`, status: 'fail', severity: 'critical', evidence: ev('https://wpscan.com/plugin/' + p.slug, vulns.slice(0, 3).map(x => x.title).join('; ')), why: 'Public exploits exist for these versions.', fix: `Update ${p.slug} to ${vulns.map(x => x.fixed_in).sort(cmpVer).pop()} or later now.` });
      } catch {}
    }
  }
  if (!env.WPSCAN_TOKEN && pl.length) add({ id: 'plugin_vulndb', category: 'plugins', label: 'Plugin vulnerability lookup', status: 'unknown', reason: 'no vulnerability database key is configured, so plugins were checked for updates and abandonment only' });
  add({ id: 'plugins_seen', category: 'plugins', label: 'Plugins and themes seen', status: 'info', evidence: ev(base + '/', [...plOut.map(p => p.slug + (p.ver ? ' ' + p.ver : '')), ...assets.themes.map(t => 'theme: ' + t.slug)].join(', ') || 'none visible in the HTML'), why: 'Only plugins that load assets on the home page are visible from outside.', fix: '' });

  // --- Exposed files
  const probes = [
    ['/wp-config.php.bak', /DB_(PASSWORD|NAME)/, 'critical'], ['/wp-config.php.old', /DB_(PASSWORD|NAME)/, 'critical'], ['/wp-config.php.save', /DB_(PASSWORD|NAME)/, 'critical'], ['/wp-config.php~', /DB_(PASSWORD|NAME)/, 'critical'],
    ['/.env', /^[A-Z_]+=|DB_PASSWORD|APP_KEY/m, 'critical'], ['/.git/HEAD', /^ref: refs\//, 'high'], ['/.svn/entries', /^\d+\s*$|dir\b/m, 'high'],
    ['/wp-content/debug.log', /PHP (Warning|Notice|Fatal|Deprecated)/, 'medium'], ['/error_log', /PHP (Warning|Notice|Fatal)/, 'medium'], ['/phpinfo.php', /phpinfo\(\)|PHP Version/, 'high'],
    ['/backup.zip', /^PK/, 'critical'], ['/backup.sql', /CREATE TABLE|INSERT INTO/, 'critical'], ['/installer.php', /Duplicator|installer/i, 'high'], ['/searchreplacedb2.php', /search ?replace/i, 'high'], ['/adminer.php', /Adminer/, 'high'],
  ];
  const exposed = []; let reached = 0;
  for (const [path, re, sev] of probes) { const r = await F.req(path, { headers: { range: 'bytes=0-4095' }, range: false }); if (r && !r.challenged) reached++; if (ok(r) && re.test(r.body)) exposed.push([path, sev, r.url, r.body.slice(0, 60).replace(/\s+/g, ' ')]); }
  if (!reached) add({ id: 'files', category: 'files', label: 'Exposed backups, configs and tools', status: 'unknown', reason: F.why });
  else if (!exposed.length) add({ id: 'files', category: 'files', label: 'Exposed backups, configs and tools', status: 'pass', evidence: ev(base + '/', `${probes.length} common paths checked, none exposed`) });
  for (const [path, sev, url, snip] of exposed) add({ id: 'file' + path.replace(/\W+/g, '_'), category: 'files', label: `Exposed file: ${path}`, status: 'fail', severity: sev, evidence: ev(url, 'HTTP 200, starts with: ' + snip.replace(/(PASSWORD['"]?\s*,\s*['"])[^'"]+/i, '$1***')), why: sev === 'critical' ? 'This can leak database credentials or the whole site.' : 'This exposes internals or an admin tool to anyone.', fix: `Delete ${path} from the server${sev === 'critical' ? ' and rotate any passwords or keys it contained' : ''}; block backup extensions (*.bak, *.old, *.sql, *.zip, .env, .git) in .htaccess/nginx.` });
  for (const [id, path] of [['listing_uploads', '/wp-content/uploads/'], ['listing_plugins', '/wp-content/plugins/']]) {
    const r = await F.req(path);
    if (!r || r.challenged) add({ id, category: 'files', label: `Directory listing (${path})`, status: 'unknown', reason: F.why });
    else { const open = r.code === 200 && /<title>\s*Index of|Parent Directory/i.test(r.body); add({ id, category: 'files', label: `Directory listing (${path})`, status: open ? 'fail' : 'pass', severity: 'medium', evidence: ev(r.url, open ? '"Index of" page returned' : 'HTTP ' + r.code), why: 'Anyone can browse every file in the folder.', fix: 'Add `Options -Indexes` to .htaccess (Apache) or `autoindex off;` (nginx), or drop an empty index.php in the folder.' }); }
  }

  // --- User exposure
  const users = await F.req('/wp-json/wp/v2/users');
  if (!users || users.challenged) add({ id: 'rest_users', category: 'users', label: 'REST API user list', status: 'unknown', reason: F.why });
  else { let slugs = []; if (users.code === 200) { try { const j = JSON.parse(users.body); if (Array.isArray(j)) slugs = j.slice(0, 20).map(u => u.slug).filter(Boolean); } catch {} }
    add({ id: 'rest_users', category: 'users', label: 'REST API user list', status: slugs.length ? 'fail' : 'pass', severity: 'medium', evidence: ev(users.url, slugs.length ? `${slugs.length} users: ${slugs.slice(0, 5).join(', ')}` : 'HTTP ' + users.code), why: 'Usernames are half of a login; attackers use them for password guessing.', fix: "Hide the endpoint for visitors: `add_filter('rest_endpoints', fn($e) => is_user_logged_in() ? $e : array_diff_key($e, array_flip(['/wp/v2/users','/wp/v2/users/(?P<id>[\\d]+)'])));`" }); }
  const au = await F.req('/?author=1', { range: false });
  if (!au || au.challenged) add({ id: 'author_enum', category: 'users', label: '?author= enumeration', status: 'unknown', reason: F.why });
  else { const s = ((au.h.get('location') || '').match(/\/author\/([^/?#]+)/) || [])[1]; add({ id: 'author_enum', category: 'users', label: '?author= enumeration', status: s ? 'fail' : 'pass', severity: 'medium', evidence: ev(au.url, s ? `redirects to /author/${s}/` : 'HTTP ' + au.code), why: 'Reveals a real username.', fix: "Redirect `?author=` for visitors in `template_redirect`, or block it at the firewall." }); }
  const oe = await F.req('/wp-json/oembed/1.0/embed?url=' + encodeURIComponent(base + '/'));
  if (oe && !oe.challenged) { let name = ''; try { name = JSON.parse(oe.body).author_name || ''; } catch {} add({ id: 'oembed_author', category: 'users', label: 'oEmbed author name', status: name ? 'info' : 'pass', evidence: ev(oe.url, name ? 'author_name: ' + name : 'HTTP ' + oe.code), why: 'Shows the display name of the author (low risk if it differs from the login).', fix: 'Make display names different from login names (Users → Profile → Display name).' }); }
  const smu = await F.req('/wp-sitemap-users-1.xml');
  if (smu && !smu.challenged) { const u = [...smu.body.matchAll(/\/author\/([^/<]+)\//g)].map(m => m[1]); add({ id: 'sitemap_users', category: 'users', label: 'Users in the XML sitemap', status: ok(smu) && u.length ? 'fail' : 'pass', severity: 'low', evidence: ev(smu.url, u.length ? u.slice(0, 5).join(', ') : 'HTTP ' + smu.code), why: 'The core sitemap lists author slugs (often the login).', fix: "`add_filter('wp_sitemaps_add_provider', fn($p,$n) => 'users' === $n ? false : $p, 10, 2);`" }); }

  // --- Login surface
  const lg = await F.req('/wp-login.php');
  if (!lg || lg.challenged) add({ id: 'login', category: 'login', label: 'Login page', status: 'unknown', reason: F.why });
  else {
    const open = lg.code === 200 && /user_login/.test(lg.body);
    const prot = (lg.body.match(SECURITY_PLUGINS) || home.body.match(SECURITY_PLUGINS) || [])[0];
    add({ id: 'login', category: 'login', label: 'Login page (/wp-login.php)', status: open ? (prot ? 'pass' : 'warn') : 'pass', severity: 'low', evidence: ev(lg.url, open ? `HTTP 200, login form public${prot ? '; protection signature seen: ' + prot : '; no rate-limit/CAPTCHA/2FA signature seen'}` : 'HTTP ' + lg.code), why: 'A public login form with no limits invites password guessing.', fix: 'Add login rate limiting and 2FA (e.g. Limit Login Attempts Reloaded + Two-Factor), or put the login behind Cloudflare Turnstile. This is a signature check only; nothing was tested.' });
  }
  const xr = await F.req('/xmlrpc.php', { method: 'POST', body: '<?xml version="1.0"?><methodCall><methodName>system.listMethods</methodName><params></params></methodCall>', headers: { 'content-type': 'text/xml' }, range: false });
  if (!xr || xr.challenged) add({ id: 'xmlrpc', category: 'login', label: 'XML-RPC', status: 'unknown', reason: F.why });
  else { const on = xr.code === 200 && /methodResponse/.test(xr.body); const multi = /system\.multicall/.test(xr.body);
    add({ id: 'xmlrpc', category: 'login', label: 'XML-RPC (xmlrpc.php)', status: on ? 'fail' : 'pass', severity: on && multi ? 'high' : 'medium', evidence: ev(xr.url, on ? `enabled${multi ? ', system.multicall available' : ''} (system.listMethods)` : 'HTTP ' + xr.code), why: 'system.multicall lets attackers try hundreds of passwords in one request; pingbacks can be abused for DDoS.', fix: "Disable it unless Jetpack/the mobile app needs it: `add_filter('xmlrpc_enabled','__return_false');` and block /xmlrpc.php at the server." }); }

  // --- Info leaks
  const dbg = home.body.match(/<b>(Warning|Notice|Deprecated|Fatal error)<\/b>:\s*[^<]{0,120}/i);
  add({ id: 'debug_display', category: 'leaks', label: 'PHP errors shown in pages', status: dbg ? 'fail' : 'pass', severity: 'medium', evidence: ev(base + '/', dbg ? dbg[0].replace(/<[^>]+>/g, '') : 'no PHP notices in the HTML'), why: 'Error messages leak file paths and code details.', fix: "In wp-config.php: `define('WP_DEBUG_DISPLAY', false);` and `@ini_set('display_errors', 0);`" });
  const idx = await F.req('/wp-json/');
  if (idx && ok(idx)) { let ns = []; try { ns = JSON.parse(idx.body).namespaces || []; } catch {} const risky = ns.filter(n => /file-manager|wp-file|backup|duplicator|updraft|all-in-one-wp-migration|wpvivid|db-|database/i.test(n));
    add({ id: 'rest_index', category: 'leaks', label: 'REST API namespaces', status: risky.length ? 'warn' : 'info', severity: 'low', evidence: ev(idx.url, `${ns.length} namespaces${risky.length ? '; sensitive: ' + risky.join(', ') : ''}`), why: 'Namespaces reveal installed plugins, including backup/file tools that are frequent targets.', fix: 'Keep those plugins updated; remove backup/file-manager plugins when not in use.' }); }

  // --- Malware / reputation hints
  const bad = [...home.body.matchAll(/<script[^>]+src=["']([^"']+)["']/gi)].map(m => m[1]).filter(u => BAD_SCRIPT.test(u));
  add({ id: 'bad_scripts', category: 'reputation', label: 'Suspicious external scripts', status: bad.length ? 'fail' : 'pass', severity: 'critical', evidence: ev(base + '/', bad.join(', ') || 'no known miner/malicious script hosts'), why: 'Crypto-miner scripts usually mean the site is compromised.', fix: 'Treat the site as hacked: restore a clean backup, update everything, change all passwords and keys.' });
  const spam = hiddenSpam(home.body);
  add({ id: 'spam_links', category: 'reputation', label: 'Hidden spam links', status: spam.length ? 'fail' : 'pass', severity: 'high', evidence: ev(base + '/', spam[0] || 'none found'), why: 'Hidden pharma/casino links are a classic SEO-spam infection.', fix: 'Find the injected code (theme files, options table, widgets), clean it, then update and rotate passwords.' });
  if (env.GSB_KEY) {
    try { const r = await fetchImpl('https://safebrowsing.googleapis.com/v4/threatMatches:find?key=' + env.GSB_KEY, { method: 'POST', body: JSON.stringify({ client: { clientId: 'aladdin-secure', clientVersion: '0.3' }, threatInfo: { threatTypes: ['MALWARE', 'SOCIAL_ENGINEERING', 'UNWANTED_SOFTWARE'], platformTypes: ['ANY_PLATFORM'], threatEntryTypes: ['URL'], threatEntries: [{ url: base + '/' }] } }) }); const j = await r.json();
      add({ id: 'safe_browsing', category: 'reputation', label: 'Google Safe Browsing', status: j.matches ? 'fail' : 'pass', severity: 'critical', evidence: ev('https://transparencyreport.google.com/safe-browsing/search?url=' + host, j.matches ? 'listed: ' + j.matches.map(m => m.threatType).join(', ') : 'not listed'), why: 'Listed sites get a red browser warning.', fix: 'Clean the site, then request a review in Google Search Console.' }); } catch { add({ id: 'safe_browsing', category: 'reputation', label: 'Google Safe Browsing', status: 'unknown', reason: 'lookup failed' }); }
  } else add({ id: 'safe_browsing', category: 'reputation', label: 'Google Safe Browsing', status: 'unknown', reason: 'no Safe Browsing API key configured' });

  // --- Email / DNS hygiene (domain level, via DNS-over-HTTPS; no requests to the site)
  const apex = host.split('.').slice(-2).join('.');
  const txt = await doh(apex, 'TXT', fetchImpl), dm = await doh('_dmarc.' + apex, 'TXT', fetchImpl), caa = await doh(apex, 'CAA', fetchImpl), a = await doh(host, 'A', fetchImpl);
  const strs = j => (j?.Answer || []).map(x => String(x.data).replace(/"\s*"/g, '').replace(/"/g, ''));
  if (!txt) add({ id: 'spf', category: 'dns', label: 'SPF', status: 'unknown', reason: 'DNS lookup failed' });
  else { const spf = strs(txt).find(s => /^v=spf1/i.test(s)); add({ id: 'spf', category: 'dns', label: 'SPF', status: spf ? (/[~-]all/.test(spf) ? 'pass' : 'warn') : 'fail', severity: 'low', evidence: ev('dns:' + apex, spf || 'no SPF record'), why: 'Without SPF anyone can send mail that looks like it comes from your domain.', fix: 'Publish one TXT record like `v=spf1 include:<your mail provider> -all`.' }); }
  if (dm) { const d = strs(dm).find(s => /^v=DMARC1/i.test(s)); const p = (d?.match(/p=(\w+)/i) || [])[1];
    add({ id: 'dmarc', category: 'dns', label: 'DMARC', status: !d ? 'fail' : p === 'none' ? 'warn' : 'pass', severity: 'low', evidence: ev('dns:_dmarc.' + apex, d || 'no DMARC record'), why: 'DMARC tells mail servers to reject spoofed mail from your domain.', fix: 'Add `_dmarc` TXT `v=DMARC1; p=quarantine; rua=mailto:you@domain` and move to p=reject when reports are clean.' }); }
  const sels = ['google', 'default', 'selector1', 'k1', 'mail']; let dkim = null;
  for (const s of sels) { const r = await doh(`${s}._domainkey.${apex}`, 'TXT', fetchImpl); const v = strs(r).find(x => /p=/.test(x)); if (v) { dkim = s; break; } }
  add({ id: 'dkim', category: 'dns', label: 'DKIM (common selectors)', status: dkim ? 'pass' : 'info', evidence: ev('dns:' + apex, dkim ? `selector "${dkim}" found` : 'no key at common selectors (google, default, selector1, k1, mail); a custom selector may still exist'), why: 'DKIM signs your mail so it is not treated as spoofed.', fix: dkim ? '' : 'Enable DKIM in your mail provider and publish its TXT record.' });
  if (caa) add({ id: 'caa', category: 'dns', label: 'CAA record', status: (caa.Answer || []).length ? 'pass' : 'info', evidence: ev('dns:' + apex, (caa.Answer || []).map(x => x.data).join('; ') || 'no CAA record'), why: 'CAA limits which certificate authorities may issue certificates for you.', fix: 'Optional: add CAA records for the CA(s) you use, e.g. `0 issue "letsencrypt.org"`.' });
  if (a) add({ id: 'dnssec', category: 'dns', label: 'DNSSEC', status: a.AD ? 'pass' : 'info', evidence: ev('dns:' + host, a.AD ? 'answers are DNSSEC-validated' : 'not DNSSEC-signed'), why: 'DNSSEC protects against forged DNS answers.', fix: a.AD ? '' : 'Optional: enable DNSSEC at your DNS provider (one click on Cloudflare) and add the DS record at the registrar.' });

  return finalize(host, out, F, { isWp, plugins: plOut, themes: assets.themes, latest: latest?.current || null });
}

function finalize(host, findings, F, meta) {
  const s = scoreOf(findings);
  return { site: 'https://' + host, scanned_at: new Date().toISOString(), engine: 'aladdin-secure/0.3', requests: F.count, request_budget: MAX_REQ, ...meta, ...s, checks: findings };
}
