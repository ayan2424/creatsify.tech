// Read-only probes. The scheduler may alert on a nonzero exit or on the transition events.
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';
import { connect } from 'node:tls';
import { fileURLToPath } from 'node:url';
import { dirname, join, resolve } from 'node:path';
import { mkdir, readFile, rename, writeFile } from 'node:fs/promises';
import { homedir } from 'node:os';

const root = dirname(dirname(fileURLToPath(import.meta.url)));
const run = promisify(execFile);
const origin = 'https://www.creatsify.tech';

export function transitions(previous, checks) {
  const events = [];
  for (const [key, ok] of Object.entries(checks)) {
    if (!ok && previous[key] !== false) events.push('ALERT ' + key);
    if (ok && previous[key] === false) events.push('RECOVERED ' + key);
  }
  return events;
}

export async function probe(url, inspect, request = fetch) {
  try {
    const response = await request(url, {redirect: 'manual', signal: AbortSignal.timeout(12000)});
    try {
      return response.status === 200 && Boolean(await inspect(response));
    } finally {
      if (!response.bodyUsed) await response.body?.cancel();
    }
  } catch { return false; }
}

export function validLifetime(expiry, now = Date.now()) {
  return Date.parse(expiry) - now > 14 * 86400000;
}

function certificate(host) {
  return new Promise(resolve => {
    const socket = connect({host, port: 443, servername: host, rejectUnauthorized: true});
    const timeout = setTimeout(() => finish({tlsHandshake:false}), 10000);
    function finish(ok) { clearTimeout(timeout); socket.destroy(); resolve(ok); }
    socket.once('secureConnect', () => finish({tlsHandshake:socket.authorized, tlsLifetime:validLifetime(socket.getPeerCertificate().valid_to)}));
    socket.once('error', () => finish({tlsHandshake:false}));
  });
}

export async function publicChecks(request = fetch, expectedTree) {
  const paths = ['/', '/services', '/portfolio', '/software', '/contact', '/support', '/admin/login', '/client'];
  const checks = {};
  // Keep the origin load small even when the site is slow.
  for (let i = 0; i < paths.length; i += 3) {
    await Promise.all(paths.slice(i,i+3).map(async path => {
      checks[path] = await probe(origin + path, async r =>
        r.headers.get('content-type')?.includes('text/html') && (await r.text()).includes('/_next/static/'), request);
    }));
  }
  checks.publicApi = await probe(origin + '/api/v1/home', async r => {
    const data = await r.json();
    return data.success && data.site?.name && Array.isArray(data.projects);
  }, request);
  checks.release = await probe(origin + '/release', async r => {
    const {frontend} = await r.json();
    return /^[a-f0-9]{40}$/.test(frontend) && (!expectedTree || frontend === expectedTree);
  }, request);
  return checks;
}

async function main() {
  const remote = process.argv.includes('--public');
  const checks = {};
  let optional = {}, tree;
  if (!remote) {
    try {
      tree = (await run('git', ['rev-parse','HEAD:frontend'], {cwd:root, timeout:5000})).stdout.trim();
      checks.checkout = /^[a-f0-9]{40}$/.test(tree);
    } catch { checks.checkout = false; }
    try {
      const {stdout} = await run(process.env.PHP_BIN || 'php', ['tools/monitor.php'], {cwd:root, timeout:15000});
      const result = JSON.parse(stdout);
      if (typeof result.checks?.database !== 'boolean') throw new Error();
      Object.assign(checks, result.checks);
      optional = result.optional;
    } catch { checks.php = false; }
    checks.node = await probe('http://127.0.0.1:3010/release', async r => (await r.json()).frontend === tree && !!tree);
  }
  const [site,tls] = await Promise.all([publicChecks(fetch,tree),certificate(new URL(origin).hostname)]);
  Object.assign(checks, site, tls);
  const dir = join(homedir(), '.local', 'state', 'creatsify');
  await mkdir(dir, {recursive:true,mode:0o700});
  const file = join(dir, remote ? 'public-health.json' : 'health.json');
  let previous = {};
  try { previous = JSON.parse(await readFile(file,'utf8')).checks || {}; }
  catch (error) { if (error.code !== 'ENOENT') throw error; }
  const events = transitions(previous,checks);
  const json = JSON.stringify({at:new Date().toISOString(),checks,optional,events});
  const tmp = file + '.' + process.pid;
  await writeFile(tmp,json + '\n',{flag:'wx',mode:0o600});
  await rename(tmp,file);
  console.log(json);
  for (const event of events) console.error(event);
  if (Object.values(checks).includes(false)) process.exitCode = 1;
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  main().catch(() => { console.error('ALERT monitor execution failed'); process.exitCode = 2; });
}
