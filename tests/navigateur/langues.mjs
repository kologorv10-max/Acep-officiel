/**
 * Contrôle de la version anglaise dans un vrai navigateur (étape 6c) :
 *   1. les pages sous /en, en 1366 et 390 px : réponse, aucune erreur JavaScript, pas de débordement, lang="en" ;
 *   2. textes écrits par les scripts en anglais : message de validation d'un formulaire, carte et liste des agences,
 *      simulateurs (nombres au format anglais), assistant ;
 *   3. sélecteur de langue : même page dans l'autre langue ; liens du site restés sous /en.
 *
 *   node tests/navigateur/langues.mjs     (SITE= autre adresse)
 */
import puppeteer from 'puppeteer-core';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const PAGES = ['', '/credit', '/epargne', '/services', '/qui-sommes-nous', '/agences', '/actualites', '/demande', '/faq', '/contact',
  '/documents', '/recrutements', '/conditions-tarifaires', '/mentions-legales', '/confidentialite', '/produits/credit-tpe', '/produits/epargne-education', '/actualites/don-de-sang'];
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const err = [];

async function ouvrir(chemin, largeur = 1366) {
  for (let essai = 1; ; essai++) {
    const p = await nav.newPage();
    try {
      await p.setViewport({ width: largeur, height: 900 });
      p.on('pageerror', (e) => err.push(chemin + ' : ' + e.message));
      p.on('response', (r) => r.status() >= 400 && r.url().startsWith(SITE) && err.push(r.status() + ' ' + r.url()));
      const r = await p.goto(SITE + chemin, { waitUntil: 'load', timeout: 90000 });
      await att(600);
      await p.$$eval('body', (b) => b.length);
      return [p, r];
    } catch (e) {
      await p.close().catch(() => {});
      if (essai > 1 || !/detached/i.test(e.message)) throw e;
    }
  }
}

// 1. Pages
for (const largeur of [1366, 390]) {
  let bons = 0;
  for (const chemin of PAGES) {
    const [p, r] = await ouvrir('/en' + chemin, largeur);
    const info = await p.evaluate(() => ({ lang: document.documentElement.lang, deborde: document.documentElement.scrollWidth > innerWidth + 1 }));
    if (r.status() === 200 && info.lang === 'en' && !info.deborde) bons++; else console.log(`       /en${chemin} : ${r.status()} lang=${info.lang} débordement=${info.deborde}`);
    await p.close();
  }
  verifier(bons === PAGES.length, `${bons}/${PAGES.length} pages anglaises en ${largeur} px (réponse 200, lang="en", sans débordement)`);
}

// 2. Textes des scripts
let [p] = await ouvrir('/en/contact');
await p.$eval('#ct button[type="submit"]', (b) => b.click());
await att(400);
let t = await p.$eval('#ct', (f) => f.innerText);
verifier(t.includes('This field is required.') && t.includes('Some fields need correcting.'), 'Formulaire : messages de validation des scripts en anglais');
await p.close();

[p] = await ouvrir('/en/agences');
await att(1500);
// Villes : pastilles du bandeau de la page (style Crédit), plus dans la section de la liste
t = await p.$eval('[data-agences]', (e) => e.innerText) + await p.$eval('[data-ag-villes-bandeau]', (e) => e.innerText);
const fonds = await p.$$eval('[data-ag-map] .leaflet-control-layers-base label', (l) => l.map((x) => x.innerText.trim()).join(','));
verifier(/branch/.test(t) && t.includes('All') && !t.includes('Itinéraire') && fonds === 'OpenStreetMap,Street map,Topographic,Satellite',
  `Agences : carte et liste en anglais (fonds : ${fonds})`);
await p.close();

[p] = await ouvrir('/en/credit');
const mensualite = await p.$eval('[data-sim="credit"] [data-out="monthly"]', (e) => e.textContent.trim());
verifier(/^\d{1,3}(,\d{3})+$/.test(mensualite), `Simulateur de crédit : montant au format anglais (${mensualite})`);
await p.evaluate(() => document.querySelector('#chatBtn').click());
await att(400);
t = await p.$eval('#chatPanel', (e) => e.innerText);
verifier(t.includes('I am the ACEP assistant') && t.includes('Loan conditions'), 'Assistant : accueil et sujets en anglais');
const liens = await p.$$eval('a[href]:not([data-lang]):not([hreflang="fr"])', (a) => a.map((x) => x.getAttribute('href')).filter((h) => h.startsWith(location.origin) && !/\/(build|images|fonts|storage)\//.test(h)));
verifier(liens.length > 20 && liens.every((h) => new URL(h).pathname.startsWith('/en')), `Liens du site restés sous /en (${liens.length} liens)`);

// 3. Sélecteur de langue
await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.$eval('header a[data-lang="fr"]', (a) => a.click())]);
verifier(new URL(p.url()).pathname === '/credit' && (await p.evaluate(() => document.documentElement.lang)) === 'fr', 'Sélecteur : /en/credit → /credit en français');
await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.$eval('header a[data-lang="en"]', (a) => a.click())]);
verifier(new URL(p.url()).pathname === '/en/credit', 'Sélecteur : retour à /en/credit');
await p.close();

verifier(err.length === 0, 'Aucune erreur JavaScript ni ressource manquante' + (err.length ? ' : ' + err.slice(0, 5).join(' | ') : ''));
await nav.close();
console.log(echecs ? `\n${echecs} contrôle(s) en échec` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
