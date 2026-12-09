// Renders original blog art (featured 1200x675 + in-post diagrams) to WebP with Playwright. No external images.
import { createRequire } from 'module'; import fs from 'fs';
const require = createRequire('/Users/zimozi/Repos/blog-static-migration/package.json');
const { chromium } = require('playwright');
const out = new URL('../../wp-secure-site/assets/blog/', import.meta.url).pathname; fs.mkdirSync(out, { recursive: true });
const mark = fs.readFileSync(new URL('../../wp-secure-site/assets/brand/mark.svg', import.meta.url), 'utf8');
const base = `*{margin:0;box-sizing:border-box}body{width:1200px;height:675px;font-family:Georgia,serif;background:radial-gradient(ellipse at 70% 20%,#2a2370,#0b0b2b 70%);color:#fff;position:relative;overflow:hidden}
.st{position:absolute;inset:0;background-image:radial-gradient(1.5px 1.5px at 10% 20%,#fff,transparent),radial-gradient(1px 1px at 30% 70%,#fff,transparent),radial-gradient(1.5px 1.5px at 80% 30%,#f6d58a,transparent),radial-gradient(1px 1px at 60% 85%,#fff,transparent),radial-gradient(1px 1px at 90% 60%,#fff,transparent),radial-gradient(1.5px 1.5px at 45% 15%,#fff,transparent);background-size:400px 300px}
.tent{position:absolute;left:0;right:0;bottom:0;height:90px;background:#fbf6ea;clip-path:path('M0 90V80C300 80 480 60 560 22 580 11 590 0 600 0s20 11 40 22c80 38 260 58 560 58v10z')}
.frame{position:absolute;inset:28px;border:1.5px solid #e7b54a66;border-radius:50% 50% 18px 18px/60px 60px 18px 18px}
.k{position:absolute;left:90px;top:150px;width:560px}.k small{font:600 18px Arial;letter-spacing:.2em;color:#2dd4bf;text-transform:uppercase}.k h1{font-size:58px;line-height:1.1;margin-top:16px}.k h1 b{color:#f6d58a;font-weight:inherit}
.m{position:absolute;right:120px;top:150px;width:300px;height:300px;filter:drop-shadow(0 0 40px #2dd4bf66)}.m svg{width:100%;height:100%}
.ic{position:absolute;right:90px;top:380px;background:#1b1b4d;border:1.5px solid #e7b54a;border-radius:16px;padding:14px 20px;font:600 22px Arial;color:#f6d58a}`;
const posts = [
  ['headers', 'Security headers', 'The 6 <b>security headers</b> every WordPress site needs', 'CSP · HSTS · XFO'],
  ['users', 'User enumeration', 'Stop WordPress <b>user enumeration</b>', '/?author=1 → 403'],
  ['files', 'Exposed files', 'The WordPress <b>exposed files</b> checklist', '.env · .git · .bak'],
];
const b = await chromium.launch({ channel: 'chrome' }); const p = await b.newPage({ viewport: { width: 1200, height: 675 } });
for (const [slug, kick, title, chip] of posts) {
  await p.setContent(`<style>${base}</style><div class="st"></div><div class="frame"></div><div class="k"><small>${kick}</small><h1>${title}</h1></div><div class="m">${mark}</div><div class="ic">${chip}</div><div class="tent"></div>`);
  await p.screenshot({ path: `${out}${slug}.png` });
  await p.setViewportSize({ width: 1200, height: 630 }); await p.screenshot({ path: out + `../og/post-${slug}.jpg`, type: 'jpeg', quality: 85 }); await p.setViewportSize({ width: 1200, height: 675 });
}
// in-post diagrams (light, parchment)
const dia = `*{margin:0;box-sizing:border-box}body{width:1200px;height:600px;background:#fbf6ea;font-family:Arial;color:#1c1a3a;padding:50px 60px}h2{font:700 34px Georgia;margin-bottom:28px}
.row{display:flex;gap:22px;align-items:stretch}.c{flex:1;background:#fffdf7;border:1.5px solid #e8dcc0;border-radius:50% 50% 14px 14px/34px 34px 14px 14px;padding:42px 22px 22px;text-align:center}
.c b{display:block;font:700 22px Georgia;margin-bottom:10px}.c p{font-size:17px;line-height:1.45;color:#3d3a5c}.c code{display:block;margin-top:12px;font:15px Menlo,monospace;background:#1b1b4d;color:#f6d58a;padding:8px;border-radius:8px}
.ar{align-self:center;font-size:40px;color:#8a5a00}.bad{border-color:#be123c}.good{border-color:#047857}`;
const d = [
  ['headers-diagram', 'How a browser uses your headers', `<div class="c"><b>1. Request</b><p>Visitor opens your page.</p><code>GET / HTTP/2</code></div><div class="ar">→</div><div class="c"><b>2. Response</b><p>Your server adds the rules.</p><code>Strict-Transport-Security</code></div><div class="ar">→</div><div class="c good"><b>3. Browser</b><p>Blocks framing, sniffing and downgrades.</p><code>X-Frame-Options: SAMEORIGIN</code></div>`],
  ['users-diagram', 'Before and after hiding usernames', `<div class="c bad"><b>Before</b><p>Anyone can list your users.</p><code>/wp-json/wp/v2/users → admin</code></div><div class="ar">→</div><div class="c good"><b>After</b><p>Visitors get nothing useful.</p><code>/wp-json/wp/v2/users → 401</code></div>`],
  ['files-diagram', 'Files that should never be public', `<div class="c bad"><b>Config backups</b><p>Database passwords in plain text.</p><code>wp-config.php.bak</code></div><div class="c bad"><b>Source control</b><p>Your whole codebase history.</p><code>.git/HEAD</code></div><div class="c bad"><b>Logs and tools</b><p>Paths, errors, admin tools.</p><code>debug.log · adminer.php</code></div>`],
];
await p.setViewportSize({ width: 1200, height: 600 });
for (const [slug, h, row] of d) { await p.setContent(`<style>${dia}</style><h2>${h}</h2><div class="row">${row}</div>`); await p.screenshot({ path: `${out}${slug}.png` }); }
await b.close(); console.log('ok');
