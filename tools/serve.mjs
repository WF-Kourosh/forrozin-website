// Serves dist/ the way GitHub Pages will: under the base path, with 404.html for missing pages.
//   npm run preview   → http://127.0.0.1:4173/forrozin-website/
import { createServer } from 'node:http';
import { readFile, stat } from 'node:fs/promises';
import { join, extname, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const DIST = join(dirname(fileURLToPath(import.meta.url)), '..', 'dist');
const BASE = process.env.FZ_BASE || '/forrozin-website/';
const PORT = Number(process.env.PORT || 4173);
const TYPES = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.mjs': 'text/javascript', '.json': 'application/json',
  '.svg': 'image/svg+xml', '.png': 'image/png', '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg', '.webp': 'image/webp', '.woff2': 'font/woff2', '.woff': 'font/woff',
  '.ico': 'image/x-icon', '.txt': 'text/plain', '.zip': 'application/zip' };

async function file(p) {
  try {
    const s = await stat(p);
    if (s.isDirectory()) return file(join(p, 'index.html'));
    return { body: await readFile(p), type: TYPES[extname(p)] || 'application/octet-stream' };
  } catch {
    return null;
  }
}

createServer(async (req, res) => {
  const path = decodeURIComponent(new URL(req.url, 'http://x').pathname);
  if (path === '/' || path + '/' === BASE) { res.writeHead(302, { location: BASE }); return res.end(); }
  const found = path.startsWith(BASE) && !path.includes('..') ? await file(join(DIST, path.slice(BASE.length))) : null;
  if (found) { res.writeHead(200, { 'content-type': found.type }); return res.end(found.body); }
  const nf = await file(join(DIST, '404.html'));
  res.writeHead(404, { 'content-type': 'text/html; charset=utf-8' });
  res.end(nf ? nf.body : 'Not found');
}).listen(PORT, '127.0.0.1', () => console.log(`Preview: http://127.0.0.1:${PORT}${BASE}`));
