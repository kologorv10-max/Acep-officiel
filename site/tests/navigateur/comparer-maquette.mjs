/**
 * Contrôle du site public dans un vrai navigateur, par rapport à la maquette officielle v2 (servie sous /maquette/) :
 *   1. chaque page du site comparée à sa page de maquette : erreurs JavaScript, texte visible, hauteur, pixels
 *      différents (tuiles de carte masquées, elles varient d'un chargement à l'autre) ;
 *   2. éléments communs du gabarit : lien actif, menu déroulant, tiroir « Être rappelé », assistant, carte, menu mobile.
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
const PAGES = [['index.html', '/'], ['credits.html', '/credit'], ['credit-tpe.html', '/produits/credit-tpe'], ['epargne.html', '/epargne'], ['services.html', '/services'], ['a-propos.html', '/qui-sommes-nous'], ['agences.html', '/agences'], ['actualites.html', '/actualites'], ['demande.html', '/demande']];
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
  const info = await p.evaluate(() => ({ h: document.body.scrollHeight, texte: document.body.innerText.replace(/\s+/g, ' ').trim(), deborde: document.documentElement.scrollWidth > innerWidth + 1 }));
  await p.screenshot({ path: fichier, fullPage: true });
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

// Éléments communs du gabarit
const p = await nav.newPage();
const err = [];
p.on('pageerror', (e) => err.push(e.message));
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
await p.setViewport({ width: 1366, height: 900 });
await p.goto(SITE + '/credit', { waitUntil: 'networkidle2' });
verifier(await p.evaluate(() => { const a = document.querySelector('header a[aria-current="page"]'); return a && a.textContent.includes('Crédit') && a.className.includes('text-brand'); }), 'Lien actif « Crédit » sur la page Crédit');
await p.hover('header .dd'); await att(400);
verifier(await p.evaluate(() => getComputedStyle(document.querySelector('header .dd .dd-menu')).visibility === 'visible'), 'Menu déroulant au survol');
await p.click('header [data-callback]'); await att(500);
verifier(await p.evaluate(() => document.getElementById('cb').dataset.open === 'true' && !document.getElementById('cb').hidden), 'Tiroir « Être rappelé » ouvert');
await p.keyboard.press('Escape'); await att(400);
verifier(await p.evaluate(() => document.getElementById('cb').dataset.open !== 'true'), 'Tiroir fermé par Échap');
await p.click('#chatBtn'); await att(300);
verifier(await p.evaluate(() => !document.getElementById('chatPanel').hidden), 'Assistant ouvert');
await p.goto(SITE + '/agences', { waitUntil: 'networkidle2' }); await att(1500);
verifier(await p.evaluate(() => !!window.L && document.querySelectorAll('.leaflet-marker-icon').length >= 11), 'Carte des agences (Leaflet, 11 marqueurs)');
await p.setViewport({ width: 390, height: 844 });
await p.goto(SITE + '/', { waitUntil: 'networkidle2' });
await p.click('#menuBtn'); await att(300);
verifier(await p.evaluate(() => !document.getElementById('mobileMenu').hidden), 'Menu mobile ouvert');
verifier(await p.evaluate(() => getComputedStyle(document.getElementById('mobile-actions')).display !== 'none'), 'Barre d\'actions mobile visible');
if (err.length) { echecs++; console.log('ÉCHEC  Erreurs JavaScript : ' + err.join(' | ')); }

await nav.close();
console.log(echecs ? `\n${echecs} écart(s). Captures : ${SORTIE}` : `\nTout est bon. Captures : ${SORTIE}`);
process.exitCode = echecs ? 1 : 0;
