/**
 * Contrôle de « Remplacer partout » dans l'éditeur (demande du 22/12/2026), dans un vrai navigateur, avec le compte de
 * .env : sur une page d'essai, une photo présente trois fois (dont une en adresse complète) et une autre photo ; « Changer
 * l'image » puis choix dans la médiathèque → encadré « figure aussi à 2 autres endroits » ; « Remplacer partout » change les
 * trois, pas l'autre ; « Seulement ici » n'en change qu'une ; enregistrement ; puis sur la page d'accueil (sans
 * enregistrer) : le grand portrait du bandeau propose de remplacer les autres visages de la même personne. Page d'essai
 * supprimée à la fin.
 *
 *   node tests/navigateur/editeur-photos.mjs        (SITE= autre adresse)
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
const SLUG = 'essai-controle-photos';
const CAPTURES = join(tmpdir(), 'acep-officiel-photos');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString().trim();
const supprimer = () => artisan(`App\\Models\\PageSite::withTrashed()->where('slug', '${SLUG}')->get()->each->forceDelete();`);
supprimer();
const id = Number(artisan(`echo App\\Models\\PageSite::create(['slug' => '${SLUG}', 'titre' => ['fr' => 'Essai photos']])->id;`).split('\n').pop());

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
await p.setViewport({ width: 1440, height: 900 });
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));
const fenetres = [];
p.on('dialog', (d) => { fenetres.push(d.message()); d.accept(); });
const capture = (nom) => p.screenshot({ path: join(CAPTURES, nom + '.png') });
const ed = (fn, ...a) => p.evaluate(fn, ...a);
const cliquerBloc = async (libelle) => {
  await ed(() => document.querySelector('.ed-onglets [data-onglet="blocs"]').click());
  await att(150);
  const ok = await ed((l) => { const b = [...document.querySelectorAll('#ed-blocs .gjs-block')].find((x) => x.querySelector('.gjs-block-label')?.textContent.trim().replace(/\s*↻$/, '') === l); b?.click(); return Boolean(b); }, libelle);
  if (!ok) throw new Error('Bloc introuvable : ' + libelle);
  await att(700);
};
const selectionner = (selecteur) => ed((s) => { const e = window.EditeurPagesAcep.instance; const c = e.getWrapper().find(s)[0]; e.select(c); return Boolean(c); }, selecteur);
const traits = () => ed(() => [...document.querySelectorAll('#ed-traits .gjs-trt-trait')].map((t) => t.textContent.trim().replace(/\s+/g, ' ')));


const encadre = () => ed(() => { const e = document.getElementById('ed-remplacer-photo'); return e && !e.hidden ? e.textContent.replace(/\s+/g, ' ').trim() : null; });
const sources = () => ed(() => window.EditeurPagesAcep.instance.getWrapper().find('img').map((c) => new URL(c.get('src'), location.href).pathname));
const changerImage = async (selecteur, indexAsset) => {
  await selectionner(selecteur);
  await att(300);
  await ed(() => [...document.querySelectorAll('#ed-traits button')].find((b) => /Changer l’image/.test(b.textContent)).click());
  await att(600);
  const choisie = await ed((i) => { const a = [...document.querySelectorAll('.gjs-am-asset-image, .gjs-am-asset')][i]; a.click(); a.dispatchEvent(new MouseEvent('dblclick', { bubbles: true })); return a.querySelector('.gjs-am-preview')?.style.backgroundImage || a.textContent.trim(); }, indexAsset);
  await att(500);
  return choisie;
};

try {
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', EMAIL);
  await p.type('input[type="password"]', MDP);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  await p.goto(`${SITE}/admin/pages/${id}/editeur`, { waitUntil: 'networkidle2', timeout: 90000 });
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 });
  await att(1300);
  await ed(() => window.EditeurPagesAcep.instance.Modal.close());
  await ed((site) => window.EditeurPagesAcep.instance.getWrapper().append(`<section class="py-10"><div class="wrap">
    <img id="v1" src="/images/maquette/visage-ousmane.webp" alt="Ousmane" class="h-40 w-40">
    <img id="v2" src="/images/maquette/visage-ousmane.webp" alt="" class="h-11 w-11 rounded-full">
    <img id="v3" src="${site}/images/maquette/visage-ousmane.webp" alt="" class="h-11 w-11 rounded-full">
    <img id="v4" src="/images/maquette/visage-mariam.webp" alt="" class="h-11 w-11 rounded-full"></div></section>`), SITE);
  await att(600);

  // Remplacer partout
  await changerImage('#v1', 0);
  const texte = await encadre();
  verifier(/figure aussi à 2 autres endroits/.test(texte || ''), `Encadré après le changement : « ${texte} »`);
  await capture('encadre');
  const nouvelle = (await sources())[0];
  verifier(!/visage-ousmane/.test(nouvelle), `Photo choisie dans la médiathèque : ${nouvelle}`);
  await ed(() => document.querySelector('#ed-remplacer-photo [data-remplacer="partout"]').click());
  await att(300);
  const apres = await sources();
  verifier(apres.slice(0, 3).every((s) => s === nouvelle) && /visage-mariam/.test(apres[3]) && (await encadre()) === null,
    `Remplacer partout : ${apres.map((s) => s.split('/').pop()).join(', ')} (encadré refermé)`);
  await ed(() => window.EditeurPagesAcep.instance.UndoManager.undo());
  await att(300);
  const annule = await sources();
  const annulations = annule.filter((s) => /visage-ousmane/.test(s)).length;
  verifier(annule[0] === nouvelle && annulations === 2, `Ctrl+Z annule « Remplacer partout » en une fois : ${annule.map((x) => x.split('/').pop()).join(', ')}`);
  // (Ctrl+Y ne rétablit pas un changement d'image : limite de GrapesJS, aussi sans « Remplacer partout ») : remis à la main
  await ed((n) => window.EditeurPagesAcep.instance.getWrapper().find('#v2, #v3').forEach((c) => c.set('src', n)), nouvelle);
  await ed(() => window.EditeurPagesAcep.instance.select(null));
  await att(300);

  // Seulement ici
  await changerImage('#v2', 1);
  const texte2 = await encadre();
  verifier(/figure aussi à 2 autres endroits/.test(texte2 || ''), `Deuxième changement : « ${texte2} »`);
  await ed(() => document.querySelector('#ed-remplacer-photo [data-remplacer="ici"]').click());
  await att(300);
  const ici = await sources();
  verifier(ici[1] !== ici[0] && ici[0] === ici[2] && (await encadre()) === null, `Seulement ici : ${ici.map((s) => s.split('/').pop()).join(', ')}`);

  // Photo unique : pas d'encadré
  await changerImage('#v4', 2);
  verifier((await encadre()) === null, 'Photo présente une seule fois : aucun encadré');

  await ed(() => window.EditeurPagesAcep.instance.runCommand('acep-enregistrer'));
  await att(2500);
  const html = artisan(`echo App\\Models\\PageSite::find(${id})->getTranslation('brouillon_html', 'fr');`);
  const fichier = nouvelle.split('/').pop();
  verifier((html.match(new RegExp(fichier.replace('.', '\\.'), 'g')) || []).length >= 2 && !/visage-ousmane/.test(html) && !/acep-officiel\.test/.test(html),
    `HTML enregistré : nouvelle photo en adresse relative, plus d’ancienne`);

  // Page d'accueil (sans enregistrer)
  const accueil = artisan("echo App\\Models\\PageSite::where('slug', 'accueil')->value('id');").split('\n').pop();
  await p.goto(`${SITE}/admin/pages/${accueil}/editeur`, { waitUntil: 'networkidle2', timeout: 90000 });
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 });
  await att(1500);
  await ed(() => window.EditeurPagesAcep.instance.Modal.close());
  const nombre = await ed(() => window.EditeurPagesAcep.instance.getWrapper().find('img').filter((c) => /visage-ousmane/.test(c.get('src'))).length);
  await ed(() => { const e = window.EditeurPagesAcep.instance; const c = e.getWrapper().find('img').find((x) => /visage-ousmane/.test(x.get('src')) && x.getEl().offsetWidth > 100); e.select(c); });
  await att(300);
  await ed(() => [...document.querySelectorAll('#ed-traits button')].find((b) => /Changer l’image/.test(b.textContent)).click());
  await att(600);
  await ed(() => { const a = document.querySelectorAll('.gjs-am-asset-image, .gjs-am-asset')[0]; a.click(); a.dispatchEvent(new MouseEvent('dblclick', { bubbles: true })); });
  await att(500);
  const texteAccueil = await encadre();
  verifier(new RegExp(`figure aussi à ${nombre - 1} autres endroits`).test(texteAccueil || ''), `Accueil : ${nombre} images d’Ousmane, encadré « ${texteAccueil} »`);
  await ed(() => document.querySelector('#ed-remplacer-photo [data-remplacer="partout"]').click());
  await att(300);
  const restantes = await ed(() => window.EditeurPagesAcep.instance.getWrapper().find('img').filter((c) => /visage-ousmane/.test(c.get('src'))).length);
  verifier(restantes === 0, `Accueil : tous les visages d’Ousmane remplacés (${restantes} restant)`);
  await capture('accueil');
  // Pas d'enregistrement : la page d'accueil reste telle quelle
  await ed(() => { window.onbeforeunload = null; window.EditeurPagesAcep.instance.UndoManager.clear?.(); });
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
