/**
 * Contrôle du site public dans un vrai navigateur, par rapport à la maquette officielle v2 (servie sous /maquette/) :
 *   le CONTENU PRINCIPAL (<main>) de chaque page comparé à celui de sa page de maquette : texte visible, hauteur,
 *   pixels différents (tuiles de carte masquées, elles varient d'un chargement à l'autre), erreurs JavaScript.
 *   L'en-tête et le pied de page ne sont pas comparés : ils renvoient désormais vers les pages ajoutées (FAQ, Contact…).
 *   (les éléments communs et les interactions sont contrôlés par npm run controle).
 *
 *   npm run controle:maquette        (SITE= autre adresse ; LARGEURS=1366,390 ; captures dans le dossier temporaire)
 *
 * Utile tant que les pages reproduisent la maquette : une page branchée sur la base (données réelles à la place des
 * exemples) s'en écartera volontairement ; la retirer alors de PAGES.
 */
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import puppeteer from 'puppeteer-core';
import { PNG } from 'pngjs';
import pixelmatch from 'pixelmatch';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const SORTIE = path.join(os.tmpdir(), 'acep-officiel-controle');
fs.mkdirSync(SORTIE, { recursive: true });
// Pages encore identiques à la maquette. Retirées le 08/12/2026 car volontairement différentes (notes de travail retirées,
// données vérifiées, liens vers les nouvelles pages) : accueil, fiche Crédit TPE, épargne, services, qui sommes-nous,
// agences, demande — leur conformité a été vérifiée au pixel près (0,00 %) avant ces corrections. Actualités retirée le
// 08/12/2026 (étape 3c : vraies actualités en base, liens vers les articles, fausse pagination retirée).
const PAGES = [['credits.html', '/credit']];
const LARGEURS = (process.env.LARGEURS || '1366,390').split(',').map(Number);
const att = (ms) => new Promise((r) => setTimeout(r, ms));
const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
let echecs = 0;

async function capturer(url, largeur, fichier) {
  const p = await nav.newPage();
  await p.setViewport({ width: largeur, height: 900 });
  const err = [];
  p.on('pageerror', (e) => err.push(e.message));
  p.on('response', (r) => r.status() >= 400 && err.push(r.status() + ' ' + r.url()));
  await p.goto(url, { waitUntil: 'networkidle2', timeout: 90000 });
  const h0 = await p.evaluate(() => document.body.scrollHeight);
  for (let y = 0; y < h0; y += 600) { await p.evaluate((y) => window.scrollTo(0, y), y); await att(120); }
  await p.evaluate(() => window.scrollTo(0, 0));
  await att(1200);
  await p.addStyleTag({ content: '.leaflet-tile-pane{visibility:hidden!important}' });
  const info = await p.evaluate(() => { const m = document.querySelector('main'); return { h: Math.round(m.getBoundingClientRect().height), texte: m.innerText.replace(/\s+/g, ' ').trim(), deborde: document.documentElement.scrollWidth > innerWidth + 1 }; });
  await (await p.$('main')).screenshot({ path: fichier, captureBeyondViewport: true });
  await p.close();
  return { ...info, err };
}

for (const largeur of LARGEURS) for (const [fichier, chemin] of PAGES) {
  const nom = fichier.replace('.html', '') + '-' + largeur;
  const a = await capturer(SITE + '/maquette/' + fichier, largeur, path.join(SORTIE, nom + '-maquette.png'));
  const b = await capturer(SITE + chemin, largeur, path.join(SORTIE, nom + '-site.png'));
  const ia = PNG.sync.read(fs.readFileSync(path.join(SORTIE, nom + '-maquette.png')));
  const ib = PNG.sync.read(fs.readFileSync(path.join(SORTIE, nom + '-site.png')));
  let px = 'tailles différentes', taux = 100;
  if (ia.width === ib.width && ia.height === ib.height) {
    const d = new PNG({ width: ia.width, height: ia.height });
    taux = 100 * pixelmatch(ia.data, ib.data, d.data, ia.width, ia.height, { threshold: 0.1 }) / (ia.width * ia.height);
    fs.writeFileSync(path.join(SORTIE, nom + '-diff.png'), PNG.sync.write(d));
    px = taux.toFixed(2) + ' % de pixels différents';
  }
  const memeTexte = a.texte === b.texte;
  const ok = memeTexte && a.h === b.h && taux < 0.5 && !b.err.length && !b.deborde;
  if (!ok) echecs++;
  console.log(`${ok ? 'ok   ' : 'ÉCART'}  ${largeur} ${chemin.padEnd(22)} hauteur ${a.h}/${b.h}, texte ${memeTexte ? 'identique' : 'DIFFÉRENT'}, ${px}${b.err.length ? ', erreurs : ' + b.err.join(' | ') : ''}${b.deborde ? ', DÉBORDEMENT' : ''}`);
  if (!memeTexte) {
    let i = 0; while (i < a.texte.length && a.texte[i] === b.texte[i]) i++;
    console.log('        maquette : …' + a.texte.slice(Math.max(0, i - 40), i + 80));
    console.log('        site     : …' + b.texte.slice(Math.max(0, i - 40), i + 80));
  }
}

await nav.close();
console.log(echecs ? `\n${echecs} écart(s). Captures : ${SORTIE}` : `\nTout est bon. Captures : ${SORTIE}`);
process.exitCode = echecs ? 1 : 0;
