/**
 * Contrôle des suites du groupe P3 (doc/AUDIT_EDITEUR.md) dans un vrai navigateur, avec le compte de .env :
 *   1. largeurs d'appareil personnalisées (bouton « Largeur… », raccourcis, réglage écrit pour la version qui contient
 *      la largeur, retour aux trois appareils) ;
 *   2. aperçu des modèles avant insertion (fenêtre « Modèles » : rendu réduit, ordinateur et téléphone, insertion depuis l’aperçu, retour) ;
 * Une page d'essai, supprimée à la fin.
 *
 *   node tests/navigateur/editeur-suites.mjs        (SITE= autre adresse)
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
const SLUG = 'essai-controle-suites';
const CAPTURES = join(tmpdir(), 'acep-officiel-suites');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString().trim();
const supprimer = () => artisan(`App\\Models\\PageSite::withTrashed()->where('slug', '${SLUG}')->get()->each->forceDelete();`);
supprimer();
const id = Number(artisan(`echo App\\Models\\PageSite::create(['slug' => '${SLUG}', 'titre' => ['fr' => 'Essai suites']])->id;`).split('\n').pop());

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
await p.setViewport({ width: 1440, height: 900 });
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));
p.on('dialog', (d) => d.accept());
const capture = (nom) => p.screenshot({ path: join(CAPTURES, nom + '.png') });
const ouvrir = async () => {
  await p.goto(`${SITE}/admin/pages/${id}/editeur`, { waitUntil: 'networkidle2', timeout: 90000 });
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 });
  await att(1300);
  await p.evaluate(() => window.EditeurPagesAcep.instance.Modal.close());
  await att(200);
};
const cliquerBloc = async (libelle) => {
  await p.evaluate(() => document.querySelector('.ed-onglets [data-onglet="blocs"]').click());
  await att(150);
  const ok = await p.evaluate((l) => { const b = [...document.querySelectorAll('#ed-blocs .gjs-block')].find((x) => x.querySelector('.gjs-block-label')?.textContent.trim() === l); b?.click(); return Boolean(b); }, libelle);
  if (!ok) throw new Error('Bloc introuvable : ' + libelle);
  await att(500);
};
const largeurCadre = () => p.evaluate(() => Math.round(document.querySelector('.gjs-frame').getBoundingClientRect().width));

try {
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', EMAIL);
  await p.type('input[type="password"]', MDP);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  await p.evaluate(() => { try { localStorage.removeItem('acep-editeur-largeur'); } catch {} });
  await ouvrir();
  await cliquerBloc('Section vide');
  await cliquerBloc('Titre de section');

  // 1. Largeurs personnalisées
  const bouton = await p.$('.ed-seg [data-largeur]');
  verifier(!!bouton, 'Bouton « Largeur… » dans la barre des appareils');
  await bouton.click();
  await att(200);
  const ouverte = await p.evaluate(() => !document.querySelector('.ed-largeur').hidden && document.activeElement?.id === 'ed-largeur-valeur');
  verifier(ouverte, 'Fenêtre de largeur ouverte, champ sélectionné');
  await p.evaluate(() => { document.getElementById('ed-largeur-valeur').value = ''; });
  await p.type('#ed-largeur-valeur', '500');
  await att(100);
  const aide = await p.$eval('.ed-largeur-aide', (x) => x.textContent);
  verifier(/version Téléphone/.test(aide), 'Aide : 500 px → version Téléphone (« ' + aide + ' »)');
  await p.keyboard.press('Enter');
  await att(800);
  verifier(Math.abs(await largeurCadre() - 500) <= 2, `Cadre à 500 px (${await largeurCadre()})`);
  verifier(await p.evaluate(() => document.querySelector('.ed-seg [data-largeur]').textContent.trim() === '500 px'
    && document.querySelector('.ed-seg [data-largeur]').classList.contains('on')
    && !document.querySelector('.ed-barre-appareils [data-appareil].on, .ed-seg[role="group"]:not(.ed-seg-petit) [data-appareil].on')), 'Bouton « 500 px » actif, les trois appareils non');
  await capture('largeur-500');

  // Réglage à 500 px : écrit pour la version Téléphone (@media max-width 600px)
  const media = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const t = ed.getWrapper().find('h2')[0];
    ed.select(t);
    t.addStyle({ 'font-size': '19px' });
    const regle = ed.Css.getRules(`#${t.getId()}`).find((r) => r.getStyle()['font-size'] === '19px');
    return regle?.get('mediaText') || '(aucune)';
  });
  verifier(/max-width:\s*600px/.test(media), 'Style posé à 500 px → règle @media ' + media);
  verifier(await p.evaluate(() => /Aperçu à 500 px/.test(document.querySelector('.ed-appareil-aide')?.textContent || '')
    && document.querySelector('.ed-appareil-choix [data-appareil="telephone"]')?.classList.contains('on')), 'Panneau : « Aperçu à 500 px », version Téléphone marquée');

  // Raccourci 1024 → ordinateur
  await bouton.click();
  await att(200);
  await p.click('.ed-largeur [data-valeur="1024"]');
  await att(800);
  verifier(Math.abs(await largeurCadre() - 1024) <= 2 && await p.evaluate(() => document.querySelector('.ed-largeur').hidden), `Raccourci 1024 : cadre à ${await largeurCadre()} px, fenêtre fermée`);
  const media2 = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const t = ed.getWrapper().find('h2')[0];
    t.addStyle({ 'letter-spacing': '1px' });
    return ed.Css.getRules(`#${t.getId()}`).find((r) => r.getStyle()['letter-spacing'] === '1px')?.get('mediaText') ?? '(aucune)';
  });
  verifier(media2 === '', 'Style posé à 1024 px → règle de base (ordinateur), media « ' + media2 + ' »');

  // Valeur hors bornes ramenée, retour à Tablette
  await bouton.click(); await att(200);
  await p.evaluate(() => { document.getElementById('ed-largeur-valeur').value = ''; });
  await p.type('#ed-largeur-valeur', '5000'); await p.keyboard.press('Enter'); await att(800);
  verifier(await p.evaluate(() => document.querySelector('.ed-seg [data-largeur]').textContent.trim()) === '1920 px', '5000 ramené à 1920 px');
  await p.click('.ed-seg [data-appareil="tablette"]'); await att(600);
  verifier(await p.evaluate(() => document.querySelector('.ed-seg [data-largeur]').textContent.trim() === 'Largeur…'
    && document.querySelector('.ed-seg [data-appareil="tablette"]').classList.contains('on')), 'Retour à Tablette : bouton redevenu « Largeur… »');
  // Échap ferme la fenêtre
  await bouton.click(); await att(200); await p.keyboard.press('Escape'); await att(150);
  verifier(await p.evaluate(() => document.querySelector('.ed-largeur').hidden && document.activeElement?.dataset.largeur !== undefined), 'Échap ferme la fenêtre, focus rendu au bouton');

  // 2. Aperçu des modèles avant insertion
  const avant = await p.evaluate(() => window.EditeurPagesAcep.instance.getWrapper().components().length);
  await p.evaluate(() => window.EditeurPagesAcep.instance.runCommand('acep-modeles', { onglet: 'sections' }));
  await att(300);
  verifier(await p.evaluate(() => document.querySelectorAll('.ed-modele [data-apercu]').length > 0
    && [...document.querySelectorAll('.ed-modele')].every((li) => li.querySelector('[data-apercu]'))), 'Bouton « Aperçu » sur chaque modèle');
  await capture('modeles-liste');
  const nomSection = await p.evaluate(() => { const li = document.querySelector('.ed-modele'); li.querySelector('[data-apercu]').click(); return li.querySelector('strong').textContent; });
  await att(1200);
  const apercu = await p.evaluate(() => {
    const f = document.querySelector('.ed-apercu-cadre iframe');
    const d = f?.contentDocument;
    return { ok: !!d?.querySelector('section'), feuilles: d?.querySelectorAll('link[rel="stylesheet"]').length || 0, police: d ? getComputedStyle(d.body).fontFamily : '',
      largeur: f?.style.width, cadre: document.querySelector('.ed-apercu-cadre').getBoundingClientRect().height, dialogue: Math.round(document.querySelector('.gjs-mdl-dialog').getBoundingClientRect().width),
      action: document.querySelector('.ed-apercu-barre [data-section]')?.textContent };
  });
  verifier(apercu.ok && apercu.feuilles > 0 && /Poppins/i.test(apercu.police), `Aperçu de « ${nomSection} » : section rendue avec les styles du site (${apercu.feuilles} feuille(s), police ${apercu.police.slice(0, 30)})`);
  verifier(apercu.largeur === '1280px' && apercu.cadre > 60 && apercu.dialogue > 700, `Rendu ordinateur réduit (cadre ${Math.round(apercu.cadre)} px de haut, fenêtre ${apercu.dialogue} px)`);
  await capture('apercu-modele-ordinateur');
  await p.click('[data-apercu-largeur="390"]'); await att(400);
  verifier(await p.evaluate(() => document.querySelector('.ed-apercu-cadre iframe').style.width === '390px'
    && document.querySelector('[data-apercu-largeur="390"]').classList.contains('on')), 'Aperçu téléphone : 390 px');
  await capture('apercu-modele-telephone');
  await p.click('[data-retour-modeles]'); await att(200);
  verifier(await p.evaluate(() => !document.querySelector('.ed-apercu-modele') && document.querySelectorAll('.ed-modele').length > 0), '« ← Retour » ramène à la liste des modèles');
  await p.evaluate(() => document.querySelector('.ed-modele [data-apercu]').click()); await att(500);
  await p.click('.ed-apercu-barre [data-section]'); await att(700);
  verifier(await p.evaluate((n) => !document.querySelector('.gjs-mdl-container')?.offsetParent && window.EditeurPagesAcep.instance.getWrapper().components().length === n + 1, avant),
    '« Insérer » depuis l’aperçu : fenêtre fermée, section ajoutée');
  // Modèle de page : aperçu de plusieurs sections
  await p.evaluate(() => window.EditeurPagesAcep.instance.runCommand('acep-modeles', { onglet: 'pages' })); await att(300);
  await p.evaluate(() => document.querySelector('.ed-modele [data-apercu]').click()); await att(1200);
  verifier(await p.evaluate(() => (document.querySelector('.ed-apercu-cadre iframe')?.contentDocument?.querySelectorAll('section').length || 0) >= 3
    && !!document.querySelector('.ed-apercu-barre [data-page]')), 'Aperçu d’un modèle de page : plusieurs sections, bouton « Utiliser »');
  await capture('apercu-modele-page');
  await p.evaluate(() => window.EditeurPagesAcep.instance.Modal.close()); await att(200);

  verifier(err.length === 0, 'Aucune erreur JavaScript ni erreur serveur' + (err.length ? ' : ' + err.join(' | ') : ''));
} finally {
  await nav.close();
  supprimer();
}
console.log(echecs ? `\n${echecs} échec(s). Captures : ${CAPTURES}` : `\nTout est bon. Captures : ${CAPTURES}`);
process.exit(echecs ? 1 : 0);
