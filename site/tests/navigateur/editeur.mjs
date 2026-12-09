/**
 * Contrôle de l'éditeur visuel (« Site web › Pages ») dans un vrai navigateur, avec le compte de .env :
 * création d'une page, ouverture de l'éditeur, ajout de blocs au clic, icônes dessinées, publication refusée tant
 * que les textes d'exemple restent, textes modifiés, publication, page publique (icônes dessinées par site.js),
 * puis la page d'essai est supprimée définitivement. Captures dans le dossier temporaire.
 *
 *   npm run controle:editeur        (SITE= autre adresse)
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
const SLUG = 'essai-controle-editeur';
const CAPTURES = join(tmpdir(), 'acep-officiel-editeur');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString();

// Page d'essai d'un contrôle précédent : supprimée
artisan(`App\\Models\\PageSite::withTrashed()->where('slug', '${SLUG}')->get()->each->forceDelete();`);

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
await p.setViewport({ width: 1440, height: 900 });
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));
p.on('dialog', (d) => d.accept());
const aller = async (chemin) => { await p.goto(SITE + chemin, { waitUntil: 'networkidle2', timeout: 90000 }); await att(400); };
const capture = (nom) => p.screenshot({ path: join(CAPTURES, nom + '.png') });
const texte = () => p.evaluate(() => document.body.innerText);
const champ = async (nom, valeur) => {
  const s = `[id="form.${nom}"]`;
  await p.waitForSelector(s, { visible: true });
  await p.$eval(s, (el, v) => { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }, valeur);
  await att(300);
};

try {
  await aller('/admin/login');
  await p.type('input[type="email"]', EMAIL);
  await p.type('input[type="password"]', MDP);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);

  // Menu : « Site web » en tête (Pages, Actualités, Médias)
  await aller('/admin/pages');
  const menu = await p.$$eval('.fi-sidebar-group', (gs) => gs.map((g) => g.innerText.replace(/\s+/g, ' ').trim()));
  const groupes = menu.filter((g) => !/^Tableau de bord$/.test(g));
  verifier(/^Site web Pages Actualités Médias/.test(groupes[0] || ''), 'Menu : « Site web » en tête (Pages, Actualités, Médias) — ' + (groupes[0] || ''));
  const t = await texte();
  verifier(['Toutes', 'Publiées', 'Brouillons', 'Programmées', 'Corbeille', 'Ajouter'].every((m) => t.includes(m)), 'Liste des pages : onglets et bouton « Ajouter »');

  // Création : titre → adresse proposée, puis ouverture de l'éditeur
  await aller('/admin/pages/create');
  await champ('titre', 'Essai du contrôle de l’éditeur');
  await champ('slug', SLUG);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2', timeout: 60000 }), p.evaluate(() => [...document.querySelectorAll('button')].find((b) => /^Créer$/.test(b.innerText.trim())).click())]);
  verifier(p.url().includes('/editeur'), 'Après la création, l’éditeur s’ouvre');
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 });
  await att(800);
  const blocs = await p.$$eval('#ed-blocs .gjs-block-label', (l) => l.map((x) => x.innerText.trim()));
  verifier(blocs.length >= 14 && blocs.includes('Bandeau de page') && blocs.includes('Trois cartes avec icône'), `Panneau des blocs (${blocs.length} blocs)`);

  // Ajout au clic : bandeau puis trois cartes (sections, l'une après l'autre)
  const cliquerBloc = async (libelle) => {
    await p.evaluate(() => document.querySelector('.ed-onglets [data-onglet="blocs"]').click());
    await att(200);
    // Famille éventuellement repliée : clic dans la page (même effet que le clic de la souris pour GrapesJS)
    await p.evaluate((l) => [...document.querySelectorAll('#ed-blocs .gjs-block')].find((b) => b.querySelector('.gjs-block-label')?.textContent.trim() === l).click(), libelle);
    await att(600);
  };
  await cliquerBloc('Bandeau de page');
  await cliquerBloc('Trois cartes avec icône');
  const structure = await p.evaluate(() => window.EditeurPagesAcep.instance.getWrapper().components().map((c) => c.get('tagName')));
  verifier(structure.length === 2 && structure.every((x) => x === 'section'), 'Deux sections ajoutées au clic, l’une après l’autre');
  const icones = await p.evaluate(() => [...window.EditeurPagesAcep.instance.Canvas.getDocument().querySelectorAll('i[data-icon]')].map((i) => Boolean(i.querySelector('svg'))));
  verifier(icones.length >= 4 && icones.every(Boolean), `Icônes dessinées dans l’éditeur (${icones.length})`);
  const filet = await p.evaluate(() => window.EditeurPagesAcep.instance.Canvas.getDocument().body.querySelector('h1') && getComputedStyle(window.EditeurPagesAcep.instance.Canvas.getDocument().querySelector('h1')).fontFamily);
  verifier(/Poppins/i.test(filet || ''), 'Feuille du site chargée dans l’éditeur (Poppins)');
  await capture('editeur-blocs');

  // Publication refusée : textes d'exemple, lien « # », image sans description
  const publier = async () => {
    const reponse = p.waitForResponse((r) => r.url().includes('/contenu') && r.request().method() === 'POST', { timeout: 30000 });
    await p.evaluate(() => document.querySelector('[data-commande="acep-publier"]').click());
    const r = await reponse;
    await att(1200);
    return r.status();
  };
  verifier(await publier() === 422, 'Publication refusée tant que les textes d’exemple restent');
  const rouges = await p.evaluate(() => window.EditeurPagesAcep.instance.Canvas.getDocument().querySelectorAll('.acep-a-corriger').length);
  verifier(rouges >= 5, `Éléments à corriger entourés en rouge (${rouges})`);
  verifier((await texte()).includes('Page non publiée'), 'Message « Page non publiée » affiché');
  await capture('editeur-refus');

  // Textes remplacés (comme une saisie sur place), lien renseigné
  await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const remplacements = {
      'Petit titre': 'Nos engagements', 'Titre de la page': 'Une microfinance proche de vous', 'Une phrase pour présenter la page.': 'Des solutions adaptées à chaque projet.',
      'Texte du bouton': 'Voir nos crédits', 'Titre de la section': 'Pourquoi ACEP', 'Une phrase pour présenter la section.': 'Trois raisons de nous faire confiance.',
      'Première carte': 'Sécurité', 'Deuxième carte': 'Rapidité', 'Troisième carte': 'Proximité', 'Une phrase pour expliquer ce point.': 'Un accompagnement de bout en bout.',
    };
    ed.getWrapper().find('*').forEach((c) => {
      if (c.is('textnode')) return;
      c.components().forEach((n) => { if (n.is('textnode') && remplacements[n.get('content').trim()]) n.set('content', remplacements[n.get('content').trim()]); });
    });
    ed.getWrapper().find('a').forEach((a) => a.addAttributes({ href: '/credit' }));
    ed.getModel().set('changesCount', ed.getDirtyCount() + 1);
  });
  verifier(await publier() === 200, 'Publication acceptée après correction');
  verifier((await texte()).includes('Page publiée'), 'Message « Page publiée »');
  await att(1500);
  verifier((await p.$eval('.ed-badge', (b) => b.innerText.trim())) === 'Publiée', 'Badge de l’éditeur : « Publiée »');
  await capture('editeur-publie');

  // HTML enregistré : icônes vides (dessinées par le site), pas de classe propre à l'éditeur
  const html = artisan(`echo App\\Models\\PageSite::where('slug', '${SLUG}')->first()->getTranslation('html', 'fr');`);
  const htmlPropre = /<i[^>]*data-icon="shield-check"[^>]*><\/i>/.test(html) && !html.includes('<svg') && !html.includes('src="http') && !html.includes('acep-a-corriger');
  verifier(htmlPropre, 'HTML enregistré propre (icônes vides, images en adresse relative, aucune marque de l’éditeur)' + (htmlPropre ? '' : ' : ' + html.slice(0, 1500)));

  // Page publique
  await aller('/' + SLUG);
  const pub = await texte();
  verifier(pub.includes('Une microfinance proche de vous') && pub.includes('Proximité'), 'Page publique : textes publiés');
  const iconesPub = await p.$$eval('main i[data-icon]', (is) => is.map((i) => Boolean(i.querySelector('svg'))));
  verifier(iconesPub.length >= 4 && iconesPub.every(Boolean), 'Page publique : icônes dessinées par le site');
  verifier((await p.title()).includes('Essai du contrôle'), 'Page publique : titre de l’onglet');
  await p.screenshot({ path: join(CAPTURES, 'page-publique.png'), fullPage: true });

  // Médiathèque
  await aller('/admin/mediatheque');
  const nbImages = await p.$$eval('.fi-ta-record img, .fi-ta-content-grid img', (i) => i.length);
  verifier(nbImages >= 20, `Médiathèque : grille d’images (${nbImages})`);
  await capture('mediatheque');

  // Corbeille : la page sort du site
  await aller('/admin/pages');
  await p.evaluate((slug) => {
    const ligne = [...document.querySelectorAll('tr')].find((tr) => tr.innerText.includes('/' + slug));
    [...ligne.querySelectorAll('button')].find((b) => b.textContent.trim() === 'Corbeille').click();
  }, SLUG);
  await att(1200);
  await p.evaluate(() => [...document.querySelectorAll('.fi-modal-window button')].find((b) => /Mettre à la corbeille/.test(b.innerText)).click());
  await att(1500);
  const rep = await p.goto(SITE + '/' + SLUG, { waitUntil: 'networkidle2' });
  verifier(rep.status() === 404, 'Page mise à la corbeille : 404 sur le site');
} catch (e) {
  echecs++;
  console.log('ÉCHEC  ' + e.message);
  await capture('erreur').catch(() => {});
} finally {
  artisan(`App\\Models\\PageSite::withTrashed()->where('slug', '${SLUG}')->get()->each->forceDelete();`);
}

verifier(!err.length, 'Aucune erreur JavaScript ni erreur 500' + (err.length ? ' : ' + err.join(' | ') : ''));
await nav.close();
console.log(echecs ? `\n${echecs} échec(s). Captures : ${CAPTURES}` : `\nTout est bon. Captures : ${CAPTURES}`);
process.exit(echecs ? 1 : 0);
