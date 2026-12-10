// Découpe les pictogrammes illustrés des captures de la Fondation (planches 3 × 3)
// en WebP à fond transparent dans site/public/images/pictos/.
// Usage (depuis la racine) : node outils/decouper-pictos.mjs "<dossier Fondation>"
// Le dossier source est lu seulement.
import { createRequire } from 'node:module';
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';

const require = createRequire(new URL('../site/package.json', import.meta.url));
const puppeteer = require('puppeteer-core');

const PLANCHES = {
  '162744': ['marche', 'couture', 'menuiserie', 'agriculture', 'elevage', 'livraison', 'restauration', 'coiffure', 'boutique'],
  '162749': ['piece-identite', 'photo', 'justificatif-domicile', 'contrat', 'argent', 'echeancier', 'epargne', 'securite', 'sms'],
  '162753': ['appeler', 'whatsapp', 'agence', 'signaler', 'suivi', 'calculatrice', 'partenariat', 'assistant', 'courrier'],
};

const dossier = process.argv[2];
const sortie = new URL('../site/public/images/pictos/', import.meta.url);
mkdirSync(sortie, { recursive: true });

const nav = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const page = await nav.newPage();

for (const [heure, noms] of Object.entries(PLANCHES)) {
  const donnees = 'data:image/png;base64,' + readFileSync(join(dossier, `Capture d'écran 2026-12-10 ${heure}.png`)).toString('base64');
  const images = await page.evaluate(async (src, noms) => {
    const img = new Image(); img.src = src; await img.decode();
    // Zone blanche de la planche : x 448 → 1472, y 28 → 1052, cases de 341 px.
    const X0 = 448, Y0 = 28, CASE = 1024 / 3, SORTIE = 256;
    const res = [];
    for (let i = 0; i < 9; i++) {
      const c = document.createElement('canvas'); c.width = c.height = Math.round(CASE);
      const g = c.getContext('2d', { willReadFrequently: true });
      g.drawImage(img, X0 + (i % 3) * CASE, Y0 + Math.floor(i / 3) * CASE, CASE, CASE, 0, 0, c.width, c.height);
      const d = g.getImageData(0, 0, c.width, c.height); const p = d.data; const w = c.width, h = c.height;
      // Remplissage depuis les bords : le blanc extérieur devient transparent, l'intérieur des dessins reste.
      const blanc = (k) => p[k] > 232 && p[k + 1] > 232 && p[k + 2] > 232;
      const vu = new Uint8Array(w * h); const pile = [];
      for (let x = 0; x < w; x++) { pile.push(x, (h - 1) * w + x); }
      for (let y = 0; y < h; y++) { pile.push(y * w, y * w + w - 1); }
      while (pile.length) {
        const n = pile.pop(); if (vu[n]) continue; vu[n] = 1;
        if (!blanc(n * 4)) continue;
        p[n * 4 + 3] = 0;
        const x = n % w, y = (n / w) | 0;
        if (x > 0) pile.push(n - 1); if (x < w - 1) pile.push(n + 1);
        if (y > 0) pile.push(n - w); if (y < h - 1) pile.push(n + w);
      }
      // Bord adouci : pixels clairs voisins du fond rendus semi-transparents.
      for (let n = 0; n < w * h; n++) {
        if (p[n * 4 + 3] === 0) continue;
        const x = n % w, y = (n / w) | 0;
        const voisinVide = [n - 1, n + 1, n - w, n + w].some((m, j) => m >= 0 && m < w * h && !(j === 0 && x === 0) && !(j === 1 && x === w - 1) && p[m * 4 + 3] === 0);
        if (voisinVide) { const lum = (p[n * 4] + p[n * 4 + 1] + p[n * 4 + 2]) / 3; if (lum > 180) p[n * 4 + 3] = Math.round(255 * (255 - lum) / 75); }
        void y;
      }
      g.putImageData(d, 0, 0);
      // Cadrage au plus près, marge de 4 %, carré.
      let x1 = w, y1 = h, x2 = 0, y2 = 0;
      for (let n = 0; n < w * h; n++) if (p[n * 4 + 3] > 20) { const x = n % w, y = (n / w) | 0; x1 = Math.min(x1, x); x2 = Math.max(x2, x); y1 = Math.min(y1, y); y2 = Math.max(y2, y); }
      const cote = Math.max(x2 - x1, y2 - y1) * 1.08;
      const cx = (x1 + x2) / 2, cy = (y1 + y2) / 2;
      const s = document.createElement('canvas'); s.width = s.height = SORTIE;
      const gs = s.getContext('2d'); gs.imageSmoothingQuality = 'high';
      gs.drawImage(c, cx - cote / 2, cy - cote / 2, cote, cote, 0, 0, SORTIE, SORTIE);
      res.push({ nom: noms[i], url: s.toDataURL('image/webp', 0.92) });
    }
    return res;
  }, donnees, noms);
  for (const { nom, url } of images) writeFileSync(new URL(`${nom}.webp`, sortie), Buffer.from(url.split(',')[1], 'base64'));
}
await nav.close();
console.log('Pictogrammes écrits dans site/public/images/pictos/');
