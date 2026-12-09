import test from 'node:test';
import assert from 'node:assert/strict';
import { scan, parseAssets, coreVersionHints, parseHsts, cookieFlags, hiddenSpam, scoreOf, finding, MAX_REQ } from '../src/engine.js';
import { validate, isPublicIp } from '../src/index.js';

// Mock fetch: routes keyed by full URL; third-party APIs answered generically.
function mockFetch(routes, { dns = {} } = {}) {
  const calls = [];
  const f = async (url, opts = {}) => {
    calls.push(url);
    if (url.startsWith('https://cloudflare-dns.com')) { const q = new URL(url).searchParams; const k = q.get('name') + ' ' + q.get('type'); return new Response(JSON.stringify(dns[k] || { Status: 0, AD: false }), { status: 200 }); }
    if (url.startsWith('https://api.wordpress.org/core')) return new Response(JSON.stringify({ offers: [{ current: '7.2' }, { current: '7.1.4' }, { current: '6.9.9' }] }));
    if (url.startsWith('https://api.wordpress.org/plugins')) { const slug = decodeURIComponent(url).match(/slug\]=([^&]+)/)[1]; const r = routes['wporg:' + slug]; return new Response(JSON.stringify(r || { error: 'Plugin not found.' })); }
    if (url.startsWith('https://crt.sh')) return new Response(JSON.stringify([{ not_after: new Date(Date.now() + 40 * 864e5).toISOString().slice(0, 19) }]));
    const key = (opts.method || 'GET') + ' ' + url, r = routes[key] || routes[url];
    if (!r) return new Response('Not found', { status: 404 });
    return new Response(r.body ?? '', { status: r.status || 200, headers: r.headers || {} });
  };
  f.calls = calls; return f;
}
const H = 'https://ex.test';
const insecureSite = {
  'http://ex.test/': { status: 200, body: 'plain' },
  [H + '/']: { headers: { server: 'Apache/2.4.1', 'x-powered-by': 'PHP/7.4.3', 'set-cookie': 'sid=1; path=/' }, body: '<meta name="generator" content="WordPress 6.1.1"><link href="/wp-content/plugins/old-plug/a.css?ver=1.0"><script src="http://cdn.x/a.js"></script><script src="https://coinhive.com/lib.js"></script><div style="display:none"><a href="x">cheap viagra</a></div><b>Warning</b>: Undefined variable in /var/www/x.php' },
  [H + '/readme.html']: { body: '<h1>WordPress</h1> Version 6.1.1' },
  [H + '/wp-config.php.bak']: { status: 206, body: "<?php define('DB_NAME','x'); define('DB_PASSWORD','secret');" },
  [H + '/.git/HEAD']: { body: 'ref: refs/heads/main' },
  [H + '/wp-content/uploads/']: { body: '<title>Index of /wp-content/uploads</title>' },
  [H + '/wp-json/wp/v2/users']: { body: '[{"slug":"admin"},{"slug":"editor"}]' },
  [H + '/?author=1']: { status: 301, headers: { location: H + '/author/admin/' } },
  [H + '/wp-sitemap-users-1.xml']: { body: '<loc>https://ex.test/author/admin/</loc>' },
  [H + '/wp-login.php']: { body: '<input id="user_login">' },
  ['POST ' + H + '/xmlrpc.php']: { body: '<methodResponse><string>system.multicall</string></methodResponse>' },
  [H + '/wp-json/']: { body: '{"namespaces":["wp/v2","wp-file-manager/v1"]}' },
  'wporg:old-plug': { version: '3.0', last_updated: '2020-01-01 10:00am GMT', closed: false },
};

test('validate blocks internal hosts and IPs', () => {
  for (const bad of ['localhost', '127.0.0.1', '10.0.0.1', 'intranet.local', 'x.test', 'a.b:8080', 'user:pw@site.com']) assert.ok(validate(bad).error, bad);
  assert.equal(validate('Example.COM').host, 'example.com');
});
test('isPublicIp', () => { for (const ip of ['10.1.1.1', '192.168.0.1', '172.16.5.5', '169.254.1.1', '100.64.0.1', '127.0.0.1', '::1', 'fd00::1']) assert.equal(isPublicIp(ip), false, ip); assert.equal(isPublicIp('8.8.8.8'), true); });
test('parseAssets finds plugins with versions and themes', () => { const a = parseAssets('<link href="/wp-content/plugins/foo/x.css?ver=1.2.3"><script src="/wp-content/themes/bar/y.js">'); assert.deepEqual(a.plugins, [{ slug: 'foo', ver: '1.2.3' }]); assert.equal(a.themes[0].slug, 'bar'); });
test('coreVersionHints reads meta, feed, readme, assets', () => { const h = coreVersionHints('<meta name="generator" content="WordPress 6.4.2"><script src="/wp-includes/js/x.js?ver=6.4.2">', '<generator>https://wordpress.org/?v=6.4.2</generator>', 'Version 6.4.2'); assert.equal(h.length, 4); });
test('parseHsts', () => { assert.deepEqual(parseHsts('max-age=31536000; includeSubDomains; preload'), { age: 31536000, sub: true, preload: true }); assert.equal(parseHsts(''), null); });
test('cookieFlags', () => { const c = cookieFlags(['a=1; Secure; HttpOnly; SameSite=Lax', 'b=2']); assert.equal(c[0].secure && c[0].httponly && c[0].samesite === 'Lax', true); assert.equal(c[1].secure, false); });
test('hiddenSpam', () => { assert.equal(hiddenSpam('<div style="display:none"><a href="#">casino bonus</a></div>').length, 1); assert.equal(hiddenSpam('<div style="display:none">menu</div>').length, 0); });
test('scoreOf weights severity and grades', () => { const s = scoreOf([finding({ id: 'a', status: 'fail', severity: 'critical' }), finding({ id: 'b', status: 'warn', severity: 'low' }), finding({ id: 'c', status: 'unknown' })]); assert.equal(s.score, 72); assert.equal(s.grade, 'C'); assert.equal(s.top5[0].id, 'a'); });
test('unknown never counts as pass', () => { const f = finding({ id: 'x', status: 'unknown', reason: 'timeout' }); assert.equal(f.detail, 'Could not check: timeout'); assert.equal(f.severity, 'none'); });

test('insecure site: every check reports the real issue', async () => {
  const f = mockFetch(insecureSite);
  const r = await scan('ex.test', { fetchImpl: f });
  const by = Object.fromEntries(r.checks.map(c => [c.id, c]));
  assert.equal(by.https_redirect.status, 'fail');
  assert.equal(by.hsts.status, 'fail');
  assert.equal(by.mixed.status, 'warn');
  assert.equal(by.csp.status, 'fail'); assert.equal(by.xfo.status, 'fail');
  assert.equal(by.server_leak.status, 'warn'); assert.equal(by.php_eol.status, 'fail');
  assert.equal(by.cookies.status, 'warn');
  assert.equal(by.core_version.status, 'fail'); assert.equal(by.core_version.severity, 'medium');
  assert.equal(by.readme.status, 'warn');
  assert.equal(by['plugin_abandoned_old-plug'].status, 'warn'); assert.equal(by['plugin_outdated_old-plug'].status, 'warn');
  assert.equal(by['file_wp_config_php_bak'].severity, 'critical'); assert.ok(!by['file_wp_config_php_bak'].evidence.detail.includes('secret'), 'password masked');
  assert.equal(by['file_git_HEAD'].severity, 'high');
  assert.equal(by.listing_uploads.status, 'fail');
  assert.equal(by.rest_users.status, 'fail'); assert.equal(by.author_enum.status, 'fail'); assert.equal(by.sitemap_users.status, 'fail');
  assert.equal(by.login.status, 'warn');
  assert.equal(by.xmlrpc.severity, 'high');
  assert.equal(by.debug_display.status, 'fail'); assert.equal(by.rest_index.status, 'warn');
  assert.equal(by.bad_scripts.status, 'fail'); assert.equal(by.spam_links.status, 'fail');
  assert.equal(by.safe_browsing.status, 'unknown');
  assert.ok(r.requests <= MAX_REQ, 'request budget');
  assert.ok(f.calls.filter(u => u.includes('ex.test')).length <= MAX_REQ);
  assert.equal(r.grade, 'F');
  for (const c of r.checks) if (c.status === 'fail' || c.status === 'warn') { assert.ok(c.why, c.id + ' why'); assert.ok(c.fix, c.id + ' fix'); assert.ok(c.evidence?.url, c.id + ' evidence'); }
});

test('hardened site passes and DNS checks read records', async () => {
  const sec = { 'strict-transport-security': 'max-age=31536000; includeSubDomains', 'content-security-policy': "default-src 'self'; frame-ancestors 'self'", 'x-content-type-options': 'nosniff', 'referrer-policy': 'strict-origin', 'permissions-policy': 'camera=()', 'cf-ray': '1' };
  const f = mockFetch({ 'http://ok.test/': { status: 301, headers: { location: 'https://ok.test/' } }, 'https://ok.test/': { headers: sec, body: '<p>hi</p>' }, 'https://ok.test/wp-json/wp/v2/users': { status: 401, body: '{}' } },
    { dns: { 'ok.test TXT': { Answer: [{ data: '"v=spf1 include:_spf.google.com -all"' }] }, '_dmarc.ok.test TXT': { Answer: [{ data: '"v=DMARC1; p=reject"' }] }, 'ok.test A': { AD: true, Answer: [{ data: '1.1.1.1' }] } } });
  const r = await scan('ok.test', { fetchImpl: f });
  const by = Object.fromEntries(r.checks.map(c => [c.id, c]));
  for (const id of ['https_redirect', 'hsts', 'csp', 'xfo', 'xcto', 'refpol', 'permpol', 'rest_users', 'spf', 'dmarc', 'dnssec', 'waf', 'files']) assert.equal(by[id].status, 'pass', id);
  assert.equal(r.grade, 'A');
});

test('bot-check page returns could-not-check, not pass', async () => {
  const f = mockFetch({ 'https://bot.test/': { body: '<script src="/aes.js"></script>' } });
  const r = await scan('bot.test', { fetchImpl: f });
  assert.equal(r.checks.at(-1).status, 'unknown'); assert.equal(r.score, 100 - 0); assert.ok(!r.checks.some(c => c.status === 'pass' && c.id !== 'https_redirect'));
});

test('real fixtures have the documented shape', async () => {
  const fs = await import('fs');
  for (const f of fs.readdirSync(new URL('./fixtures/', import.meta.url))) {
    const j = JSON.parse(fs.readFileSync(new URL('./fixtures/' + f, import.meta.url)));
    assert.ok(j.grade && Number.isInteger(j.score) && j.requests <= MAX_REQ, f);
    for (const c of j.checks) assert.ok(['pass', 'warn', 'fail', 'info', 'unknown'].includes(c.status) && c.detail !== undefined, f + ' ' + c.id);
  }
});
