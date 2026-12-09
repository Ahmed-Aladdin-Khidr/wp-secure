import { scan } from '../src/engine.js';
import fs from 'fs';
for (const h of process.argv.slice(2)) {
  const t = Date.now(); const r = await scan(h);
  fs.writeFileSync(`test/fixtures/${h}.json`, JSON.stringify(r, null, 1));
  console.log(`${h}: ${r.grade} ${r.score} req=${r.requests} ${(Date.now() - t) / 1000}s | ` + r.checks.filter(c => c.status !== 'pass').map(c => `${c.status}/${c.severity}:${c.id}`).join(' '));
}
