/**
 * Contrôle du groupe P2-d de doc/AUDIT_EDITEUR.md (page et modèles) dans un vrai navigateur, avec le compte de .env :
 * fenêtre « Modèles » ouverte sur une page vide, modèle de page posé, bouton « + » sous une section (structure à
 * 3 colonnes), section prête insérée après la section choisie, lien choisi dans la liste des pages + nofollow,
 * « Changer l'image » et recherche dans la médiathèque, points de brouillon datés (Enregistrer) visibles dans
 * Historique, réglages de la page dans une fenêtre sans quitter l'éditeur, page enregistrée comme modèle, aperçu.
 * Page et modèle supprimés à la fin.
 *
 *   node tests/navigateur/editeur-modeles.mjs        (SITE= autre adresse)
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
const SLUG = 'essai-controle-modeles';
const MODELE = 'Modèle essai contrôle';
const CAPTURES = join(tmpdir(), 'acep-officiel-modeles');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString().trim();
const supprimer = () => artisan(`App\\Models\\PageSite::withTrashed()->where('slug', '${SLUG}')->get()->each->forceDelete(); App\\Models\\SectionModele::where('nom', '${MODELE}')->delete();`);
supprimer();

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
await p.setViewport({ width: 1440, height: 900 });
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));
p.on('dialog', (d) => d.accept(d.type() === 'prompt' ? MODELE : undefined));
const aller = async (chemin) => { await p.goto(SITE + chemin, { waitUntil: 'networkidle2', timeout: 90000 }); await att(400); };
const capture = (nom) => p.screenshot({ path: join(CAPTURES, nom + '.png') });
const attendreEditeur = async () => { await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 }); await att(900); };
const modalOuverte = () => p.evaluate(() => window.EditeurPagesAcep.instance.Modal.isOpen());
const cliquerDansModal = (texte, rang = 0) => p.evaluate((t, i) => {
  const boutons = [...document.querySelectorAll('.gjs-mdl-container button:not([data-apercu])')].filter((b) => b.closest('li, p, .ed-seg')?.textContent.includes(t) || b.textContent.trim() === t);
  boutons[i]?.click();
  return Boolean(boutons[i]);
}, texte, rang).then(async (ok) => { await att(500); return ok; });
const choisir = (selecteur, rang = 0) => p.evaluate((s, i) => { const ed = window.EditeurPagesAcep.instance; ed.select(ed.getWrapper().find(s)[i]); }, selecteur, rang).then(() => att(350));
const sousOnglet = (nom) => p.evaluate((n) => document.querySelector(`[data-sous-onglet="${n}"]`)?.click(), nom).then(() => att(250));
const nbVersions = (type) => Number(artisan(`echo App\\Models\\PageSite::where('slug', '${SLUG}')->first()->versions()->where('type', '${type}')->count();`).split('\n').pop());

try {
  await aller('/admin/login');
  await p.type('input[type="email"]', EMAIL);
  await p.type('input[type="password"]', MDP);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  await aller('/admin/pages/create');
  for (const [nom, valeur] of [['titre', 'Essai des modèles'], ['slug', SLUG]]) {
    await p.waitForSelector(`[id="form.${nom}"]`, { visible: true });
    await p.$eval(`[id="form.${nom}"]`, (el, v) => { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }, valeur);
    await att(300);
  }
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2', timeout: 60000 }), p.evaluate(() => [...document.querySelectorAll('button')].find((b) => /^Créer$/.test(b.innerText.trim())).click())]);
  await attendreEditeur();
  await att(600);

  // 1. Page vide : la fenêtre Modèles s'ouvre sur l'onglet Pages
  const onglet = await p.evaluate(() => document.querySelector('.gjs-mdl-container [data-onglet-modeles][aria-selected="true"]')?.textContent);
  verifier(await modalOuverte() && onglet === 'Pages', `Page vide : fenêtre « Modèles » ouverte sur l'onglet Pages (${onglet})`);
  await capture('modeles-pages');
  await cliquerDansModal('Page de présentation');
  const apresModele = await p.evaluate(() => window.EditeurPagesAcep.instance.getWrapper().components().length);
  verifier(apresModele === 4 && !(await modalOuverte()), `Modèle « Page de présentation » posé (${apresModele} sections)`);

  // 2. « + » sous la première section : structure à 3 colonnes insérée juste après
  const cadre = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const el = ed.getWrapper().components().at(0).getEl();
    const f = ed.Canvas.getFrameEl().getBoundingClientRect();
    const r = el.getBoundingClientRect();
    return { x: f.left + r.left + r.width / 2, y: f.top + r.top + r.height / 2 };
  });
  await p.mouse.move(cadre.x, cadre.y);
  await att(400);
  const plus = await p.evaluate(() => { const b = document.querySelector('.ed-plus'); return b && !b.hidden ? b.getBoundingClientRect().toJSON() : null; });
  verifier(Boolean(plus), 'Bouton « + » affiché sous la section survolée');
  if (plus) {
    await p.mouse.click(plus.x + plus.width / 2, plus.y + plus.height / 2);
    await att(500);
    const titre = await p.evaluate(() => document.querySelector('.gjs-mdl-title')?.textContent.trim());
    verifier(titre === 'Ajouter une section', `Choix de la structure ouvert (${titre})`);
    await capture('structure');
    await p.evaluate(() => document.querySelector('.gjs-mdl-container [data-structure="3"]').click());
    await att(500);
  }
  const structure = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const s = ed.getWrapper().components().at(1);
    return { total: ed.getWrapper().components().length, colonnes: s.find('[data-colonne]').length, choisie: ed.getSelected() === s };
  });
  verifier(structure.total === 5 && structure.colonnes === 3 && structure.choisie, `Section à 3 colonnes insérée après la première (${JSON.stringify(structure)})`);

  // 3. Fenêtre Modèles › Sections : « Étapes » insérée après la section choisie (la 3e)
  await choisir('section', 2);
  await p.evaluate(() => document.querySelector('[data-commande="acep-modeles"]').click());
  await att(500);
  await cliquerDansModal('Étapes (1, 2, 3)');
  const etapes = await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; return { total: ed.getWrapper().components().length, rang: ed.getWrapper().components().indexOf(ed.getWrapper().find('ol')[0].closest('section')) }; });
  verifier(etapes.total === 6 && etapes.rang === 3, `Section « Étapes » insérée après la section choisie (${JSON.stringify(etapes)})`);

  // 4. Lien : destination choisie dans la liste des pages, nofollow
  await choisir('a', 0);
  await sousOnglet('contenu');
  const lien = await p.evaluate(() => {
    const champ = document.querySelector('#ed-traits input[list="ed-pages-site"]');
    const options = document.querySelectorAll('#ed-pages-site option').length;
    const premiere = document.querySelector('#ed-pages-site option')?.value;
    champ.value = premiere;
    champ.dispatchEvent(new Event('change', { bubbles: true }));
    const caseNofollow = [...document.querySelectorAll('#ed-traits .ed-case input')][0];
    caseNofollow.checked = true;
    caseNofollow.dispatchEvent(new Event('change', { bubbles: true }));
    return { options, premiere, attributs: window.EditeurPagesAcep.instance.getSelected().getAttributes() };
  });
  verifier(lien.options > 3 && lien.attributs.href === lien.premiere && lien.attributs.rel === 'nofollow', `Lien : ${lien.options} pages proposées, destination ${lien.attributs.href}, rel=${lien.attributs.rel}`);

  // 5. Image : « Changer l'image », recherche dans la médiathèque
  await choisir('img', 1);
  await sousOnglet('contenu');
  const avant = await p.evaluate(() => window.EditeurPagesAcep.instance.getSelected().get('src'));
  const bouton = await p.evaluate(() => { const b = [...document.querySelectorAll('#ed-traits button')].find((x) => x.textContent.includes('Changer l’image')); b?.click(); return Boolean(b); });
  await att(600);
  verifier(bouton && await p.evaluate(() => Boolean(document.querySelector('.gjs-am-assets-cont'))), 'Bouton « Changer l’image » : médiathèque ouverte');
  const recherche = await p.evaluate(async () => {
    const champ = document.querySelector('.ed-recherche-medias');
    const tout = document.querySelectorAll('.gjs-am-asset').length;
    const nom = window.EditeurPagesAcep.instance.AssetManager.getAll().at(tout - 1).get('name');
    champ.value = nom.split(/\s+/)[0].slice(0, 12);
    champ.dispatchEvent(new Event('input', { bubbles: true }));
    await new Promise((r) => setTimeout(r, 200));
    const filtre = document.querySelectorAll('.gjs-am-asset').length;
    champ.value = 'zzzz-introuvable';
    champ.dispatchEvent(new Event('input', { bubbles: true }));
    await new Promise((r) => setTimeout(r, 200));
    const aucun = document.querySelectorAll('.gjs-am-asset').length;
    champ.value = '';
    champ.dispatchEvent(new Event('input', { bubbles: true }));
    return { champ: Boolean(champ), tout, filtre, aucun };
  });
  verifier(recherche.champ && recherche.filtre >= 1 && recherche.filtre <= recherche.tout && recherche.aucun === 0, `Recherche dans la médiathèque (${JSON.stringify(recherche)})`);
  await capture('mediatheque');
  // Choix d'une autre image (la dernière de la liste)
  await p.evaluate(() => { const a = [...document.querySelectorAll('.gjs-am-asset')].pop(); a.click(); a.dispatchEvent(new MouseEvent('dblclick', { bubbles: true })); });
  await att(500);
  const apres = await p.evaluate(() => window.EditeurPagesAcep.instance.getSelected().get('src'));
  verifier(apres && apres !== avant && !(await modalOuverte()), 'Image remplacée, fenêtre fermée');

  // 6. Enregistrer : point de brouillon daté ; second clic sans changement : aucun nouveau point
  await p.evaluate(() => document.querySelector('[data-commande="acep-enregistrer"]').click());
  await att(2500);
  const un = nbVersions('brouillon');
  await p.evaluate(() => document.querySelector('[data-commande="acep-enregistrer"]').click());
  await att(2500);
  verifier(un === 1 && nbVersions('brouillon') === 1, `Point de brouillon gardé à « Enregistrer », pas de doublon (${un})`);
  await p.evaluate(() => [...document.querySelectorAll('.ed-barre button')].find((b) => b.textContent.trim() === 'Historique').click());
  await p.waitForSelector('.fi-modal-window select, .fi-modal-window [role="combobox"], .fi-modal-window .fi-select-input', { timeout: 10000 }).catch(() => {});
  await att(800);
  const historique = await p.evaluate(() => document.querySelector('.fi-modal-window')?.innerText || '');
  const optionsHistorique = await p.evaluate(() => [...document.querySelectorAll('.fi-modal-window select option')].map((o) => o.textContent).join(' | '));
  verifier(/Brouillon enregistré/.test(historique + optionsHistorique), 'Historique : le point « Brouillon enregistré » est proposé');
  await capture('historique');
  await p.keyboard.press('Escape');
  await att(600);

  // 7. Réglages dans une fenêtre, sans quitter l'éditeur
  const composantsAvant = await p.evaluate(() => window.EditeurPagesAcep.instance.getWrapper().components().length);
  await p.evaluate(() => document.querySelector('.ed-barre button[wire\\:click="mountAction(\'reglages\')"]').click());
  await p.waitForSelector('.fi-modal-window input[id$="titre"]', { visible: true, timeout: 10000 });
  await att(500);
  const diffusion = await p.evaluate(() => document.querySelector('.fi-modal-window').innerText);
  verifier(/Page visible sur le site/.test(diffusion) && /Mise en ligne le/.test(diffusion), 'Fenêtre Réglages : visibilité et date de mise en ligne proposées');
  await capture('reglages');
  await p.evaluate(() => { const c = document.querySelector('.fi-modal-window input[id$="titre"]'); c.value = 'Essai des modèles (renommée)'; c.dispatchEvent(new Event('input', { bubbles: true })); c.dispatchEvent(new Event('change', { bubbles: true })); });
  await att(400);
  await p.evaluate(() => [...document.querySelectorAll('.fi-modal-window button')].find((b) => b.textContent.includes('Enregistrer les réglages')).click());
  await att(2000);
  const reglages = await p.evaluate(() => ({ nom: document.querySelector('.ed-nom')?.textContent.trim(), composants: window.EditeurPagesAcep.instance.getWrapper().components().length, adresse: location.pathname }));
  const titreBase = artisan(`echo App\\Models\\PageSite::where('slug', '${SLUG}')->first()->titre;`).split('\n').pop();
  verifier(reglages.nom === 'Essai des modèles (renommée)' && titreBase === reglages.nom && reglages.composants === composantsAvant && reglages.adresse.includes('/editeur'),
    `Réglages enregistrés sans quitter l'éditeur (${JSON.stringify(reglages)}, base : ${titreBase})`);

  // 8. Enregistrer la page comme modèle (Mes modèles)
  await p.evaluate(() => document.querySelector('[data-commande="acep-modeles"]').click());
  await att(500);
  await p.evaluate(() => document.querySelector('[data-onglet-modeles="miens"]').click());
  await att(300);
  await p.evaluate(() => document.querySelector('.gjs-mdl-container [data-enregistrer-page]').click());
  await att(2500);
  const mesModeles = await p.evaluate((m) => document.querySelector('.ed-bibliotheque-contenu')?.textContent.includes(m), MODELE);
  const genre = artisan(`echo App\\Models\\SectionModele::where('nom', '${MODELE}')->value('genre');`).split('\n').pop();
  verifier(mesModeles && genre === 'page', `Page enregistrée comme modèle (genre : ${genre}), listée dans « Mes modèles »`);
  await capture('mes-modeles');
  await p.evaluate(() => window.EditeurPagesAcep.instance.Modal.close());

  // 9. Aperçu du brouillon : sections, lien nofollow
  const apercu = await p.evaluate(() => [...document.querySelectorAll('.ed-barre a')].find((a) => a.textContent.trim() === 'Aperçu').href);
  await p.goto(apercu, { waitUntil: 'networkidle2' });
  const rendu = await p.evaluate(() => ({ sections: document.querySelectorAll('main section, .page-site section').length, nofollow: document.querySelectorAll('a[rel~="nofollow"]').length, colonnes: document.querySelectorAll('[data-colonnes] > [data-colonne]').length }));
  verifier(rendu.nofollow >= 1 && rendu.colonnes >= 3, `Aperçu : lien nofollow et colonnes rendus (${JSON.stringify(rendu)})`);
  await capture('apercu');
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
