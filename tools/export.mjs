// Boots the local WordPress (Playground CLI), crawls it and writes a static copy to dist/.
//
//   npm run export                 start WordPress, crawl, stop it again
//   FZ_ORIGIN=http://127.0.0.1:9400 npm run export   crawl a WordPress that is already running
//   FZ_BASE=/ npm run export       base path of the published site (default /forrozin-website/)
import { spawn } from 'node:child_process';
import { mkdir, writeFile, rm, readFile, readdir, stat } from 'node:fs/promises';
import { dirname, join, relative, isAbsolute, posix } from 'node:path';
import { fileURLToPath } from 'node:url';
import { zipSync } from 'fflate';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const DIST = join(ROOT, 'dist');
const PORT = 9400;
const ORIGIN = (process.env.FZ_ORIGIN || `http://127.0.0.1:${PORT}`).replace(/\/$/, '');
const BASE = ('/' + (process.env.FZ_BASE || '/forrozin-website/') + '/').replace(/\/{2,}/g, '/'); // always "/…/"
const START_PAGES = ['/', '/neuigkeiten/', '/ueber-uns/'];
const SKIP = [/^\/wp-admin/, /^\/wp-login\.php/, /^\/wp-json/, /^\/xmlrpc\.php/, /\/feed\/?$/, /^\/wp-sitemap/, /^\/author\//, /^\/comments\//, /^\/\?/];
const ASSET = /\.(css|js|mjs|woff2?|ttf|otf|png|jpe?g|gif|webp|avif|svg|ico|json|txt|pdf|mp3|mp4|webm|zip)$/i;

const log = (...a) => console.log('[export]', ...a);

/* ---------- WordPress ---------- */
async function waitFor(url, ms) {
  const until = Date.now() + ms;
  while (Date.now() < until) {
    try {
      const r = await fetch(url, { redirect: 'manual' });
      if (r.status === 200) return true;
    } catch { /* not up yet */ }
    await new Promise((res) => setTimeout(res, 1000));
  }
  return false;
}

async function startWordPress() {
  const cli = join(ROOT, 'node_modules', '@wp-playground', 'cli', 'wp-playground.js');
  const args = ['--require', join(ROOT, 'tools', 'localhost-only.cjs'), cli, 'server', `--port=${PORT}`, // reachable from this computer only
    "--mount=./theme/forrozin:/wordpress/wp-content/themes/forrozin",
    "--mount=./plugin/forrozin-kurse:/wordpress/wp-content/plugins/forrozin-kurse",
    "--blueprint=./blueprint/local.json"];
  log('starting WordPress (Playground CLI)…');
  const child = spawn(process.execPath, args, { cwd: ROOT, stdio: ['ignore', 'pipe', 'pipe'] });
  let out = '';
  child.stdout.on('data', (d) => { out += d; });
  child.stderr.on('data', (d) => { out += d; });
  // Playground answers HTTP before the blueprint (seed) has finished; wait for its "Ready!" line.
  const until = Date.now() + 240000;
  while (!out.includes('Ready!') && child.exitCode === null && Date.now() < until) await new Promise((r) => setTimeout(r, 500));
  const ok = out.includes('Ready!') && await waitFor(ORIGIN + '/', 30000);
  if (!ok) {
    child.kill();
    throw new Error('WordPress did not start, or its setup (blueprint, seed) failed:\n' + out.slice(-3000));
  }
  // A seed that failed must stop the build, not ship a half-empty showcase.
  // (The seed itself fails its step on any problem, which stops Playground before "Ready!"; this is a second net.)
  if (/Fehler bei|Fatal error|Parse error|Uncaught |demo content has problems/.test(out)) {
    child.kill();
    throw new Error('the demo content (seed) reported an error:\n' + out.slice(-3000));
  }
  log('WordPress is up');
  return child;
}

/* ---------- URL handling ---------- */
const originRe = ORIGIN.replace(/[.*+?^${}()|[\]\\/]/g, '\\$&');
const originEscRe = ORIGIN.replace(/\//g, '\\/').replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

function toLocalPath(u) {
  try {
    const url = new URL(u, ORIGIN + '/');
    if (url.origin !== ORIGIN) return null;
    return url.pathname + url.search;
  } catch {
    return null;
  }
}

/** Where a crawled path is saved; null if it would land outside dist/ (e.g. an encoded "..%2F"). */
function filePathFor(pathname, isPage) {
  let clean;
  try { clean = decodeURIComponent(pathname.split('?')[0]); } catch { return null; }
  const out = isPage ? join(DIST, clean, clean.endsWith('.html') ? '' : 'index.html') : join(DIST, clean);
  const rel = relative(DIST, out);
  return rel && !rel.startsWith('..') && !isAbsolute(rel) ? out : null;
}

/** Every same-origin URL mentioned in a text file (HTML attributes, CSS url(), JSON-escaped URLs). */
function findUrls(text, baseUrl) {
  const found = new Set();
  const add = (raw) => {
    if (!raw || raw.startsWith('data:') || raw.startsWith('#') || raw.startsWith('mailto:')) return;
    const local = toLocalPath(raw.replace(/\\\//g, '/').replace(/&amp;/g, '&'));
    if (local !== null) found.add(local);
  };
  for (const m of text.matchAll(/\b(?:href|src|action)\s*=\s*["']([^"']+)["']/g)) add(m[1]);
  for (const m of text.matchAll(/\bsrcset\s*=\s*["']([^"']+)["']/g)) m[1].split(',').forEach((s) => add(s.trim().split(/\s+/)[0]));
  for (const m of text.matchAll(/url\(\s*["']?([^"')]+)["']?\s*\)/g)) add(new URL(m[1], baseUrl).href);
  for (const m of text.matchAll(new RegExp(originEscRe + '(\\\\/[^"\'\\s<>]*)', 'g'))) add(ORIGIN + m[1].replace(/\\\//g, '/'));
  for (const m of text.matchAll(new RegExp(originRe + '(/[^"\'\\s<>)]*)', 'g'))) add(ORIGIN + m[1]);
  return found;
}

/** Relative imports inside JS modules (import "./x.js", import("../y.js")). */
function findJsImports(text, baseUrl) {
  const found = new Set();
  for (const m of text.matchAll(/(?:from|import)\s*\(?\s*["'](\.{1,2}\/[^"']+)["']/g)) {
    const local = toLocalPath(new URL(m[1], baseUrl).href);
    if (local) found.add(local);
  }
  return found;
}

function rewrite(text) {
  return text
    // root-relative links written in templates ("/neuigkeiten/") → under the base path
    .replace(/\b(href|src|action)=(["'])\/(?!\/)/g, `$1=$2${BASE}`)
    .replace(new RegExp(originRe + '/?', 'g'), BASE)
    .replace(new RegExp(originEscRe + '(\\\\/)?', 'g'), BASE.replace(/\//g, '\\/'));
}

function cleanHtml(html) {
  return html
    .replace(/<link[^>]+rel=["'](?:alternate|EditURI|shortlink|dns-prefetch|https:\/\/api\.w\.org\/|pingback)["'][^>]*>\s*/g, '')
    .replace(/<link[^>]+type=["']application\/(?:rss|atom)\+xml["'][^>]*>\s*/g, '');
}

/* ---------- crawl ---------- */
async function crawl() {
  const pages = new Set(), assets = new Set(), errors = [];
  const queue = [...START_PAGES];
  const linkedFrom = new Map();

  const enqueue = (p, from) => {
    const path = p.split('#')[0];
    if (!path || SKIP.some((re) => re.test(path))) return;
    const isAsset = ASSET.test(path.split('?')[0]);
    if (isAsset) { if (!assets.has(path)) { assets.add(path); assetQueue.push(path); } return; }
    if (path.includes('?')) return; // query pages (search, preview) don't exist statically
    if (!pages.has(path) && !queue.includes(path)) { queue.push(path); linkedFrom.set(path, from); }
  };
  const assetQueue = [];

  while (queue.length) {
    const path = queue.shift();
    if (pages.has(path)) continue;
    pages.add(path);
    const res = await fetch(ORIGIN + path, { redirect: 'manual' });
    if (res.status !== 200) {
      errors.push(`${res.status} ${path} (linked from ${linkedFrom.get(path) || 'start'})`);
      continue;
    }
    const html = await res.text();
    const php = html.match(PHP_PROBLEM);
    if (php) errors.push(`PHP problem on ${path}: ${php[0]}`);
    for (const u of findUrls(html, ORIGIN + path)) enqueue(u, path);
    const out = filePathFor(path, true);
    if (!out) { errors.push(`unsafe path ${path} (page)`); continue; }
    await mkdir(dirname(out), { recursive: true });
    await writeFile(out, rewrite(cleanHtml(html)));
    log('page ', path);
  }

  while (assetQueue.length) {
    const path = assetQueue.shift();
    const res = await fetch(ORIGIN + path, { redirect: 'manual' }); // a redirect would save an HTML page as an image or script
    if (res.status !== 200) { errors.push(`${res.status} ${path} (asset)`); continue; }
    const out = filePathFor(path, false);
    if (!out) { errors.push(`unsafe path ${path} (asset)`); continue; }
    await mkdir(dirname(out), { recursive: true });
    const ext = path.split('?')[0].split('.').pop().toLowerCase();
    if (['css', 'js', 'mjs', 'json', 'svg', 'txt'].includes(ext)) {
      const text = await res.text();
      const extra = ext === 'css' ? findUrls(text, ORIGIN + path) : ext === 'js' || ext === 'mjs' ? findJsImports(text, ORIGIN + path) : new Set();
      for (const u of extra) enqueue(u, path);
      await writeFile(out, rewrite(text));
    } else {
      await writeFile(out, Buffer.from(await res.arrayBuffer()));
    }
  }

  // 404 page: GitHub Pages serves dist/404.html for any missing path.
  const nf = await fetch(ORIGIN + '/diese-seite-gibt-es-nicht/');
  if (nf.status !== 404) errors.push(`404 page returned ${nf.status}`);
  const nfHtml = await nf.text();
  if (PHP_PROBLEM.test(nfHtml)) errors.push('PHP problem on the 404 page');
  await writeFile(join(DIST, '404.html'), rewrite(cleanHtml(nfHtml)));

  return { pages, assets, errors };
}

/* ---------- extras ---------- */
async function addDir(files, dir, prefix) {
  for (const name of await readdir(dir)) {
    const full = join(dir, name);
    if ((await stat(full)).isDirectory()) await addDir(files, full, posix.join(prefix, name));
    else files[posix.join(prefix, name)] = new Uint8Array(await readFile(full));
  }
}

async function extras() {
  await writeFile(join(DIST, 'robots.txt'), 'User-agent: *\nDisallow: /\n');
  await writeFile(join(DIST, '.nojekyll'), '');
  const blueprint = await readFile(join(ROOT, 'blueprint', 'web.json'), 'utf8');
  const bp = JSON.parse(blueprint); // a syntax error stops the build here instead of breaking "Selbst ausprobieren"
  if (!Array.isArray(bp.steps) || !bp.steps.length) throw new Error('blueprint/web.json has no steps');
  await writeFile(join(DIST, 'blueprint.json'), blueprint);
  // Each zip holds one top-level folder, as WordPress expects for an upload ("forrozin/…", "forrozin-kurse/…").
  const zips = [['forrozin-theme.zip', 'theme/forrozin', 'forrozin'], ['forrozin-kurse.zip', 'plugin/forrozin-kurse', 'forrozin-kurse']];
  for (const [name, dir, prefix] of zips) {
    const files = {};
    await addDir(files, join(ROOT, ...dir.split('/')), prefix);
    await writeFile(join(DIST, name), zipSync(files, { level: 9 }));
  }
  // "Selbst ausprobieren" downloads these zips from the published site: every one it names must be built.
  const problems = [];
  for (const url of blueprint.match(/https?:\/\/[^"\s]+\.zip/g) || []) {
    const name = url.split('/').pop();
    try { await stat(join(DIST, name)); } catch { problems.push(`blueprint/web.json needs ${name}, which the export does not build`); }
  }
  // The plugin has to be installed before the seed runs (the seed fills in its courses and events).
  const at = (s) => bp.steps.findIndex((x) => x.step === s);
  if (at('installPlugin') < 0 || at('installPlugin') > at('runPHP')) problems.push('blueprint/web.json: installPlugin must come before the seed (runPHP)');
  return problems;
}

async function leftovers(dir, hits = []) {
  for (const name of await readdir(dir)) {
    const full = join(dir, name);
    if ((await stat(full)).isDirectory()) await leftovers(full, hits);
    else if (/\.(html|css|js|mjs|json)$/.test(name)) {
      const text = await readFile(full, 'utf8');
      if (text.includes('127.0.0.1') || text.includes('localhost:' + PORT)) hits.push(relative(DIST, full));
    }
  }
  return hits;
}

/* ---------- sanity: is this really the showcase, with content? ---------- */
const MUST_HAVE = ['/', '/kurse/', '/neuigkeiten/', '/ueber-uns/', '/events/festival-2026/', '/events/weihnachtsfeier-2026/'];
// PHP errors in a page, with or without HTML formatting
const PHP_PROBLEM = /(Fatal error|Parse error|Warning|Notice|Deprecated)(<\/b>)?: .{0,300}? in (<b>)?\/wordpress\/|There has been a critical error/;

async function sanity(pages) {
  const problems = [];
  for (const p of MUST_HAVE) if (!pages.has(p)) problems.push('page missing: ' + p);
  let home = '';
  try { home = await readFile(join(DIST, 'index.html'), 'utf8'); } catch { return problems.concat('index.html was not written'); }
  if (!home.includes('/themes/forrozin/')) problems.push('homepage does not use the forrozin theme');
  const m = home.match(/<script id="fz-data"[^>]*>([\s\S]*?)<\/script>/);
  if (!m) return problems.concat('homepage has no #fz-data');
  try {
    const d = JSON.parse(m[1]);
    if (!d.courses || d.courses.length < 3) problems.push('homepage data has ' + (d.courses || []).length + ' courses');
    if (!d.specials || d.specials.length < 2) problems.push('homepage data has ' + (d.specials || []).length + ' events');
  } catch (e) {
    problems.push('#fz-data is not valid JSON: ' + e.message);
  }
  // Flyers: the seed imports them silently, so check the result. Every flyer image must exist in dist/.
  try {
    const fest = await readFile(join(DIST, 'events', 'festival-2026', 'index.html'), 'utf8');
    const imgs = [...fest.matchAll(/<a class="flyer-img" href="([^"]+)"/g)].map((x) => x[1]);
    if (imgs.length < 2) problems.push('festival page shows ' + imgs.length + ' flyers');
    for (const src of imgs) {
      const rel = src.startsWith(BASE) ? src.slice(BASE.length) : null;
      if (!rel) { problems.push('flyer outside the site: ' + src); continue; }
      try { await stat(join(DIST, ...rel.split('/'))); } catch { problems.push('flyer missing in dist/: ' + rel); }
    }
  } catch {
    problems.push('festival page was not written');
  }
  return problems;
}

/* ---------- main ---------- */
let child = null;
try {
  if (!process.env.FZ_ORIGIN) child = await startWordPress();
  await rm(DIST, { recursive: true, force: true });
  await mkdir(DIST, { recursive: true });
  const { pages, assets, errors } = await crawl();
  errors.push(...await extras());
  errors.push(...await sanity(pages));
  const hits = await leftovers(DIST);
  if (hits.length) errors.push('local URLs left in: ' + hits.join(', '));
  log(`${pages.size} pages, ${assets.size} assets → dist/ (base ${BASE})`);
  if (errors.length) {
    console.error('[export] problems:\n  ' + errors.join('\n  '));
    process.exitCode = 1;
  }
} catch (e) {
  console.error('[export] failed:', e.message);
  process.exitCode = 1;
} finally {
  if (child) child.kill();
}
