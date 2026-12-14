/**
 * Contrôle des suites du groupe P3 (doc/AUDIT_EDITEUR.md) dans un vrai navigateur, avec le compte de .env :
 *   1. largeurs d'appareil personnalisées (bouton « Largeur… », raccourcis, réglage écrit pour la version qui contient
 *      la largeur, retour aux trois appareils) ;
 *   3. redimensionnement à la souris : image (largeur en %), colonnes (répartition, une étape d’annulation) ;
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
import { repartir, seuilColonnes, borneLargeurImage, modeleColonnes } from '../../resources/js/editeur-pages/redimension.js';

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

// Calculs du redimensionnement (sans navigateur)
verifier(JSON.stringify(repartir([50, 50], 0, 72)) === '[70,30]' && JSON.stringify(repartir([25, 25, 25, 25], 1, 2)) === '[25,10,40,25]' && JSON.stringify(repartir([50, 50], 0, 99)) === '[90,10]', 'Répartition : pas de 5 %, 10 % au moins par colonne, autres colonnes inchangées');
verifier(seuilColonnes(['grid', 'md:grid-cols-2']) === 768 && seuilColonnes(['sm:grid-cols-2', 'lg:grid-cols-4']) === 1024 && seuilColonnes(['grid-cols-2']) === 0 && seuilColonnes(['grid']) === 768, 'Seuil des colonnes lu dans les classes (md 768, lg 1024, sans préfixe 0)');
verifier(borneLargeurImage('57.4%') === 57 && borneLargeurImage('3%') === 10 && borneLargeurImage('140') === 100 && modeleColonnes([70, 30]) === 'minmax(0, 70fr) minmax(0, 30fr)', 'Largeur d’image bornée de 10 à 100 %, modèle de grille');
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

  // 3. Redimensionnement à la souris
  await p.click('.ed-seg [data-appareil="ordinateur"]'); await att(600);
  await cliquerBloc('Image');
  const img = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const i = ed.getSelected();
    return { type: i?.get('type'), poignees: i?.get('resizable') };
  });
  verifier(img.type === 'image' && img.poignees?.cr === 1 && img.poignees?.br === 0, 'Image choisie : poignées gauche et droite seulement');
  const poignee = await p.evaluate(() => { const h = document.querySelector('.gjs-resizer-h-cr'); const r = h?.getBoundingClientRect(); return r && r.width ? { x: r.x + r.width / 2, y: r.y + r.height / 2 } : null; });
  verifier(!!poignee, 'Poignée droite affichée sur l’image');
  const largeurImg = () => p.evaluate(() => Math.round(window.EditeurPagesAcep.instance.getSelected().getEl().getBoundingClientRect().width));
  const l0 = await largeurImg();
  if (poignee) {
    await p.mouse.move(poignee.x, poignee.y); await p.mouse.down();
    await p.mouse.move(poignee.x - l0 * 0.2, poignee.y, { steps: 6 }); await p.mouse.move(poignee.x - l0 * 0.4, poignee.y, { steps: 6 });
    await p.mouse.up(); await att(400);
  }
  const regleImg = await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; const i = ed.getSelected(); return ed.Css.getRule('#' + i.getId())?.getStyle().width || ''; });
  const l1 = await largeurImg();
  verifier(/^\d+%$/.test(regleImg) && parseInt(regleImg) >= 45 && parseInt(regleImg) <= 75 && l1 < l0 * 0.8, `Image réduite à la souris : largeur « ${regleImg} » (${l0} → ${l1} px), entière en %`);
  await capture('redimension-image');
  await p.evaluate(() => window.EditeurPagesAcep.instance.UndoManager.undo()); await att(300);
  verifier(Math.abs(await largeurImg() - l0) <= 2, 'Une annulation rend sa largeur à l’image');
  await cliquerBloc('Galerie de photos');
  verifier(await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; const g = ed.getWrapper().find('[data-galerie] img')[0]; if (!g) return false; ed.select(g); return ed.getSelected().get('resizable') === false; }), 'Image d’une galerie : pas de poignée');

  await cliquerBloc('2 colonnes');
  const nbPoignees = () => p.evaluate(() => document.querySelectorAll('.ed-poignee-colonne').length);
  verifier(await nbPoignees() === 1, '2 colonnes choisies : une poignée entre les colonnes');
  const pc = await p.evaluate(() => { const r = document.querySelector('.ed-poignee-colonne').getBoundingClientRect(); const g = window.EditeurPagesAcep.instance.getSelected().getEl().getBoundingClientRect(); return { x: r.x + r.width / 2, y: r.y + Math.min(r.height / 2, 30), w: g.width }; });
  await p.mouse.move(pc.x, pc.y); await p.mouse.down();
  await p.mouse.move(pc.x + pc.w * 0.1, pc.y, { steps: 5 }); await p.mouse.move(pc.x + pc.w * 0.2, pc.y, { steps: 5 });
  await p.mouse.up(); await att(500);
  const colonnes = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const g = ed.getSelected();
    const regle = ed.Css.getRule('#' + g.getId(), { atRuleType: 'media', atRuleParams: '(min-width: 768px)' });
    const cols = [...g.getEl().children].map((c) => c.getBoundingClientRect().width);
    return { modele: regle?.getStyle()['grid-template-columns'] || '', ratio: cols[0] / (cols[0] + cols[1]), css: ed.getCss() };
  });
  const parts = [...colonnes.modele.matchAll(/(\d+)fr/g)].map((m) => Number(m[1]));
  verifier(parts.length === 2 && parts[0] + parts[1] === 100 && parts.every((x) => x % 5 === 0) && parts[0] >= 60, `Répartition écrite par pas de 5 % : « ${colonnes.modele} »`);
  verifier(Math.abs(colonnes.ratio * 100 - parts[0]) < 3, `Colonnes affichées selon la répartition (${Math.round(colonnes.ratio * 100)} %)`);
  verifier(/@media \(min-width: 768px\)/.test(colonnes.css), 'Règle pour les écrans à partir de 768 px (téléphone : colonnes empilées)');
  await capture('redimension-colonnes');
  await p.evaluate(() => window.EditeurPagesAcep.instance.UndoManager.undo()); await att(400);
  verifier(await p.evaluate(() => { const g = window.EditeurPagesAcep.instance.getSelected().getEl(); const c = [...g.children].map((x) => x.getBoundingClientRect().width); return Math.abs(c[0] - c[1]) < 3; }), 'Une annulation rend des colonnes égales');
  await p.click('.ed-seg [data-appareil="telephone"]'); await att(700);
  verifier(await nbPoignees() === 0, 'Téléphone : colonnes empilées, aucune poignée');
  await p.click('.ed-seg [data-appareil="ordinateur"]'); await att(700);
  // 1/3 et 2/3 : col-span retiré au premier geste
  await cliquerBloc('Colonnes 1/3 et 2/3');
  const pc2 = await p.evaluate(() => { const r = document.querySelector('.ed-poignee-colonne')?.getBoundingClientRect(); return r ? { x: r.x + r.width / 2, y: r.y + 20 } : null; });
  if (pc2) { await p.mouse.move(pc2.x, pc2.y); await p.mouse.down(); await p.mouse.move(pc2.x + 60, pc2.y, { steps: 5 }); await p.mouse.up(); await att(400); }
  verifier(!!pc2 && await p.evaluate(() => { const g = window.EditeurPagesAcep.instance.getSelected(); return !g.toHTML().includes('col-span') && /minmax\(0, \d+fr\) minmax\(0, \d+fr\)/.test(window.EditeurPagesAcep.instance.getCss()); }), 'Colonnes 1/3 et 2/3 : classe col-span retirée, deux parts écrites');

  verifier(err.length === 0, 'Aucune erreur JavaScript ni erreur serveur' + (err.length ? ' : ' + err.join(' | ') : ''));
} finally {
  await nav.close();
  supprimer();
}
console.log(echecs ? `\n${echecs} échec(s). Captures : ${CAPTURES}` : `\nTout est bon. Captures : ${CAPTURES}`);
process.exit(echecs ? 1 : 0);
