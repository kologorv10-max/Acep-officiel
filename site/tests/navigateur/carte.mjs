/**
 * Contrôle de la carte des agences dans un vrai navigateur (étape 6b) :
 *   1. fond OpenStreetMap par défaut, tuiles chargées, une épingle par agence publiée ;
 *   2. choix du fond (OpenStreetMap, Plan, Topographique, Satellite) : le Satellite charge les tuiles d'Esri ;
 *   3. OpenStreetMap injoignable (requêtes bloquées) : bascule d'elle-même sur le Plan d'Esri ;
 *   4. données structurées des agences lisibles (JSON-LD) ; aucune erreur JavaScript.
 *
 *   node tests/navigateur/carte.mjs     (SITE= autre adresse)
 */
import puppeteer from 'puppeteer-core';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const err = [];

// Chrome sans interface perd parfois l'onglet pendant le chargement (« detached Frame », comme dans controle.mjs) :
// un second essai dans un onglet neuf
async function ouvrir(bloquerOsm = false) {
  for (let essai = 1; ; essai++) {
    const p = await nav.newPage();
    try {
      await p.setViewport({ width: 1366, height: 900 });
      p.on('pageerror', (e) => err.push(e.message));
      if (bloquerOsm) {
        await p.setRequestInterception(true);
        p.on('request', (r) => (r.url().includes('tile.openstreetmap.org') ? r.abort() : r.continue()));
      }
      await p.goto(SITE + '/agences', { waitUntil: 'load', timeout: 90000 });
      await p.$eval('[data-ag-map]', (e) => e.scrollIntoView());
      await att(3500);
      await p.$$eval('img', (i) => i.length);
      return p;
    } catch (e) {
      await p.close().catch(() => {});
      if (essai > 1 || !/detached/i.test(e.message)) throw e;
    }
  }
}
const tuiles = (p) => p.$$eval('[data-ag-map] img.leaflet-tile-loaded', (imgs) => imgs.map((i) => new URL(i.src).hostname + new URL(i.src).pathname.split('/').slice(0, 6).join('/')));

// 1. Fond par défaut
let p = await ouvrir();
// Nombre d'agences publiées, lu dans les données de la page (17 depuis le 12/12/2026) : pas de nombre écrit en dur
const AGENCES = await p.evaluate(() => window.ACEP_DATA?.agences?.length || 0);
let t = await tuiles(p);
verifier(t.length > 0 && t.every((u) => u.startsWith('tile.openstreetmap.org')), `Fond OpenStreetMap par défaut (${t.length} tuiles chargées)`);
verifier((await p.$$('[data-ag-map] .leaflet-marker-icon')).length === AGENCES, `${AGENCES} épingles d’agences`);

// 2. Choix du fond
const choix = await p.evaluate(() => {
  const c = document.querySelector('[data-ag-map] .leaflet-control-layers');
  const b = c.querySelector('.leaflet-control-layers-toggle');
  return { libelles: [...c.querySelectorAll('.leaflet-control-layers-base label')].map((l) => l.innerText.trim()), aria: b.getAttribute('aria-label') };
});
verifier(choix.libelles.join(',') === 'OpenStreetMap,Plan,Topographique,Satellite' && choix.aria === 'Choisir le fond de carte',
  `Choix du fond : ${choix.libelles.join(', ')} (bouton « ${choix.aria} »)`);
await p.evaluate(() => {
  const c = document.querySelector('[data-ag-map] .leaflet-control-layers');
  c.classList.add('leaflet-control-layers-expanded');
  [...c.querySelectorAll('.leaflet-control-layers-base label')].find((l) => l.innerText.includes('Satellite')).querySelector('input').click();
});
await att(3500);
t = await tuiles(p);
verifier(t.some((u) => u.includes('World_Imagery')) && !t.some((u) => u.startsWith('tile.openstreetmap.org')), 'Satellite : tuiles d’Esri (World_Imagery) à la place d’OpenStreetMap');
// CAPTURE=chemin.png : image de la carte en Satellite
if (process.env.CAPTURE) await (await p.$('[data-ag-map]').then((e) => e.evaluateHandle((x) => x.parentElement))).screenshot({ path: process.env.CAPTURE });

// 4. Données structurées
const ld = await p.$eval('script[type="application/ld+json"]', (s) => JSON.parse(s.textContent));
verifier(ld['@graph']?.length === AGENCES && ld['@graph'].every((a) => a['@type'] === 'FinancialService' && a.address?.addressCountry === 'BF'), `Données structurées : ${AGENCES} agences FinancialService`);
await p.close();

// 3. OpenStreetMap injoignable : bascule sur le Plan
p = await ouvrir(true);
t = await tuiles(p);
verifier(t.length > 0 && t.every((u) => u.includes('World_Street_Map')), `OpenStreetMap injoignable : bascule sur le Plan d’Esri (${t.length} tuiles)`);
await p.close();

verifier(err.length === 0, 'Aucune erreur JavaScript' + (err.length ? ' : ' + err.join(' | ') : ''));
await nav.close();
console.log(echecs ? `\n${echecs} contrôle(s) en échec` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
