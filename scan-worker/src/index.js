import { scan } from './engine.js';
export { scan };
const BAD_HOST = /(^|\.)(localhost|local|internal|lan|home|corp|test|invalid)$/;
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

export { isPublicIp };
async function resolves(host) {
  const ips = [];
  for (const t of ['A', 'AAAA']) {
    const r = await fetch(`https://cloudflare-dns.com/dns-query?name=${encodeURIComponent(host)}&type=${t}`, { headers: { accept: 'application/dns-json' } });
    const j = await r.json();
    for (const a of j.Answer || []) if (a.type === 1 || a.type === 28) ips.push(a.data);
  }
  return ips;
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
    const out = Response.json(await scan(v.host, { env }), { headers: { 'cache-control': 'max-age=60' } });
    await cache.put(key, out.clone());
    return out;
  },
};
