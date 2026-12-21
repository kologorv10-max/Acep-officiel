/**
 * Contrôle du style d'un élément à l'intérieur d'un bloc de données (10/12/2026, comme Elementor) : page d'essai avec le
 * bloc « Formulaire de contact », clic sur le bouton Envoyer du bloc, couleur de fond libre, enregistrement, bouton repeint
 * dans l'aperçu du site ; page supprimée à la fin.
 *
 *   node tests/navigateur/style-blocs.mjs [capture.png]
 */
import puppeteer from 'puppeteer-core';
import { readFileSync, writeFileSync, unlinkSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const att = (ms) => new Promise((r) => setTimeout(r, ms));

// Code PHP passé par un fichier (pas de souci d'échappement dans le shell)
function php(code) {
  const fichier = join(tmpdir(), 'acep-style-blocs.php');
  writeFileSync(fichier, '<?php ' + code);
  try {
    return execFileSync('php', ['artisan', 'tinker', '--execute=require ' + JSON.stringify(fichier.replace(/\\/g, '/')) + ';'], { env: { ...process.env, XDEBUG_MODE: 'off' } }).toString().trim();
  } finally { unlinkSync(fichier); }
}
const ID = php(`$p = App\\Models\\PageSite::create(['slug' => 'essai-style-blocs', 'titre' => ['fr' => 'Essai style blocs']]);
$p->enregistrerBrouillon('fr', '<section><div class="wrap"><h2>Essai</h2></div></section><div data-acep-bloc="formulaire-contact"></div>', '', []);
$p->setTranslation('brouillon_projet', 'fr', ''); $p->save(); echo $p->id;`).split(/\s+/).pop();

const nav = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
let ok = false;
try {
  const p = await nav.newPage();
  p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  await p.setViewport({ width: 1440, height: 900 });
  const err = []; p.on('pageerror', (e) => err.push(e.message));
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', env.ADMIN_EMAIL); await p.type('input[type="password"]', env.ADMIN_PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  await p.goto(SITE + '/admin/pages/' + ID + '/editeur', { waitUntil: 'networkidle2' });
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 });
  await att(3500);
  let cadre = null;
  for (const f of p.frames()) { if (await f.evaluate(() => !!document.querySelector('[data-acep-bloc] form')).catch(() => false)) { cadre = f; break; } }
  const bouton = await cadre.evaluateHandle(() => document.querySelector('[data-acep-bloc] form button[type="submit"]'));
  await bouton.evaluate((n) => n.scrollIntoView({ block: 'center' })); await att(300);
  await bouton.click(); await att(800);
  const encadre = await p.$eval('#ed-sous-element', (b) => b.innerText.replace(/\s+/g, ' '));
  // Couleur de fond (2e réglage de couleur) : code libre
  await p.evaluate(() => { const c = document.querySelectorAll('#ed-styles .acep-couleur')[1]; const t = c.querySelector('.acep-couleur-texte'); t.value = '#e4572e'; t.dispatchEvent(new Event('change', { bubbles: true })); });
  await att(600);
  const css = await p.evaluate(() => window.EditeurPagesAcep.instance.getCss());
  const regle = (css.match(/#[\w-]+ > [^{]*button[^{]*\{[^}]*\}/) || [''])[0];
  await p.evaluate(() => [...document.querySelectorAll('button')].find((b) => b.innerText.trim() === 'Enregistrer').click());
  await att(2500);
  const ap = await nav.newPage();
  ap.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  await ap.goto(SITE + '/admin/apercu/pages/' + ID + '/fr', { waitUntil: 'load' }); await att(500);
  const fondSite = await ap.evaluate(() => getComputedStyle(document.querySelector('form#ct button[type="submit"]')).backgroundColor);
  console.log(`${/bouton du bloc/i.test(encadre) ? 'ok   ' : 'ÉCHEC'}  Clic sur le bouton du bloc : « ${encadre.slice(0, 70)}… »`);
  console.log(`${/e4572e/.test(regle) ? 'ok   ' : 'ÉCHEC'}  Règle de style créée : ${regle}`);
  console.log(`${fondSite === 'rgb(228, 87, 46)' ? 'ok   ' : 'ÉCHEC'}  Bouton repeint dans l’aperçu du site (${fondSite})`);
  if (process.argv[2]) await p.screenshot({ path: process.argv[2] });
  ok = /bouton du bloc/i.test(encadre) && /e4572e/.test(regle) && fondSite === 'rgb(228, 87, 46)' && err.length === 0;
  if (err.length) console.log('Erreurs JavaScript :', err.join(' | '));
} finally {
  await nav.close();
  php(`App\\Models\\PageSite::withTrashed()->find(${Number(ID)})?->forceDelete();`);
}
console.log(ok ? '\nTout est bon.' : '\nÉCHEC');
process.exit(ok ? 0 : 1);
