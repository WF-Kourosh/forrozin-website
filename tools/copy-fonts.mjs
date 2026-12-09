// Copies the self-hosted font files from @fontsource into the theme (DSGVO: no Google Fonts requests).
import { copyFileSync, mkdirSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const out = join(root, 'theme/forrozin/assets/fonts');
mkdirSync(out, { recursive: true });

const fonts = [
  ['@fontsource/bricolage-grotesque', 'bricolage-grotesque', [500, 700, 800]],
  ['@fontsource/instrument-sans', 'instrument-sans', [400, 500, 600, 700]],
];

for (const [pkg, name, weights] of fonts) {
  const dir = join(root, 'node_modules', pkg);
  for (const w of weights) {
    const file = `${name}-latin-${w}-normal.woff2`;
    copyFileSync(join(dir, 'files', file), join(out, file));
  }
  copyFileSync(join(dir, 'LICENSE'), join(out, `${name}-LICENSE.txt`));
}
console.log('Fonts copied to', out);
