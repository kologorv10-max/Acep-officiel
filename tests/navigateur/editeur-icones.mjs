/**
 * Contrôle du choix des icônes et des pictogrammes du site dans l'éditeur (demande du 21/12/2026), dans un vrai
 * navigateur, avec le compte de .env : icône au trait choisie dans une grille d'aperçus (noms français, recherche sans
 * accents), bloc « Pictogramme », « Changer le pictogramme » (grille des 27 dessins), taille, nom dans Calques,
 * enregistrement, aperçu du brouillon (icône dessinée, pictogramme chargé), onglet « Pictogrammes du site » de la
 * médiathèque. Page d'essai supprimée à la fin.
 *
 *   node tests/navigateur/editeur-icones.mjs        (SITE= autre adresse)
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
const SLUG = 'essai-controle-icones';
const CAPTURES = join(tmpdir(), 'acep-officiel-icones');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString().trim();
const supprimer = () => artisan(`App\\Models\\PageSite::withTrashed()->where('slug', '${SLUG}')->get()->each->forceDelete();`);
supprimer();
const id = Number(artisan(`echo App\\Models\\PageSite::create(['slug' => '${SLUG}', 'titre' => ['fr' => 'Essai icônes']])->id;`).split('\n').pop());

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


const grille = () => ed(() => { const z = document.querySelector('.ed-grille-choix'); return z ? [...z.querySelectorAll('.ed-choix-element')].filter((b) => !b.hidden).map((b) => b.dataset.cle) : null; });
const chercher = (texte) => ed((t) => { const r = document.querySelector('.ed-choix-recherche'); r.value = t; r.dispatchEvent(new Event('input')); }, texte);
const choisir = (cle) => ed((c) => document.querySelector(`.ed-choix-element[data-cle="${c}"]`).click(), cle);

try {
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', EMAIL);
  await p.type('input[type="password"]', MDP);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  await p.goto(`${SITE}/admin/pages/${id}/editeur`, { waitUntil: 'networkidle2', timeout: 90000 });
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 });
  await att(1300);
  await ed(() => window.EditeurPagesAcep.instance.Modal.close());

  await cliquerBloc('Section vide');
  await cliquerBloc('Icône');

  // Icône au trait : aperçu et nom français, plus de liste de noms anglais
  await selectionner('i[data-icon]');
  await att(300);
  const tIcone = await traits();
  const listeAnglaise = await ed(() => Boolean(document.querySelector('#ed-traits select[name="data-icon"], #ed-traits .gjs-trt-trait select option[value="shield-check"]')));
  verifier(tIcone.some((t) => /Bouclier, sécurité.*Choisir une icône/.test(t)) && !listeAnglaise, `Réglage de l’icône : ${tIcone.join(' | ')}`);
  await ed(() => document.querySelector('.ed-choix-trait-bouton').click());
  await att(300);
  const toutes = await grille();
  const apercus = await ed(() => document.querySelectorAll('.ed-choix-element .ed-choix-apercu svg').length);
  const choisieAvant = await ed(() => document.querySelector('.ed-choix-element[aria-selected="true"]')?.dataset.cle);
  verifier(toutes?.length === 73 && apercus === 73 && choisieAvant === 'shield-check', `Grille des icônes : ${toutes?.length} icônes, ${apercus} aperçus, actuelle « ${choisieAvant} »`);
  await capture('grille-icones');
  await chercher('telephone');
  const trouvees = await grille();
  verifier(trouvees.includes('phone') && trouvees.includes('smartphone') && trouvees.length < 8, `Recherche « telephone » (sans accent) : ${trouvees.join(', ')}`);
  await chercher('zzz');
  const vide = await ed(() => !document.querySelector('.ed-choix-vide').hidden);
  verifier(vide, 'Recherche sans résultat : message affiché');
  await chercher('');
  await choisir('phone');
  await att(300);
  const apres = await ed(() => { const e = window.EditeurPagesAcep.instance; const c = e.getSelected(); return [c.getAttributes()['data-icon'], Boolean(c.getEl().querySelector('svg')), Boolean(document.querySelector('.ed-grille-choix')?.isConnected && e.Modal.isOpen())]; });
  const nomTrait = await ed(() => document.querySelector('.ed-choix-trait-nom')?.textContent);
  verifier(apres[0] === 'phone' && apres[1] && !apres[2] && nomTrait === 'Téléphone', `Icône choisie : ${apres[0]}, dessinée ${apres[1]}, fenêtre fermée ${!apres[2]}, nom « ${nomTrait} »`);

  // Pictogramme : bloc, grille des 27 dessins, taille
  await cliquerBloc('Pictogramme');
  const picto = await ed(() => { const c = window.EditeurPagesAcep.instance.getSelected(); return [c?.get('type'), c?.getAttributes().src || c?.get('src')]; });
  verifier(picto[0] === 'acep-picto' && /\/images\/pictos\/marche\.webp$/.test(picto[1]), `Bloc Pictogramme posé : ${picto.join(' ')}`);
  const tPicto = await traits();
  verifier(tPicto.some((t) => /Changer le pictogramme/.test(t)) && tPicto.some((t) => /Taille/.test(t)), `Réglages du pictogramme : ${tPicto.join(' | ')}`);
  await ed(() => [...document.querySelectorAll('#ed-traits button')].find((b) => /Changer le pictogramme/.test(b.textContent)).click());
  await att(1200);
  const pictos = await grille();
  const charges = await ed(() => [...document.querySelectorAll('.ed-choix-apercu img')].filter((i) => i.complete && i.naturalWidth > 0).length);
  verifier(pictos?.length === 27 && charges === 27, `Grille des pictogrammes : ${pictos?.length} dessins, ${charges} images chargées`);
  await capture('grille-pictos');
  await chercher('epargne');
  const trouvesP = await grille();
  verifier(trouvesP.join() === 'epargne', `Recherche « epargne » : ${trouvesP.join(', ')}`);
  await choisir('epargne');
  await att(300);
  await ed(() => { const s = [...document.querySelectorAll('#ed-traits .gjs-trt-trait')].find((t) => /Taille/.test(t.textContent)).querySelector('select'); s.value = 'h-24 w-24'; s.dispatchEvent(new Event('change', { bubbles: true })); });
  await att(300);
  const final = await ed(() => { const c = window.EditeurPagesAcep.instance.getSelected(); return [c.getAttributes().src || c.get('src'), c.getClasses().join(' '), c.getName()]; });
  verifier(/epargne\.webp$/.test(final[0]) && /h-24 w-24/.test(final[1]) && !/h-16/.test(final[1]) && final[2] === 'Pictogramme : epargne', `Pictogramme changé : ${final.join(' — ')}`);

  // Enregistrement puis aperçu du brouillon
  await ed(() => window.EditeurPagesAcep.instance.runCommand('acep-enregistrer'));
  await att(2500);
  const html = artisan(`echo App\\Models\\PageSite::find(${id})->getTranslation('brouillon_html', 'fr');`);
  verifier(/data-icon="phone"/.test(html) && /src="\/images\/pictos\/epargne\.webp"/.test(html) && /h-24 w-24/.test(html) && !/<svg/.test(html), 'HTML enregistré : icône vide « phone », pictogramme en adresse relative, taille');
  await p.goto(`${SITE}/admin/apercu/pages/${id}/fr`, { waitUntil: 'networkidle2' });
  await att(500);
  const rendu = await ed(() => { const i = document.querySelector('main i[data-icon="phone"]'); const img = document.querySelector('main img[src*="pictos/epargne"]'); return [Boolean(i?.querySelector('svg')), img?.complete && img.naturalWidth > 0, img?.getBoundingClientRect().width]; });
  verifier(rendu[0] && rendu[1] && rendu[2] === 96, `Aperçu : icône dessinée ${rendu[0]}, pictogramme chargé ${rendu[1]} (${rendu[2]} px)`);
  await capture('apercu');

  // Médiathèque : onglet des pictogrammes
  await p.goto(`${SITE}/admin/mediatheque?tab=pictogrammes`, { waitUntil: 'networkidle2' });
  const onglet = await ed(() => [...document.querySelectorAll('.fi-tabs-item, [role="tab"]')].map((t) => t.textContent.replace(/\s+/g, ' ').trim()).find((t) => /Pictogrammes du site/.test(t)));
  const cartes = await ed(() => document.querySelectorAll('img[src*="pictos/"]').length);
  verifier(/Pictogrammes du site\s*27/.test(onglet || '') && cartes >= 10, `Médiathèque : onglet « ${onglet} », ${cartes} pictogrammes affichés`);
  await capture('mediatheque');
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
