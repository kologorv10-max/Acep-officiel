/**
 * Contrôle du groupe P2-c de doc/AUDIT_EDITEUR.md (nouveaux blocs) dans un vrai navigateur, avec le compte de .env :
 * sections Témoignages et Étapes, Icône, Boîte d'icône, Carte avec image, Témoignage, Séparateur, Espace vide,
 * Galerie (photo ajoutée depuis la médiathèque), Carrousel, Réseaux sociaux, icône d'une ligne de liste ; publication
 * refusée tant que les textes d'exemple restent ; aperçu du brouillon (ordinateur et téléphone). Page supprimée à la fin.
 *
 *   node tests/navigateur/editeur-blocs.mjs        (SITE= autre adresse)
 */
import puppeteer from 'puppeteer-core';
import { readFileSync, mkdirSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const env = Object.fromEntries(readFileSync(new URL('../../.env', import.meta.url), 'utf8').split(/\r?\n/)
  .filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const EMAIL = process.env.ADMIN_EMAIL || env.ADMIN_EMAIL;
const MDP = process.env.ADMIN_PASSWORD || env.ADMIN_PASSWORD;
const SLUG = 'essai-controle-blocs';
const VIDEO = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';
const CAPTURES = join(tmpdir(), 'acep-officiel-blocs');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString();
const supprimer = () => artisan(`App\\Models\\PageSite::withTrashed()->where('slug', '${SLUG}')->get()->each->forceDelete();`);
supprimer();

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
await p.setViewport({ width: 1440, height: 900 });
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));
p.on('dialog', (d) => d.accept());
const aller = async (chemin) => { await p.goto(SITE + chemin, { waitUntil: 'networkidle2', timeout: 90000 }); await att(400); };
const capture = (nom) => p.screenshot({ path: join(CAPTURES, nom + '.png') });
const ED = 'window.EditeurPagesAcep.instance';
const attendreEditeur = async () => { await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 }); await att(900); };
const cliquerBloc = async (libelle) => {
  await p.evaluate(() => document.querySelector('.ed-onglets [data-onglet="blocs"]').click());
  await att(150);
  const trouve = await p.evaluate((l) => {
    const b = [...document.querySelectorAll('#ed-blocs .gjs-block')].find((x) => x.querySelector('.gjs-block-label')?.textContent.trim() === l);
    b?.click();
    return Boolean(b);
  }, libelle);
  if (!trouve) throw new Error('Bloc introuvable : ' + libelle);
  await att(600);
};
const choisir = (selecteur, rang = 0) => p.evaluate((s, i) => { const ed = window.EditeurPagesAcep.instance; ed.select(ed.getWrapper().find(s)[i]); }, selecteur, rang).then(() => att(300));
const sousOnglet = (nom) => p.evaluate((n) => document.querySelector(`[data-sous-onglet="${n}"]`).click(), nom).then(() => att(250));
const visible = (s) => p.evaluate((x) => { const e = document.querySelector(x); return Boolean(e && e.offsetParent !== null && getComputedStyle(e).display !== 'none'); }, s);


const valeurTrait = (libelle, texte) => p.evaluate((l, t) => {
  const trait = [...document.querySelectorAll('#ed-traits .gjs-trt-trait')].find((x) => x.textContent.includes(l));
  const s = trait?.querySelector('select');
  if (!s) return null;
  const o = [...s.options].find((x) => x.textContent.trim() === t);
  s.value = o.value; s.dispatchEvent(new Event('change', { bubbles: true }));
  return window.EditeurPagesAcep.instance.getSelected().getClasses().join(' ');
}, libelle, texte);

try {
  await aller('/admin/login');
  await p.type('input[type="email"]', EMAIL);
  await p.type('input[type="password"]', MDP);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  await aller('/admin/pages/create');
  for (const [nom, valeur] of [['titre', 'Essai des blocs'], ['slug', SLUG]]) {
    await p.waitForSelector(`[id="form.${nom}"]`, { visible: true });
    await p.$eval(`[id="form.${nom}"]`, (el, v) => { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }, valeur);
    await att(300);
  }
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2', timeout: 60000 }), p.evaluate(() => [...document.querySelectorAll('button')].find((b) => /^Créer$/.test(b.innerText.trim())).click())]);
  await attendreEditeur();

  // Sections prêtes, puis éléments dans une section vide
  await cliquerBloc('Témoignages');
  await cliquerBloc('Étapes (1, 2, 3)');
  await cliquerBloc('Section vide');
  for (const b of ['Icône', 'Boîte d’icône', 'Carte avec image', 'Témoignage', 'Séparateur', 'Espace vide', 'Galerie de photos', 'Carrousel de photos', 'Réseaux sociaux']) {
    await choisir('section', 2);
    await cliquerBloc(b);
  }
  const structure = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const wrap = ed.getWrapper().find('section')[2].find('.wrap')[0];
    return { sections: ed.getWrapper().components().length, types: wrap.components().map((c) => c.get('type')), temoignages: ed.getWrapper().find('figure').length, etapes: ed.getWrapper().find('ol > li').length };
  });
  verifier(structure.sections === 3 && structure.temoignages === 4 && structure.etapes === 3, `Sections Témoignages et Étapes posées (${JSON.stringify(structure)})`);
  verifier(['acep-separateur', 'acep-espaceur', 'acep-galerie', 'acep-carrousel', 'acep-dynamique'].every((t) => structure.types.includes(t)) && structure.types.length === 9, `Éléments posés dans la section choisie (${structure.types.join(', ')})`);

  // Réglages : séparateur, espace vide, icône, galerie
  await choisir('hr[data-separateur]');
  await sousOnglet('contenu');
  const sep = await valeurTrait('Style du trait', 'Trait épais turquoise');
  verifier(/border-t-4 border-mint/.test(sep || '') && !/border-black\/10/.test(sep), `Séparateur : style du trait (${sep})`);
  await choisir('[data-espaceur]');
  const esp = await valeurTrait('Hauteur', 'Grand (96 px)');
  const hEsp = await p.evaluate(() => Math.round(window.EditeurPagesAcep.instance.getSelected().getEl().getBoundingClientRect().height));
  verifier(/h-24/.test(esp || '') && hEsp === 96, `Espace vide : hauteur réglée (${hEsp} px)`);
  await choisir('section i[data-icon]', 0);
  // Icône choisie dans la grille d'aperçus (choix-icones.js)
  await p.evaluate(() => document.querySelector('#ed-traits .ed-choix-trait-bouton').click());
  await att(300);
  const icone = await p.evaluate(() => { document.querySelector('.ed-grille-choix .ed-choix-element[data-cle="star"]').click(); return window.EditeurPagesAcep.instance.getSelected().getAttributes()['data-icon']; });
  verifier(icone === 'star', 'Icône : choisie dans la liste');
  await choisir('[data-galerie]');
  const avant = await p.evaluate(() => window.EditeurPagesAcep.instance.getSelected().components().length);
  await p.evaluate(() => [...document.querySelectorAll('#ed-traits button')].find((b) => /Ajouter une photo/.test(b.textContent)).click());
  await p.waitForSelector('.gjs-am-asset', { visible: true, timeout: 10000 });
  await p.evaluate(() => document.querySelectorAll('.gjs-am-asset')[1]?.click() ?? document.querySelector('.gjs-am-asset').click());
  await att(500);
  const apres = await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; const g = ed.getWrapper().find('[data-galerie]')[0]; return { n: g.components().length, classes: g.components().at(-1).getClasses().join(' '), choisi: ed.getSelected()?.get('type') }; });
  verifier(apres.n === avant + 1 && /aspect-square/.test(apres.classes) && apres.choisi === 'image', `Galerie : photo ajoutée depuis la médiathèque (${avant} → ${apres.n})`);
  const colonnes = await (async () => { await choisir('[data-galerie]'); return valeurTrait('Photos par ligne', '4 par ligne (2 sur téléphone)'); })();
  verifier(/md:grid-cols-4/.test(colonnes || '') && !/md:grid-cols-3/.test(colonnes), `Galerie : photos par ligne (${colonnes})`);
  // Réseaux sociaux : aperçu (liens des Réglages)
  await p.waitForFunction(() => window.EditeurPagesAcep.instance.Canvas.getDocument().querySelector('[data-acep-bloc="reseaux"] a[href*="facebook"]'), { timeout: 15000 });
  verifier(true, 'Réseaux sociaux : aperçu avec le lien Facebook des Réglages');
  // Icône d'une ligne de liste réglable (liste à puces)
  await choisir('section', 2);
  await cliquerBloc('Liste à puces');
  await choisir('ul li i[data-icon]');
  const iconeListe = await p.evaluate(() => [...document.querySelectorAll('#ed-traits .gjs-label')].map((l) => l.textContent.trim()).join());
  verifier(/Icône/.test(iconeListe), `Liste à puces : icône de chaque ligne réglable (${iconeListe})`);
  await capture('editeur');

  // Publication refusée (textes d'exemple des nouveaux blocs) ; brouillon enregistré, aperçu du brouillon
  const reponse = p.waitForResponse((r) => r.url().includes('/contenu') && r.request().method() === 'POST', { timeout: 30000 });
  await p.evaluate(() => window.EditeurPagesAcep.instance.runCommand('acep-publier'));
  const r = await reponse;
  const corps = await r.json().catch(() => ({}));
  const listes = (corps.problemes || []).join(' ');
  verifier(r.status() === 422 && ['Prénom Nom', 'Première étape', 'Titre de la carte'].every((t) => listes.includes(t)), 'Publication refusée tant que les textes d’exemple des nouveaux blocs restent');
  const apercu = await p.$eval('.ed-barre a[href*="apercu"]', (a) => a.href);
  await p.goto(apercu, { waitUntil: 'networkidle2' });
  await att(800);
  const pub = await p.evaluate(() => {
    const c = document.querySelector('[data-carrousel]');
    const fleches = c?.nextElementSibling?.querySelectorAll('button') || [];
    return { hr: getComputedStyle(document.querySelector('hr[data-separateur]')).borderTopWidth, esp: Math.round(document.querySelector('[data-espaceur]').getBoundingClientRect().height),
      galerie: document.querySelectorAll('[data-galerie] img').length, fleches: fleches.length, flechesVisibles: c?.nextElementSibling && !c.nextElementSibling.hidden,
      reseaux: [...document.querySelectorAll('a[aria-label^="Facebook"], a[aria-label^="WhatsApp"]')].length, temoignages: document.querySelectorAll('figure blockquote').length,
      icones: [...document.querySelectorAll('[data-carrousel] + div i[data-icon], figure i[data-icon]')].every((i) => i.querySelector('svg')) };
  });
  verifier(pub.hr === '4px' && pub.esp === 96 && pub.galerie === 4 && pub.temoignages === 4 && pub.icones, `Aperçu : séparateur, espace, galerie (4 photos), témoignages (${JSON.stringify(pub)})`);
  verifier(pub.fleches === 2 && pub.reseaux >= 2, `Aperçu : flèches du carrousel (${pub.fleches}, visibles : ${pub.flechesVisibles}), liens des réseaux (${pub.reseaux})`);
  if (pub.flechesVisibles) {
    const g0 = await p.$eval('[data-carrousel]', (c) => c.scrollLeft);
    await p.evaluate(() => document.querySelector('[data-carrousel]').nextElementSibling.querySelectorAll('button')[1].click());
    await att(900);
    const g1 = await p.$eval('[data-carrousel]', (c) => c.scrollLeft);
    verifier(g1 > g0, `Carrousel : la flèche fait défiler (${g0} → ${Math.round(g1)})`);
  }
  await capture('apercu');
  await p.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true });
  await p.goto(apercu, { waitUntil: 'networkidle2' });
  const deborde = await p.evaluate(() => document.documentElement.scrollWidth > innerWidth);
  verifier(!deborde, 'Téléphone : aucun débordement horizontal');
  await capture('apercu-telephone');
  verifier(err.length === 0, 'Aucune erreur JavaScript ni erreur 500' + (err.length ? ' — ' + err.join(' | ') : ''));
} catch (e) {
  echecs++;
  console.log('ÉCHEC  ' + e.message);
  await capture('erreur').catch(() => {});
} finally {
  await nav.close();
  supprimer();
}
console.log(echecs ? `\n${echecs} échec(s). Captures : ${CAPTURES}` : `\nTout est bon. Captures : ${CAPTURES}`);
process.exit(echecs ? 1 : 0);
