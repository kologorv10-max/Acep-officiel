/**
 * Contrôle du site public dans un vrai navigateur (les tests PHP n'exécutent pas le JavaScript) :
 *   1. chaque page, en 1366 et 390 px : réponse 200, aucune erreur JavaScript ni ressource manquante, pas de
 *      débordement horizontal, aucune note de travail visible (« à fournir », « à confirmer », « [Nom] »…) ;
 *   2. éléments communs et interactions : lien actif, menu déroulant, tiroir « Être rappelé » et Échap, assistant,
 *      carte des agences, menu et barre mobiles, filtres et recherche de la FAQ, simulateurs des fiches.
 *
 *   npm run controle        (SITE= autre adresse ; LARGEURS=1366,390)
 *
 * Toute nouvelle page publique entre dans PAGES. À lancer après toute modification des vues, du CSS ou des scripts.
 */
import puppeteer from 'puppeteer-core';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const LARGEURS = (process.env.LARGEURS || '1366,390').split(',').map(Number);
const FICHES = ['credit-tpe', 'credit-pme', 'credit-flash', 'cautions', 'depot-a-terme', 'epargne-education', 'epargne-logement', 'epargne-projet', 'epargne-pelerinage', 'epargne-sounoogo', 'sms-banking', 'mobile-money', 'attestations'];
const ARTICLES = ['diner-gala-10-ans', 'don-de-sang', 'reboisement-patrimoine-ecologique', 'salubrite-marche-10-yaar', 'paiement-mobile-money', 'nouvelles-couleurs'];
const PAGES = ['/', '/credit', '/epargne', '/services', '/qui-sommes-nous', '/agences', '/actualites', '/demande', '/faq', '/contact', '/documents', '/recrutements', '/conditions-tarifaires', '/mentions-legales', '/confidentialite', ...FICHES.map((s) => '/produits/' + s), ...ARTICLES.map((s) => '/actualites/' + s)];
// Notes de travail interdites dans le texte visible (« Pièces à fournir » est un intitulé légitime)
const NOTES = /(?<!Pièces )à fournir|à confirmer|à compléter|à préciser|à valider|emplacement du|captcha|\[(?:Nom|Taux|Année|Date limite|Type de contrat)\]/i;
const att = (ms) => new Promise((r) => setTimeout(r, ms));
const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };

// Contrôle d'une page dans un nouvel onglet. Chrome sans interface perd parfois l'onglet pendant le chargement
// (« Navigating frame was detached », constaté le 09/12/2026 une fois sur deux ou trois passes) : un second essai
// dans un onglet neuf ; toute autre erreur, ou un second échec, arrête le contrôle.
async function controlerPage(largeur, chemin) {
  for (let essai = 1; ; essai++) {
    const p = await nav.newPage();
    await p.setViewport({ width: largeur, height: 900 });
    const err = [];
    p.on('pageerror', (e) => err.push(e.message));
    p.on('response', (r) => r.status() >= 400 && r.url().startsWith(SITE) && err.push(r.status() + ' ' + r.url()));
    try {
      const r = await p.goto(SITE + chemin, { waitUntil: 'networkidle2', timeout: 90000 });
      const info = await p.evaluate((motif) => ({
        deborde: document.documentElement.scrollWidth > innerWidth + 1,
        note: (document.body.innerText.match(new RegExp('.{0,30}(' + motif + ').{0,30}', 'i')) || [])[0],
      }), NOTES.source);
      await p.close();
      return { statut: r.status(), err, ...info };
    } catch (e) {
      await p.close().catch(() => {});
      if (essai > 1 || !/detached|disposed|Target closed|context was destroyed/i.test(e.message)) throw e;
      console.log(`       (${largeur} ${chemin} : onglet perdu par Chrome, second essai)`);
      await att(1000);
    }
  }
}

for (const largeur of LARGEURS) for (const chemin of PAGES) {
  const { statut, err, deborde, note } = await controlerPage(largeur, chemin);
  const ok = statut === 200 && !err.length && !deborde && !note;
  verifier(ok, `${largeur} ${chemin}${statut !== 200 ? ' statut ' + statut : ''}${err.length ? ' erreurs : ' + err.join(' | ') : ''}${deborde ? ' DÉBORDEMENT' : ''}${note ? ' note de travail : « ' + note.trim() + ' »' : ''}`);
}

// Éléments communs et interactions
const p = await nav.newPage();
const err = [];
p.on('pageerror', (e) => err.push(e.message));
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
verifier(await p.evaluate(() => !!window.L && document.querySelectorAll('.leaflet-marker-icon').length >= 17), 'Carte des agences (Leaflet, 17 marqueurs)');
await p.goto(SITE + '/faq', { waitUntil: 'networkidle2' });
await p.click('[data-filter="services"]'); await att(200);
// Nombre attendu lu dans la page : questions du thème, puis questions dont le texte contient « solde »
const visibles = () => p.evaluate(() => [...document.querySelectorAll('[data-tags]')].filter((x) => !x.hidden).length);
const services = await p.evaluate(() => document.querySelectorAll('[data-tags="services"]').length);
verifier(services >= 3 && await visibles() === services, `FAQ : filtre « Services » (${services} questions)`);
await p.click('[data-filter="all"]'); await p.type('[data-search]', 'solde'); await att(200);
const avecSolde = await p.evaluate(() => [...document.querySelectorAll('[data-tags]')].filter((x) => /solde/i.test(x.textContent)).length);
verifier(avecSolde >= 1 && await visibles() === avecSolde, `FAQ : recherche « solde » (${avecSolde} questions)`);
// Crédit TPE+ présenté avec le Crédit TPE : l'ancienne adresse mène à la fiche commune, dont le simulateur calcule
await p.goto(SITE + '/produits/credit-tpe-plus', { waitUntil: 'networkidle2' });
verifier(new URL(p.url()).pathname === '/produits/credit-tpe' && await p.evaluate(() => /TPE\+/.test(document.querySelector('h1').textContent) && /\d/.test(document.querySelector('[data-sim="credit"] [data-out="monthly"]').textContent)), 'Ancienne fiche TPE Plus : redirigée vers « Crédit TPE et TPE+ », simulateur calculé');
await p.goto(SITE + '/produits/epargne-projet', { waitUntil: 'networkidle2' });
verifier(await p.evaluate(() => document.querySelector('[data-sim="epargne"] select[name="produit"]').value === 'djigui' && /\d/.test(document.querySelector('[data-sim="epargne"] [data-out="capital"]').textContent)), 'Fiche Épargne Projet : simulateur d\'épargne sur « Djigui »');
await p.goto(SITE + '/actualites', { waitUntil: 'networkidle2' });
await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.evaluate(() => [...document.querySelectorAll('a')].find((a) => a.textContent.trim() === 'Produits & services').click())]);
verifier(await p.evaluate(() => location.search === '?categorie=produits-et-services' && document.querySelectorAll('article').length === 1 && !document.body.innerText.includes('À la une')), 'Actualités : filtre « Produits & services » (1 article, sans la une)');
await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('article a')]);
verifier(await p.evaluate(() => location.pathname === '/actualites/paiement-mobile-money' && document.querySelector('.texte-riche p') !== null), 'Actualités : ouverture de l’article depuis sa carte');
await p.goto(SITE + '/documents', { waitUntil: 'networkidle2' });
const pdf = await p.evaluate(async () => { const a = document.querySelector('a[href*="/telecharger"]'); const r = await fetch(a.href); return r.status + ' ' + r.headers.get('content-type'); });
verifier(pdf === '200 application/pdf', 'Documents : le lien Télécharger renvoie le PDF (' + pdf + ')');
await p.goto(SITE + '/recrutements', { waitUntil: 'networkidle2' });
verifier(await p.evaluate(() => document.querySelectorAll('#carrieres li').length >= 4 && document.body.innerText.includes('Clôturé')), 'Recrutements : derniers recrutements clôturés affichés');
await p.setViewport({ width: 390, height: 844 });
await p.goto(SITE + '/', { waitUntil: 'networkidle2' });
await p.click('#menuBtn'); await att(300);
verifier(await p.evaluate(() => !document.getElementById('mobileMenu').hidden), 'Menu mobile ouvert');
verifier(await p.evaluate(() => getComputedStyle(document.getElementById('mobile-actions')).display !== 'none'), 'Barre d\'actions mobile visible');
if (err.length) { echecs++; console.log('ÉCHEC  Erreurs JavaScript : ' + err.join(' | ')); }

await nav.close();
console.log(echecs ? `\n${echecs} échec(s).` : '\nTout est bon.');
process.exitCode = echecs ? 1 : 0;
