// Aladdin Secure scan worker: same public checks as the PHP plugin, for hosts that block outgoing HTTP.
// Auth: X-WPS-Secret header must equal the WPS_SECRET secret. Rate limits are enforced by the WP plugin
// (per hashed IP / per account); the worker adds a per-target burst guard via the Cache API.
const UA = 'Aladdin-Secure-Scanner/0.2 (+https://secure.aladdinpop.com/scanner/)';
const BAD_HOST = /(^|\.)(localhost|local|internal|lan|home|corp|test|invalid)$/;
const CHALLENGE = /\/aes\.js|slowAES|Just a moment\.\.\.|cf-chl|challenge-platform|captcha/i;

export function validate(raw) {
  raw = String(raw || '').trim();
  if (!raw || raw.length > 253) return { error: 'Enter a site address like example.com.' };
  if (!/^https?:\/\//i.test(raw)) raw = 'https://' + raw;
  let u; try { u = new URL(raw); } catch { return { error: 'That does not look like a public site address.' }; }
  if (u.username || u.password) return { error: 'That does not look like a public site address.' };
  if (u.port && !['80', '443'].includes(u.port)) return { error: 'Only standard ports (80/443) are scanned.' };
  const host = u.hostname.toLowerCase().replace(/\.$/, '');
  if (/^[\d.]+$/.test(host) || host.includes(':') || host.startsWith('[') || !/^([a-z0-9-]{1,63}\.)+[a-z]{2,63}$/.test(host) || BAD_HOST.test(host))
    return { error: 'Use a public domain name, not an IP or internal host.' };
  return { host };
}

function isPublicIp(ip) {
  if (ip.includes(':')) return !/^(::1|::$|fc|fd|fe8|fe9|fea|feb|::ffff:|64:ff9b:|2001:db8)/i.test(ip);
  const p = ip.split('.').map(Number); const n = ((p[0] << 24) >>> 0) + (p[1] << 16) + (p[2] << 8) + p[3];
  const nets = [['0.0.0.0', 8], ['10.0.0.0', 8], ['100.64.0.0', 10], ['127.0.0.0', 8], ['169.254.0.0', 16], ['172.16.0.0', 12], ['192.0.0.0', 24], ['192.0.2.0', 24], ['192.168.0.0', 16], ['198.18.0.0', 15], ['198.51.100.0', 24], ['203.0.113.0', 24], ['224.0.0.0', 3]];
  return !nets.some(([b, bits]) => { const q = b.split('.').map(Number); const m = bits === 0 ? 0 : (~0 << (32 - bits)) >>> 0; return ((n & m) >>> 0) === ((((q[0] << 24) >>> 0) + (q[1] << 16) + (q[2] << 8) + q[3]) & m) >>> 0; });
}

async function resolves(host) {
  const ips = [];
  for (const t of ['A', 'AAAA']) {
    const r = await fetch(`https://cloudflare-dns.com/dns-query?name=${encodeURIComponent(host)}&type=${t}`, { headers: { accept: 'application/dns-json' } });
    const j = await r.json();
    for (const a of j.Answer || []) if (a.type === 1 || a.type === 28) ips.push(a.data);
  }
  return ips;
}

function mk(id, label, status, detail, fix, severity = 'medium') {
  return { id, label, status, severity: status === 'pass' ? 'none' : severity, detail, fix };
}
const na = (id, label, why) => ({ id, label, status: 'unknown', severity: 'none', detail: 'Could not check: ' + why, fix: '' });

export async function scan(host) {
  let why = '';
  async function get(url, method = 'GET') {
    try {
      const r = await fetch(url, { method, redirect: 'manual', headers: { 'user-agent': UA }, signal: AbortSignal.timeout(6000) });
      const body = (await r.text()).slice(0, 300000);
      if (CHALLENGE.test(body.slice(0, 20000))) { why = 'the site answered with a bot-check / challenge page, so the real response was not visible.'; return null; }
      return { code: r.status, h: r.headers, body };
    } catch (e) { why = 'request failed (' + e.message + ').'; return null; }
  }
  const https = 'https://' + host, checks = [];
  const home = await get(https + '/');
  const plain = await get('http://' + host + '/');
  const loc = plain ? plain.h.get('location') || '' : '';
  const redir = plain && [301, 302, 307, 308].includes(plain.code) && /^https:\/\//i.test(loc);
  let c = mk('https', 'HTTPS', home && redir ? 'pass' : home ? 'warn' : 'fail',
    home ? (redir ? 'HTTPS works and HTTP redirects to it.' : 'HTTPS works, but plain HTTP does not redirect to it.') : 'The site did not answer over HTTPS.',
    "Install a free certificate (Let's Encrypt or Cloudflare) and force a 301 redirect from http:// to https://.", home ? 'medium' : 'high');
  if (!plain && home) c = mk('https', 'HTTPS', 'pass', 'HTTPS works; plain HTTP did not answer.', '');
  checks.push(c);
  if (!home) {
    if (why.includes('bot-check')) return { site: https, score: null, checks: [na('all', 'All checks', why + ' Try again later or test from a browser.')] };
    return { site: https, score: 0, checks };
  }
  const want = { 'strict-transport-security': 'Strict-Transport-Security', 'x-content-type-options': 'X-Content-Type-Options', 'x-frame-options': 'X-Frame-Options (or CSP frame-ancestors)', 'referrer-policy': 'Referrer-Policy', 'content-security-policy': 'Content-Security-Policy', 'permissions-policy': 'Permissions-Policy' };
  const missing = Object.entries(want).filter(([h]) => !home.h.get(h) && !(h === 'x-frame-options' && /frame-ancestors/i.test(home.h.get('content-security-policy') || ''))).map(([, l]) => l);
  checks.push(mk('headers', 'Security headers', !missing.length ? 'pass' : missing.length > 3 ? 'fail' : 'warn', missing.length ? 'Missing: ' + missing.join(', ') + '.' : 'All six recommended headers are set.', 'Send the missing headers from the server, Cloudflare Transform Rules, or a small mu-plugin using the send_headers hook.', missing.length > 3 ? 'medium' : 'low'));
  const found = []; const b = home.body;
  let m = b.match(/<meta[^>]+name=["']generator["'][^>]+content=["']WordPress\s*([\d.]+)/i); if (m) found.push(`generator meta tag (${m[1]})`);
  if (/[?&]ver=\d+\.\d+(\.\d+)?["'&]/.test(b) && b.includes('wp-includes')) found.push('?ver= on core assets');
  const pl = {}; for (const x of b.matchAll(/\/wp-content\/plugins\/([a-z0-9_-]+)\/[^"'\s]*?\?ver=([\d.]+)/gi)) pl[x[1]] = `${x[1]} ${x[2]}`;
  if (Object.keys(pl).length) found.push('plugin asset versions (' + Object.values(pl).slice(0, 8).join(', ') + ')');
  const rd = await get(https + '/readme.html'); if (rd && rd.code === 200 && /wordpress/i.test(rd.body)) found.push('/readme.html');
  const isWp = b.includes('/wp-content/') || b.includes('/wp-includes/') || found.length > 0;
  checks.push(mk('version', 'WordPress version exposure', found.length ? 'warn' : 'pass', found.length ? 'Version hints found in: ' + found.join(', ') + '.' : isWp ? 'No version found in meta tags or readme.' : 'No WordPress fingerprints found.', 'Remove the generator tag, delete readme.html, strip ?ver= from asset URLs, and keep core and plugins updated.', 'low'));
  const x = await get(https + '/xmlrpc.php', 'POST');
  checks.push(x ? (x.code === 200 && /methodResponse/i.test(x.body) ? mk('xmlrpc', 'XML-RPC (xmlrpc.php)', 'fail', 'xmlrpc.php answers requests. It is a common brute-force and pingback target.', "Block xmlrpc.php or add_filter('xmlrpc_enabled','__return_false') unless Jetpack/the app needs it.") : mk('xmlrpc', 'XML-RPC (xmlrpc.php)', 'pass', `xmlrpc.php is blocked or absent (HTTP ${x.code}).`, '')) : na('xmlrpc', 'XML-RPC (xmlrpc.php)', why));
  const u = await get(https + '/wp-content/uploads/');
  checks.push(u ? mk('listing', 'Directory listing (/wp-content/uploads/)', u.code === 200 && /<title>\s*Index of|Parent Directory/i.test(u.body) ? 'fail' : 'pass', u.code === 200 && /<title>\s*Index of|Parent Directory/i.test(u.body) ? 'The uploads folder lists its files to anyone.' : 'No directory listing on the uploads folder.', 'Add "Options -Indexes" (Apache) or autoindex off (nginx), or an empty index.php.') : na('listing', 'Directory listing (/wp-content/uploads/)', why));
  const r = await get(https + '/wp-json/wp/v2/users');
  if (!r) checks.push(na('users', 'REST API user list', why)); else {
    let users = []; if (r.code === 200) { try { const j = JSON.parse(r.body); if (Array.isArray(j)) users = j.slice(0, 20).filter(v => v && v.slug).map(v => v.slug); } catch {} }
    checks.push(mk('users', 'REST API user list', users.length ? 'fail' : 'pass', users.length ? `${users.length} username(s) are listed at /wp-json/wp/v2/users. Attackers use them for login guessing.` : 'The public REST user list is not exposed.', 'Restrict the users endpoint to logged-in users and use display names that differ from logins.'));
  }
  const au = await get(https + '/?author=1');
  if (!au) checks.push(na('author', '?author= enumeration', why)); else {
    const s = ((au.h.get('location') || '').match(/\/author\/([^/?]+)/) || [])[1] || '';
    checks.push(mk('author', '?author= enumeration', s ? 'fail' : 'pass', s ? `/?author=1 reveals the username "${s}".` : '/?author=1 does not reveal a username.', 'Redirect ?author= requests to the home page for visitors or block them at the firewall.'));
  }
  const probe = ['license.txt', 'wp-config.php.bak', 'wp-config.php~', 'wp-config.old', 'wp-config.php.save', '.wp-config.php.swp'];
  const exposed = []; let secret = false, reached = 0;
  for (const n of probe) { const f = await get(https + '/' + n); if (f) reached++; if (f && f.code === 200 && (n === 'license.txt' ? /WordPress/.test(f.body) : /DB_PASSWORD|DB_NAME/.test(f.body))) { exposed.push(n); secret ||= n !== 'license.txt'; } }
  checks.push(!reached ? na('files', 'Exposed files (license.txt, wp-config backups)', why) : mk('files', 'Exposed files (license.txt, wp-config backups)', secret ? 'fail' : exposed.length ? 'warn' : 'pass', exposed.length ? 'Publicly readable: ' + exposed.join(', ') + (secret ? '. A config backup leaks database credentials: rotate them now.' : '.') : 'No license.txt or wp-config backup files found.', 'Delete backup copies of wp-config.php, block *.bak/*.old/*.save/*.swp, remove license.txt.', secret ? 'critical' : 'low'));
  const lg = await get(https + '/wp-login.php');
  checks.push(!lg ? na('login', 'Login page (/wp-login.php)', why) : lg.code === 200 && /user_login/.test(lg.body) ? mk('login', 'Login page (/wp-login.php)', 'warn', 'The default login form is public (HTTP 200). That is normal, but it needs brute-force protection.', 'Add login rate limiting and 2FA; optionally restrict /wp-login.php.', 'low') : mk('login', 'Login page (/wp-login.php)', 'pass', `Default login is not publicly served (HTTP ${lg.code}).`, ''));
  const pts = { pass: 2, warn: 1, fail: 0 }; const scored = checks.filter(c => c.status in pts);
  return { site: https, is_wp: isWp, score: Math.round(100 * scored.reduce((a, c) => a + pts[c.status], 0) / (2 * Math.max(1, scored.length))), checks };
}

export default {
  async fetch(req, env) {
    if (req.method !== 'POST') return new Response('Aladdin Secure scan worker', { status: 405 });
    if (!env.WPS_SECRET || req.headers.get('x-wps-secret') !== env.WPS_SECRET) return Response.json({ error: 'forbidden' }, { status: 403 });
    if (new URL(req.url).pathname === '/mail') {
      if (!env.BREVO_API_KEY) return Response.json({ error: 'no key' }, { status: 503 });
      const m = await req.json().catch(() => null);
      if (!m || !m.to || !m.subject) return Response.json({ error: 'bad mail' }, { status: 400 });
      const r = await fetch('https://api.brevo.com/v3/smtp/email', { method: 'POST', headers: { 'api-key': env.BREVO_API_KEY, 'content-type': 'application/json', accept: 'application/json' }, body: JSON.stringify({ sender: m.sender, to: m.to.slice(0, 1), subject: m.subject, textContent: m.textContent }) });
      return new Response(await r.text(), { status: r.status, headers: { 'content-type': 'application/json' } });
    }
    const { url } = await req.json().catch(() => ({}));
    const v = validate(url); if (v.error) return Response.json({ error: v.error }, { status: 400 });
    const ips = await resolves(v.host);
    if (!ips.length) return Response.json({ error: 'That domain does not resolve.' }, { status: 400 });
    if (!ips.every(isPublicIp)) return Response.json({ error: 'That domain points to a private or reserved address.' }, { status: 400 });
    // burst guard per target: 1 live scan per host per minute
    const cache = caches.default, key = new Request('https://wps-burst/' + v.host);
    const hit = await cache.match(key); if (hit) return hit;
    const out = Response.json(await scan(v.host), { headers: { 'cache-control': 'max-age=60' } });
    await cache.put(key, out.clone());
    return out;
  },
};
