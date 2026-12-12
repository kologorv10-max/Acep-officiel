/**
 * Contrôle du groupe P3-a de doc/AUDIT_EDITEUR.md (confort de l'éditeur) dans un vrai navigateur, avec le compte de
 * .env : onglet Actions (liste, retour à un état, rétablissement), recherche rapide Ctrl+E, largeur du panneau
 * (glisser, retenue au rechargement, double-clic), réglages Opacité et Filtre, copier-coller d'une page à l'autre
 * (Ctrl+C dans une page, Ctrl+V dans une autre). Deux pages d'essai, supprimées à la fin.
 *
 *   node tests/navigateur/editeur-confort.mjs        (SITE= autre adresse)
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
const SLUGS = ['essai-controle-confort-a', 'essai-controle-confort-b'];
const CAPTURES = join(tmpdir(), 'acep-officiel-confort');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString().trim();
const supprimer = () => artisan(`App\\Models\\PageSite::withTrashed()->whereIn('slug', ['${SLUGS.join("','")}'])->get()->each->forceDelete();`);
supprimer();
const ids = SLUGS.map((slug, i) => Number(artisan(`echo App\\Models\\PageSite::create(['slug' => '${slug}', 'titre' => ['fr' => 'Essai confort ${i + 1}']])->id;`).split('\n').pop()));

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
await p.setViewport({ width: 1440, height: 900 });
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));
p.on('dialog', (d) => d.accept());
const capture = (nom) => p.screenshot({ path: join(CAPTURES, nom + '.png') });
const ouvrir = async (id) => {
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
const nb = () => p.evaluate(() => window.EditeurPagesAcep.instance.getWrapper().find('*').length);

try {
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', EMAIL);
  await p.type('input[type="password"]', MDP);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  await p.evaluate(() => { try { localStorage.removeItem('acep-editeur-largeur-panneau'); localStorage.removeItem('acep-editeur-presse-papiers'); } catch {} });
  await ouvrir(ids[0]);

  // 1. Actions : trois ajouts, une modification de style
  await cliquerBloc('Section vide');
  await cliquerBloc('Titre de section');
  await cliquerBloc('Paragraphe');
  await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; const t = ed.getWrapper().find('h2')[0]; ed.select(t); t.addStyle({ color: 'rgb(200, 0, 0)' }); });
  await att(300);
  await p.evaluate(() => document.querySelector('.ed-onglets [data-onglet="actions"]').click());
  await att(400);
  const actions = await p.evaluate(() => [...document.querySelectorAll('#ed-actions button')].map((b) => b.textContent.trim()));
  if (process.env.DETAIL) console.log(await p.evaluate(() => [...document.querySelectorAll('#ed-actions button')].map((b) => b.title).join('\n')));
  verifier(actions.length >= 4 && /Style/.test(actions[0]) && /Ajout/.test(actions.join(' ')) && /Page ouverte/.test(actions.at(-1)), `Onglet Actions : ${actions.length} lignes (${actions.slice(0, 3).join(' | ')} … ${actions.at(-1)})`);
  await capture('actions');
  const complet = await nb();
  await p.evaluate(() => [...document.querySelectorAll('#ed-actions button')].at(-1).click());
  await att(400);
  const vide = await p.evaluate(() => window.EditeurPagesAcep.instance.getWrapper().components().length);
  await p.evaluate(() => document.querySelector('#ed-actions button').click());
  await att(400);
  const retour = await nb();
  const rouge = await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; const t = ed.getWrapper().find('h2')[0]; return t && getComputedStyle(t.getEl()).color; });
  verifier(vide === 0 && retour === complet && rouge === 'rgb(200, 0, 0)', `Retour à l’état de départ puis à la dernière action (${vide} → ${retour}/${complet}, couleur ${rouge})`);

  // 2. Recherche rapide : Ctrl+E, « paragraphe », Entrée → bloc ajouté
  const avantRecherche = await p.evaluate(() => window.EditeurPagesAcep.instance.getWrapper().find('p').length);
  await p.evaluate(() => document.querySelector('.ed-barre').focus());
  await p.keyboard.down('Control'); await p.keyboard.press('e'); await p.keyboard.up('Control');
  await att(400);
  const ouverte = await p.evaluate(() => document.querySelector('.gjs-mdl-title')?.textContent.trim());
  await p.keyboard.type('bloc paragraphe');
  await att(200);
  const premiers = await p.evaluate(() => [...document.querySelectorAll('#ed-resultats li')].slice(0, 2).map((l) => l.textContent.trim()));
  await capture('recherche');
  await p.keyboard.press('Enter');
  await att(600);
  const apresRecherche = await p.evaluate(() => window.EditeurPagesAcep.instance.getWrapper().find('p').length);
  verifier(ouverte === 'Recherche rapide' && apresRecherche === avantRecherche + 1, `Ctrl+E : recherche rapide, « ${premiers[0]} » ajouté (${avantRecherche} → ${apresRecherche} paragraphes)`);
  const pages = await p.evaluate(() => { window.EditeurPagesAcep.instance.runCommand('acep-recherche-rapide'); const c = document.querySelector('.ed-recherche-rapide input'); c.value = 'page confort 2'; c.dispatchEvent(new Event('input')); return [...document.querySelectorAll('#ed-resultats li')].map((l) => l.textContent.trim()); });
  verifier(pages.some((t) => /Page\s+Essai confort 2/.test(t)), `Recherche rapide : autres pages proposées (${pages[0]})`);
  await p.evaluate(() => window.EditeurPagesAcep.instance.Modal.close());

  // 3. Opacité et filtre (onglet Style)
  await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; ed.select(ed.getWrapper().find('h2')[0]); });
  await att(300);
  await p.evaluate(() => document.querySelector('[data-sous-onglet="style"]').click());
  await att(300);
  const effets = await p.evaluate(async () => {
    const ed = window.EditeurPagesAcep.instance;
    const presents = ['opacity', 'filter'].every((x) => ed.StyleManager.getProperty('effets', x));
    ed.StyleManager.getProperty('effets', 'opacity').upValue('0.5');
    ed.StyleManager.getProperty('effets', 'filter').upValue('grayscale(1)');
    await new Promise((r) => setTimeout(r, 300));
    const st = getComputedStyle(ed.getSelected().getEl());
    return { presents, opacite: st.opacity, filtre: st.filter, visible: Boolean(document.querySelector('.gjs-sm-sector__effets')?.offsetParent) };
  });
  verifier(effets.presents && effets.visible && effets.opacite === '0.5' && effets.filtre === 'grayscale(1)', `Opacité et filtre appliqués (${JSON.stringify(effets)})`);

  // 4. Largeur du panneau : glisser la poignée, retenue au rechargement, double-clic = largeur d'origine
  const poignee = await p.evaluate(() => document.querySelector('.ed-poignee').getBoundingClientRect().toJSON());
  await p.mouse.move(poignee.x + 4, poignee.y + 200);
  await p.mouse.down();
  await p.mouse.move(poignee.x + 124, poignee.y + 200, { steps: 6 });
  await p.mouse.up();
  await att(300);
  const elargi = await p.evaluate(() => document.querySelector('.ed-panneau').offsetWidth);
  await capture('panneau-large');

  // 5. Copier dans cette page (Ctrl+C sur le titre), enregistrer, coller dans l'autre page (Ctrl+V)
  await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; ed.select(ed.getWrapper().find('h2')[0]); });
  await att(200);
  const frame = p.frames().find((f) => f !== p.mainFrame());
  const pos = await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; const r = ed.getSelected().getEl().getBoundingClientRect(); const f = ed.Canvas.getFrameEl().getBoundingClientRect(); return { x: f.left + r.left + 5, y: f.top + r.top + 5 }; });
  await p.mouse.click(pos.x, pos.y);
  await att(200);
  await frame.focus('body').catch(() => {});
  await p.keyboard.down('Control'); await p.keyboard.press('c'); await p.keyboard.up('Control');
  await att(300);
  const copie = await p.evaluate(() => { try { return JSON.parse(localStorage.getItem('acep-editeur-presse-papiers')); } catch { return null; } });
  verifier(copie?.html?.includes('<h2'), `Ctrl+C : élément gardé dans le navigateur (${copie?.nom})`);
  await p.evaluate(() => window.EditeurPagesAcep.instance.runCommand('acep-enregistrer'));
  await att(2000);

  await ouvrir(ids[1]);
  const largeurGardee = await p.evaluate(() => document.querySelector('.ed-panneau').offsetWidth);
  verifier(elargi >= 400 && largeurGardee === elargi, `Panneau élargi à ${elargi} px, largeur retenue à l’ouverture d’une autre page (${largeurGardee} px)`);
  await p.evaluate(() => document.querySelector('.ed-poignee').dispatchEvent(new MouseEvent('dblclick', { bubbles: true })));
  await att(200);
  verifier(await p.evaluate(() => document.querySelector('.ed-panneau').offsetWidth) === 300, 'Double-clic sur la poignée : largeur d’origine (300 px)');

  await cliquerBloc('Section vide');
  await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; ed.select(ed.getWrapper().find('.wrap')[0]); });
  const pos2 = await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; const r = ed.getSelected().getEl().getBoundingClientRect(); const f = ed.Canvas.getFrameEl().getBoundingClientRect(); return { x: f.left + r.left + 20, y: f.top + r.top + 20 }; });
  await p.mouse.click(pos2.x, pos2.y);
  await att(200);
  await p.keyboard.down('Control'); await p.keyboard.press('v'); await p.keyboard.up('Control');
  await att(600);
  const colle = await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; const t = ed.getWrapper().find('h2')[0]; return t ? { texte: t.getEl().textContent.trim(), couleur: getComputedStyle(t.getEl()).color } : null; });
  verifier(colle?.texte === 'Titre de la section' && colle.couleur === 'rgb(200, 0, 0)', `Ctrl+V dans une autre page : titre collé avec son style (${JSON.stringify(colle)})`);
  await capture('colle-autre-page');
  verifier(err.length === 0, 'Aucune erreur JavaScript ni erreur 500' + (err.length ? ' — ' + err.join(' | ') : ''));
} catch (e) {
  echecs++;
  console.log('ÉCHEC  ' + e.message);
  await capture('erreur').catch(() => {});
} finally {
  await p.evaluate(() => { try { localStorage.removeItem('acep-editeur-largeur-panneau'); localStorage.removeItem('acep-editeur-presse-papiers'); } catch {} }).catch(() => {});
  await nav.close();
  supprimer();
}
console.log(echecs ? `\n${echecs} échec(s). Captures : ${CAPTURES}` : `\nTout est bon. Captures : ${CAPTURES}`);
process.exit(echecs ? 1 : 0);
