/**
 * Comparaison visuelle (npm run controle:pages -- capturer …) des pages reprenables dans l'éditeur (App\Support\PagesRemplacables), avant et après reprise :
 *
 *   node tests/navigateur/comparer-pages.mjs capturer <dossier>      captures des 14 pages en 1366 et 390 px
 *   node tests/navigateur/comparer-pages.mjs comparer <avant> <après> hauteur, texte, pixels, erreurs JavaScript
 *   node tests/navigateur/comparer-pages.mjs editeur                   ouvre chaque page reprise dans l'éditeur et la
 *                                                                      republie (aller-retour par GrapesJS)
 *
 * PAGES=/produits/credit-tpe,/actualites/don-de-sang : fiches et actualités (captures et aller-retour par leur éditeur).
 * Le contenu principal (<main>) est comparé ; tuiles de la carte masquées (elles varient d'un chargement à l'autre).
 * Deux captures sans changement donnent zéro écart. SITE= autre adresse ; compte : ADMIN_EMAIL / ADMIN_PASSWORD (.env).
 */
import fs from 'node:fs';
import path from 'node:path';
import puppeteer from 'puppeteer-core';
import { PNG } from 'pngjs';
import pixelmatch from 'pixelmatch';
import { execFileSync } from 'node:child_process';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
// PAGES=/produits/credit-tpe,/actualites/x : autres pages (fiches, actualités)
const PAGES = process.env.PAGES ? process.env.PAGES.split(',') : ['/', '/credit', '/epargne', '/services', '/qui-sommes-nous', '/agences', '/actualites', '/demande', '/faq',
  '/contact', '/documents', '/recrutements', '/conditions-tarifaires', '/mentions-legales', '/confidentialite'];
const SLUGS = PAGES.map((p) => (p === '/' ? 'accueil' : p.slice(1)));
// LANGUE=en : version anglaise (pages capturées sous /en, éditeur ouvert sur ?langue=en)
const LANGUE = process.env.LANGUE === 'en' ? 'en' : 'fr';
const ADRESSE = (chemin) => (LANGUE === 'en' ? (chemin === '/' ? '/en' : '/en' + chemin) : chemin);
const LARGEURS = [1366, 390];
// ZONE=body : page entière, et HTML de l'en-tête, du menu mobile, du pied et de la barre mobile comparé (menus, textes)
const ZONE = process.env.ZONE || 'main';
const env = Object.fromEntries(fs.readFileSync(new URL('../../.env', import.meta.url), 'utf8').split(/\r?\n/)
  .filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const EMAIL = process.env.ADMIN_EMAIL || env.ADMIN_EMAIL;
const MDP = process.env.ADMIN_PASSWORD || env.ADMIN_PASSWORD;
const att = (ms) => new Promise((r) => setTimeout(r, ms));
const nomFichier = (chemin, largeur) => (chemin === '/' ? 'accueil' : chemin.slice(1).replaceAll('/', '_')) + '-' + largeur;
const [mode, a, b] = process.argv.slice(2);

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });

async function capturer(dossier) {
  fs.mkdirSync(dossier, { recursive: true });
  const infos = {};
  for (const largeur of LARGEURS) for (const chemin of PAGES) {
    const p = await nav.newPage();
    p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
    await p.setViewport({ width: largeur, height: 900 });
    const err = [];
    p.on('pageerror', (e) => err.push(e.message));
    p.on('response', (r) => r.status() >= 400 && !r.url().includes('tile') && err.push(r.status() + ' ' + r.url()));
    await p.goto(SITE + ADRESSE(chemin), { waitUntil: 'networkidle2', timeout: 90000 });
    const h0 = await p.evaluate(() => document.body.scrollHeight);
    for (let y = 0; y < h0; y += 600) { await p.evaluate((y) => window.scrollTo(0, y), y); await att(100); }
    await p.evaluate(() => window.scrollTo(0, 0));
    await att(1200);
    await p.addStyleTag({ content: '.leaflet-tile-pane{visibility:hidden!important}' });
    const info = await p.evaluate((zone) => {
      const m = document.querySelector(zone);
      const html = (s) => [...document.querySelectorAll(s)].map((e) => e.outerHTML.replace(/>\s+</g, '><').replace(/\s+/g, ' ')).join('');
      return {
        cadre: zone === 'main' ? '' : html('#siteHeader, #mobileMenu, footer, #mobile-actions'),
        h: Math.round(m.getBoundingClientRect().height), texte: m.innerText.replace(/\s+/g, ' ').trim(),
        titre: document.title, editeur: !!document.querySelector('.page-editeur'), deborde: document.documentElement.scrollWidth > innerWidth + 1,
      };
    }, ZONE);
    await (await p.$(ZONE)).screenshot({ path: path.join(dossier, nomFichier(chemin, largeur) + '.png'), captureBeyondViewport: true });
    infos[nomFichier(chemin, largeur)] = { ...info, err };
    console.log(`${largeur} ${chemin.padEnd(18)} hauteur ${info.h}${info.editeur ? ' (éditeur)' : ''}${err.length ? ' ERREURS ' + err.join(' | ') : ''}`);
    await p.close();
  }
  fs.writeFileSync(path.join(dossier, 'infos.json'), JSON.stringify(infos, null, 1));
}

function comparer(avant, apres) {
  const ia = JSON.parse(fs.readFileSync(path.join(avant, 'infos.json'), 'utf8'));
  const ib = JSON.parse(fs.readFileSync(path.join(apres, 'infos.json'), 'utf8'));
  let ecarts = 0;
  for (const nom of Object.keys(ia)) {
    const x = ia[nom], y = ib[nom];
    const pa = PNG.sync.read(fs.readFileSync(path.join(avant, nom + '.png')));
    const pb = PNG.sync.read(fs.readFileSync(path.join(apres, nom + '.png')));
    let taux = 100;
    if (pa.width === pb.width && pa.height === pb.height) {
      const d = new PNG({ width: pa.width, height: pa.height });
      taux = 100 * pixelmatch(pa.data, pb.data, d.data, pa.width, pa.height, { threshold: 0.1 }) / (pa.width * pa.height);
      if (taux > 0) fs.writeFileSync(path.join(apres, nom + '-diff.png'), PNG.sync.write(d));
    }
    const cadre = (x.cadre || '') === (y.cadre || '');
    const ok = cadre && x.texte === y.texte && x.h === y.h && x.titre === y.titre && taux < 0.05 && !y.err.length && !y.deborde;
    if (!ok) ecarts++;
    console.log(`${ok ? 'ok   ' : 'ÉCART'}  ${nom.padEnd(24)} ${y.editeur ? 'éditeur' : 'gabarit'} · hauteur ${x.h}/${y.h} · texte ${x.texte === y.texte ? 'identique' : 'DIFFÉRENT'} · titre ${x.titre === y.titre ? 'identique' : 'DIFFÉRENT'} · ${taux.toFixed(3)} % de pixels${cadre ? '' : ' · EN-TÊTE OU PIED DIFFÉRENT'}${y.err.length ? ' · erreurs : ' + y.err.join(' | ') : ''}`);
    if (!cadre) {
      let i = 0; while (i < x.cadre.length && x.cadre[i] === y.cadre[i]) i++;
      console.log('        avant : …' + x.cadre.slice(Math.max(0, i - 80), i + 120));
      console.log('        après : …' + y.cadre.slice(Math.max(0, i - 80), i + 120));
    }
    if (x.texte !== y.texte) {
      let i = 0; while (i < x.texte.length && x.texte[i] === y.texte[i]) i++;
      console.log('        avant : …' + x.texte.slice(Math.max(0, i - 50), i + 80));
      console.log('        après : …' + y.texte.slice(Math.max(0, i - 50), i + 80));
    }
  }
  console.log(ecarts ? `\n${ecarts} écart(s).` : '\nAucun écart.');
  return ecarts;
}

async function allerRetourEditeur() {
  // Adresse de l'éditeur : pages reprises et actualités (id lu en base), fiches produits (slug)
  const lire = (modele, slugs) => JSON.parse(execFileSync('php', ['artisan', 'tinker', '--execute',
    'echo json_encode(App\\Models\\' + modele + '::whereIn("slug", ' + JSON.stringify(slugs) + ')->pluck("id", "slug"));'], { encoding: 'utf8' }).trim() || '{}');
  const ids = lire('PageSite', SLUGS);
  const actualites = PAGES.filter((c) => c.startsWith('/actualites/')).map((c) => c.slice(12));
  const idsActualites = actualites.length ? lire('Article', actualites) : {};
  const editeur = (chemin, slug) => (chemin.startsWith('/produits/') ? '/admin/produits/' + chemin.slice(10) + '/editeur'
    : chemin.startsWith('/actualites/') ? idsActualites[chemin.slice(12)] && '/admin/actualites/' + idsActualites[chemin.slice(12)] + '/editeur'
      : ids[slug] && '/admin/pages/' + ids[slug] + '/editeur');
  const p = await nav.newPage();
  p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  await p.setViewport({ width: 1500, height: 950 });
  const err = [];
  p.on('pageerror', (e) => err.push(e.message));
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', EMAIL);
  await p.type('input[type="password"]', MDP);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.keyboard.press('Enter')]);
  let ecarts = 0;
  for (const [n, slug] of SLUGS.entries()) {
    const adresse = editeur(PAGES[n], slug);
    if (!adresse) { console.log('ÉCART  ' + slug + ' : pas encore dans l’éditeur'); ecarts++; continue; }
    await p.goto(SITE + adresse + (LANGUE === 'en' ? '?langue=en' : ''), { waitUntil: 'networkidle2' });
    await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper(), { timeout: 60000 });
    await att(2500);
    const reponse = p.waitForResponse((r) => r.url().includes('/contenu') && r.request().method() === 'POST', { timeout: 60000 });
    await p.evaluate(() => document.querySelector('[data-commande="acep-publier"]').click());
    const r = await reponse;
    const corps = await r.json().catch(() => ({}));
    const ok = r.status() === 200 && corps.publie;
    if (!ok) ecarts++;
    console.log(`${ok ? 'ok   ' : 'ÉCART'}  ${slug.padEnd(18)} republiée depuis l'éditeur (${r.status()}${corps.problemes ? ' : ' + corps.problemes.join(' ') : ''}${corps.avertissements?.length ? ' ; ' + corps.avertissements.join(' ') : ''})`);
    await att(500);
  }
  if (err.length) { console.log('Erreurs JavaScript : ' + err.join(' | ')); ecarts++; }
  return ecarts;
}

let code = 0;
if (mode === 'capturer' && a) await capturer(a);
else if (mode === 'comparer' && a && b) code = comparer(a, b) ? 1 : 0;
else if (mode === 'editeur') code = (await allerRetourEditeur()) ? 1 : 0;
else { console.log('Usage : capturer <dossier> | comparer <avant> <après> | editeur'); code = 2; }
await nav.close();
process.exitCode = code;
