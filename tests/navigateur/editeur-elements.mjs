/**
 * Contrôle du groupe P3-b de doc/AUDIT_EDITEUR.md (nouveaux éléments) dans un vrai navigateur, avec le compte de .env :
 * dans l'éditeur, blocs Onglets (ajout et retrait d'un onglet, tous les contenus visibles), Compteur animé (valeur
 * réglée dans le panneau), Encadré d'alerte (type), Partager la page et Fil d'Ariane ; publication refusée tant que
 * les textes d'exemple restent, puis acceptée ; sur la page publique, onglets cliquables, compteur qui défile jusqu'à
 * sa valeur, « Copier le lien », fil d'Ariane. Page d'essai supprimée à la fin.
 *
 *   node tests/navigateur/editeur-elements.mjs        (SITE= autre adresse)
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
const SLUG = 'essai-controle-elements';
const CAPTURES = join(tmpdir(), 'acep-officiel-elements');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString().trim();
const supprimer = () => artisan(`App\\Models\\PageSite::withTrashed()->where('slug', '${SLUG}')->get()->each->forceDelete();`);
supprimer();
const id = Number(artisan(`echo App\\Models\\PageSite::create(['slug' => '${SLUG}', 'titre' => ['fr' => 'Essai éléments']])->id;`).split('\n').pop());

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
  await cliquerBloc('Fil d’Ariane');
  await cliquerBloc('Onglets');
  await cliquerBloc('Compteur animé');
  await cliquerBloc('Encadré d’alerte');
  await cliquerBloc('Partager la page');
  await att(800);

  // Onglets : trois contenus visibles avec leur numéro, ajout puis retrait d'un onglet
  await selectionner('[data-tabs]');
  await att(300);
  const tOnglets = await traits();
  const visibles = await ed(() => window.EditeurPagesAcep.instance.getWrapper().find('[role="tabpanel"]').map((c) => [c.getEl().offsetHeight > 0, getComputedStyle(c.getEl(), '::before').content]));
  verifier(visibles.length === 3 && visibles.every(([v]) => v) && /onglet " counter|onglet 1/.test(visibles[0][1] + '') !== null, `Onglets : 3 contenus visibles dans l’éditeur (${visibles.map((v) => v[1]).join(', ')})`);
  verifier(tOnglets.some((t) => /Ajouter un onglet/.test(t)) && tOnglets.some((t) => /Retirer le dernier onglet/.test(t)), `Réglages des onglets : ${tOnglets.join(' | ')}`);
  await ed(() => window.EditeurPagesAcep.instance.runCommand('acep-ajouter-onglet'));
  await att(300);
  const apresAjout = await ed(() => { const w = window.EditeurPagesAcep.instance.getWrapper(); return [w.find('[role="tab"]').length, w.find('[role="tabpanel"]').length, w.find('[role="tab"]').at(-1).getEl().textContent.trim(), w.find('[role="tabpanel"]').at(-1).getAttributes()['data-panel']]; });
  await ed(() => window.EditeurPagesAcep.instance.runCommand('acep-retirer-onglet'));
  await att(300);
  const apresRetrait = await ed(() => { const w = window.EditeurPagesAcep.instance.getWrapper(); return [w.find('[role="tab"]').length, w.find('[role="tabpanel"]').length]; });
  verifier(apresAjout.join() === '4,4,Onglet 4,onglet-4' && apresRetrait.join() === '3,3', `Ajout d’un onglet (${apresAjout.join(', ')}) puis retrait (${apresRetrait.join(', ')})`);
  await capture('onglets-editeur');

  // Compteur : valeur réglée dans le panneau, chiffre affiché mis à jour ; chiffre non sélectionnable seul
  await selectionner('[data-compteur]');
  await att(300);
  await ed(() => { const champ = document.querySelector('#ed-traits input[type="number"]'); champ.value = '25000'; champ.dispatchEvent(new Event('change', { bubbles: true })); });
  await att(300);
  const compteur = await ed(() => { const c = window.EditeurPagesAcep.instance.getWrapper().find('[data-compteur-valeur]')[0]; return [c.getAttributes()['data-compteur-valeur'], c.getEl().textContent, c.get('selectable')]; });
  verifier(compteur[0] === '25000' && compteur[1] === '25 000' && compteur[2] === false, `Compteur : valeur 25000 → « ${compteur[1]} » (chiffre réglé dans le panneau seulement)`);

  // Encadré : type « Attention »
  await selectionner('[data-alerte]');
  await att(300);
  await ed(() => { const s = [...document.querySelectorAll('#ed-traits select')].find((x) => [...x.options].some((o) => /Attention/.test(o.text))); s.value = 'border-amber-500 bg-amber-50'; s.dispatchEvent(new Event('change', { bubbles: true })); });
  await att(300);
  const alerte = await ed(() => window.EditeurPagesAcep.instance.getWrapper().find('[data-alerte]')[0].getClasses().join(' '));
  verifier(/border-amber-500/.test(alerte) && /bg-amber-50/.test(alerte) && !/bg-mint-soft/.test(alerte), `Encadré d’alerte : type Attention (${alerte})`);
  await capture('elements-editeur');

  // Publication refusée tant que les textes d'exemple restent
  const refus = await ed(async () => {
    const r = await fetch(window.location.pathname.replace(/^\/admin\/pages\/(\d+)\/editeur.*/, '/admin/pages/$1/contenu'), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
      body: JSON.stringify({ langue: 'fr', html: window.EditeurPagesAcep.instance.getHtml(), css: window.EditeurPagesAcep.instance.getCss(), projet: JSON.stringify(window.EditeurPagesAcep.instance.getProjectData()), publier: true }) });
    return [r.status, (await r.json()).problemes?.join(' ') || ''];
  });
  verifier(refus[0] === 422 && /Premier onglet/.test(refus[1]) && /Intitulé du chiffre/.test(refus[1]) && /Titre de l’encadré/.test(refus[1]), `Publication refusée tant que les textes d’exemple restent (${refus[0]})`);

  // Textes réels, puis publication
  await ed(() => {
    const e = window.EditeurPagesAcep.instance;
    const remplacements = { 'Premier onglet': 'Conditions', 'Deuxième onglet': 'Pièces à fournir', 'Troisième onglet': 'Délais', 'Intitulé du chiffre': 'clients servis', 'Titre de l’encadré': 'Offre limitée', 'Le message à faire passer, en une ou deux phrases.': 'Jusqu’au 31 décembre.' };
    let n = 0;
    e.getWrapper().find('*').forEach((c) => { const el = c.getEl(); if (!el || el.children.length) return; const t = el.textContent.trim(); if (remplacements[t]) { c.components(remplacements[t]); } else if (t === 'Le contenu de cet onglet.') { n++; c.components(`Contenu numéro ${n}.`); } });
  });
  await att(300);
  await ed(() => window.EditeurPagesAcep.instance.runCommand('acep-publier'));
  await att(3000);
  const publiee = artisan(`echo App\\Models\\PageSite::find(${id})->publie ? 'oui' : 'non';`).split('\n').pop();
  verifier(publiee === 'oui', 'Page publiée une fois les textes remplacés');

  // Page publique
  await p.goto(`${SITE}/${SLUG}`, { waitUntil: 'networkidle2' });
  const etat = () => ed(() => [...document.querySelectorAll('[role="tabpanel"]')].map((x) => !x.hidden));
  const avant = await etat();
  await ed(() => document.querySelectorAll('[role="tab"]')[1].click());
  await att(200);
  const apres = await etat();
  const actif = await ed(() => document.querySelectorAll('[role="tab"]')[1].getAttribute('aria-selected'));
  verifier(avant.join() === 'true,false,false' && apres.join() === 'false,true,false' && actif === 'true', `Onglets du site : ${avant.join('/')} puis ${apres.join('/')} après clic`);

  const depart = await ed(() => document.querySelector('[data-compteur-valeur]').textContent);
  await ed(() => document.querySelector('[data-compteur]').scrollIntoView({ block: 'center' }));
  await att(2000);
  const fin = await ed(() => document.querySelector('[data-compteur-valeur]').textContent.replace(/\s/g, ' '));
  verifier(fin === '25 000', `Compteur du site : « ${depart.replace(/\s/g, ' ')} » au départ, « ${fin} » à l’écran`);

  const fond = await ed(() => getComputedStyle(document.querySelector('[data-alerte]')).backgroundColor);
  verifier(fond !== 'rgba(0, 0, 0, 0)', `Encadré « Attention » coloré sur le site (${fond})`);

  const fil = await ed(() => document.querySelector('nav[aria-label="Fil d’Ariane"]')?.textContent.replace(/\s+/g, ' ').trim());
  verifier(/Accueil \/ Essai éléments/.test(fil || ''), `Fil d’Ariane : ${fil}`);

  await ed(() => document.querySelector('[data-copier-lien]').click());
  await att(400);
  const copie = await ed(() => document.querySelector('[data-partage-etat]').textContent);
  const liens = await ed(() => [...document.querySelectorAll('[data-partage] a')].map((a) => new URL(a.href).hostname || a.protocol));
  verifier(copie === 'Lien copié' && !fenetres.some((m) => /Copiez/.test(m)), `Copier le lien (HTTP local, copie de repli) : « ${copie} »`);
  verifier(liens.join() === 'www.facebook.com,www.linkedin.com,wa.me,mailto:', `Liens de partage : ${liens.join(', ')}`);
  const scripts = await ed(() => [...document.scripts].map((s) => s.src).filter((s) => /facebook|linkedin|whatsapp/.test(s)));
  verifier(scripts.length === 0, 'Aucun script des réseaux sociaux chargé');
  await capture('page-publique');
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
