/**
 * Écran Contenus › Conditions tarifaires et bloc « Conditions tarifaires », dans un vrai navigateur, avec le compte de .env :
 * liste rangée par tableau, modification d'un tarif visible aussitôt dans la rubrique et la page complète (puis remis),
 * champs du formulaire selon le tableau, bloc dans le panneau de l'éditeur et aperçu dans la page Crédit (rien n'est enregistré).
 *
 *   node tests/navigateur/conditions-tarifaires.mjs     (SITE= autre adresse ; captures dans %TEMP%/acep-officiel-conditions)
 */
import puppeteer from 'puppeteer-core';
import { execFileSync } from 'node:child_process';
import { mkdirSync, readFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const env = Object.fromEntries(readFileSync(new URL('../../.env', import.meta.url), 'utf8').split(/\r?\n/)
  .filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const EMAIL = process.env.ADMIN_EMAIL || env.ADMIN_EMAIL;
const MDP = process.env.ADMIN_PASSWORD || env.ADMIN_PASSWORD;
const CAPTURES = join(tmpdir(), 'acep-officiel-conditions');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString().trim();
const idLivret = artisan("echo App\\Models\\ConditionTarifaire::where('cle', 'livret')->value('id');");
const idCredit = artisan("echo App\\Models\\PageSite::where('slug', 'credit')->value('id');");
const remettre = () => artisan(`$l = App\\Models\\ConditionTarifaire::find(${idLivret}); $l->setTranslation('valeur', 'fr', '500 F CFA'); $l->save();`);

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
await p.setViewport({ width: 1440, height: 900 });
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));
p.on('dialog', (d) => d.accept());
const aller = async (chemin) => { await p.goto(SITE + chemin, { waitUntil: 'networkidle2', timeout: 90000 }); await att(400); };
const texte = () => p.evaluate(() => document.body.innerText);
const capture = (nom, plein = true) => p.screenshot({ path: join(CAPTURES, nom + '.png'), fullPage: plein });
const tableau = (cle) => p.evaluate((c) => document.querySelector(`[data-tarifs="${c}"]`)?.innerText || '', cle);

try {
  await aller('/admin/login');
  await p.type('input[type="email"]', EMAIL);
  await p.type('input[type="password"]', MDP);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);

  // Liste rangée par tableau, menu Contenus
  await aller('/admin/conditions-tarifaires');
  let t = await texte();
  verifier(t.includes('Conditions tarifaires') && ['Gestion du compte', 'Gestion du crédit', 'Épargne spécifique', 'Barème des frais proportionnels des cautions', 'Autres services (Mobile Money)'].every((g) => t.includes(g)), 'Liste : lignes rangées par tableau');
  verifier(t.includes('1,7867 %') && t.includes('Repris de la grille du simulateur'), 'Liste : taux du crédit repris de la grille du simulateur');
  const lignes = await p.$$eval('a[href*="/admin/conditions-tarifaires/"][href$="/edit"]', (a) => new Set(a.map((x) => x.href)).size);
  verifier(lignes === 44, `Liste : 44 lignes (${lignes})`);
  await capture('liste');

  // Modification d'un tarif : aussitôt dans la rubrique Services et la page complète
  await aller(`/admin/conditions-tarifaires/${idLivret}/edit`);
  t = await texte();
  verifier(t.includes('Prestation') && t.includes('Tarif') && t.includes('Fiches concernées'), 'Fiche : champs nommés comme les colonnes du tableau');
  await p.$eval('[id="form.valeur"]', (el) => { el.value = '600 F CFA'; el.dispatchEvent(new Event('input', { bubbles: true })); });
  await att(300);
  await Promise.all([
    p.waitForResponse((r) => r.url().includes('/livewire') && r.request().method() === 'POST', { timeout: 30000 }).catch(() => null),
    p.evaluate(() => [...document.querySelectorAll('button')].find((b) => /^(Enregistrer|Sauvegarder)/.test(b.innerText.trim()) && b.offsetParent).click()),
  ]);
  await att(1200);
  await aller('/services');
  verifier((await tableau('compte')).includes('Coût du livret') && (await tableau('compte')).includes('600 F CFA'), 'Services : nouveau tarif affiché');
  await aller('/conditions-tarifaires');
  verifier((await tableau('compte')).includes('600 F CFA'), 'Page Conditions tarifaires : nouveau tarif affiché');
  remettre();
  await aller('/services');
  verifier((await tableau('compte')).includes('500 F CFA'), 'Tarif remis à 500 F CFA');

  // Nouvelle ligne : les champs suivent les colonnes du tableau choisi (rien n'est créé)
  await aller('/admin/conditions-tarifaires/create');
  await p.evaluate(() => { const c = window.Livewire.all().find((x) => x.$wire?.data && 'tableau' in x.$wire.data); c.$wire.set('data.tableau', 'epargne_specifique'); });
  await att(1500);
  t = await texte();
  verifier(['Dépôt initial minimum', 'Dépôt mensuel minimum', 'Durée', 'Taux annuel'].every((c) => t.includes(c)), 'Nouvelle ligne : colonnes de l’épargne spécifique proposées');
  await capture('nouvelle-ligne', false);

  // Éditeur de la page Crédit : bloc dans le panneau, aperçu du tableau dans la page
  await aller(`/admin/pages/${idCredit}/editeur`);
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 });
  await att(1500);
  const bloc = await p.evaluate(() => [...document.querySelectorAll('#ed-blocs .gjs-block-label')].some((x) => x.textContent.trim() === 'Conditions tarifaires'));
  verifier(bloc, 'Éditeur : bloc « Conditions tarifaires » proposé');
  await p.waitForFunction(() => window.EditeurPagesAcep.instance.Canvas.getDocument().querySelector('[data-acep-bloc="conditions-tarifaires"] [data-tarifs="credit"]'), { timeout: 20000 }).catch(() => null);
  const apercu = await p.evaluate(() => window.EditeurPagesAcep.instance.Canvas.getDocument().querySelector('[data-acep-bloc="conditions-tarifaires"]')?.innerText || '');
  verifier(apercu.includes('Nos conditions de crédit') && apercu.includes('1,7867 %'), 'Éditeur : aperçu du tableau dans la page Crédit');
  await capture('editeur-credit', false);
} catch (e) {
  verifier(false, 'Arrêt du contrôle : ' + e.message);
} finally {
  remettre();
  verifier(err.length === 0, 'Aucune erreur JavaScript ni 500' + (err.length ? ' : ' + err.join(' | ') : ''));
  await nav.close();
  console.log(echecs ? `${echecs} échec(s)` : 'Tout est bon.');
  console.log('Captures : ' + CAPTURES);
  process.exit(echecs ? 1 : 0);
}
