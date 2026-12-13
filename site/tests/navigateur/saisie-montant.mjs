/**
 * Montant saisi au clavier dans les simulateurs de crédit (fenêtre de l'accueil, fiche sur téléphone, page Crédit, anglais) :
 * mensualité recalculée, curseur et champ qui se suivent, montant borné (100 000 à 200 000 000 F) et mis en forme.
 *
 *   node tests/navigateur/saisie-montant.mjs     (SITE= autre adresse ; captures dans %TEMP%/acep-officiel-saisie)
 */
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
const DOSSIER = path.join(os.tmpdir(), 'acep-officiel-saisie'); fs.mkdirSync(DOSSIER, { recursive: true });
const pause = (ms) => new Promise((r) => setTimeout(r, ms));
const SITE = process.env.SITE || 'http://acep-officiel.test';
const mens = (a, m = 12, r = 0.017867) => Math.ceil(a * r / (1 - Math.pow(1 + r, -m)) / 10) * 10;
const n = (t) => +String(t).replace(/[^\d]/g, '');
let ko = 0;
const ok = (c, msg) => { console.log((c ? 'ok   ' : 'ÉCHEC') + ' ' + msg); if (!c) ko++; };
(async () => {
  const b = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage();
  const err = [];
  p.on('pageerror', (e) => err.push(e.message));
  p.on('console', (m) => { if (m.type() === 'error' && !/challenges\.cloudflare|turnstile|Failed to load resource/i.test(m.text())) err.push('console: ' + m.text()); });
  const saisir = async (sel, texte, entree = false) => {
    const f = await p.$(sel); await f.evaluate((x) => x.scrollIntoView({ block: 'center' }));
    await f.focus(); await f.evaluate((x) => x.select()); await p.keyboard.press('Backspace'); await f.type(texte);
    if (entree) await p.keyboard.press('Enter');
  };
  const lire = (sel) => p.$eval(sel, (x) => x.value);
  const sortie = (zone, cle) => p.$eval(zone, (z, c) => z.querySelector(`[data-out="${c}"]`).textContent, cle);

  await p.setViewport({ width: 1366, height: 900 });
  await p.goto(SITE + '/', { waitUntil: 'load' });
  // 2. Accueil, fenêtre du simulateur (ordinateur)
  await p.evaluate(() => document.querySelector('a[href="#simulateur"]').click()); await pause(400);
  const champ = 'dialog[open] [data-sim="credit"]:not(.md\\:hidden) input[type="text"][name="amount"]';
  await saisir(champ, '3200000');
  const zone = 'dialog[open] [data-sim="credit"]:not(.md\\:hidden)';
  ok(n(await sortie(zone, 'monthly')) === mens(3200000), 'Fenêtre : mensualité de 3 200 000 = ' + await sortie(zone, 'monthly'));
  await p.$eval(zone + ' input[type="range"]', (x) => { x.value = '1000000'; x.dispatchEvent(new Event('input', { bubbles: true })); });
  ok(n(await lire(champ)) === 1000000 && n(await sortie(zone, 'monthly')) === mens(1000000), 'Fenêtre : curseur → champ 1 000 000');
  const resume = await p.$eval('dialog[open] [data-rs-resume]', (x) => x.textContent.replace(/\u00a0/g, ' '));
  ok(resume.includes('1 000 000'), 'Fenêtre : encadré de rappel suit : ' + resume.trim().slice(0, 80));
  await p.screenshot({ path: DOSSIER + '/saisie-fenetre.png' });
  await saisir(champ, '50', true);
  ok(n(await lire(champ)) === 100000, 'Fenêtre : 50 ramené à 100 000 (Entrée)');
  await saisir(champ, '25000000', true);
  ok(n(await sortie(zone, 'monthly')) === mens(25000000) && (await lire(champ)).replace(/\s/g, ' ') === '25 000 000', 'Fenêtre : 25 000 000 accepté au-delà du curseur, mis en forme');
  await p.keyboard.press('Escape');

  // 3. Fiche Crédit TPE sur téléphone
  await p.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true });
  await p.goto(SITE + '/produits/credit-tpe', { waitUntil: 'load' });
  const tel = '[data-sim="credit"].md\\:hidden input[name="amount"]';
  ok(await p.$eval(tel, (x) => x.type) === 'text', 'Téléphone : champ de saisie au lieu de la liste');
  await saisir(tel, '750000');
  ok(n(await sortie('[data-sim="credit"].md\\:hidden', 'monthly')) === mens(750000), 'Téléphone : mensualité de 750 000');
  const f = await p.$(tel); const bb = await f.boundingBox();
  await p.screenshot({ path: DOSSIER + '/saisie-tel.png', clip: { x: 0, y: Math.max(0, bb.y - 150), width: 390, height: 500 } });
  ok(await p.evaluate(() => document.documentElement.scrollWidth <= 390), 'Téléphone : pas de débordement');

  // 4. Page Crédit (champ numérique existant) : borne à la sortie
  await p.setViewport({ width: 1366, height: 900 });
  await p.goto(SITE + '/credit', { waitUntil: 'load' });
  await saisir('#simulateur input[name=\"amount\"]', '4300000');
  ok(n(await sortie('#simulateur [data-sim="credit"]', 'monthly')) === mens(4300000), 'Page Crédit : 4 300 000 saisi');
  await saisir('#simulateur input[name=\"amount\"]', '50', true); 
  ok(n(await lire('#simulateur input[name="amount"]')) === 100000, 'Page Crédit : 50 ramené à 100 000');

  // 5. Anglais : séparateur virgule
  await p.goto(SITE + '/en', { waitUntil: 'load' });
  await p.evaluate(() => document.querySelector('a[href="#simulateur"]').click()); await pause(400);
  ok(await lire(champ) === '1,500,000', 'Anglais : montant de départ 1,500,000');
  await saisir(champ, '2,000,000', true);
  ok(n(await sortie(zone, 'monthly')) === mens(2000000) && (await lire(champ)) === '2,000,000', 'Anglais : 2,000,000 lu');

  ok(err.length === 0, 'Aucune erreur JavaScript' + (err.length ? ' : ' + err.join(' | ') : ''));
  await b.close();
  console.log(ko ? ko + ' échec(s)' : 'Tout est bon.');
  process.exitCode = ko ? 1 : 0;
})();
