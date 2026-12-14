/**
 * Conditions tarifaires officielles (janvier 2025) dans le simulateur de crédit et les fiches :
 * taux TPE 1,7867 % / PME 1,483 % par mois, frais de gestion selon la durée, bascule PME, fiches et document.
 *
 *   node tests/navigateur/tarifs-officiels.mjs     (SITE= autre adresse ; captures dans %TEMP%/acep-officiel-tarifs)
 */
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
const DOSSIER = path.join(os.tmpdir(), 'acep-officiel-tarifs'); fs.mkdirSync(DOSSIER, { recursive: true });
const pause = (ms) => new Promise((r) => setTimeout(r, ms));
const SITE = process.env.SITE || 'http://acep-officiel.test';
const mens = (a, m, r) => Math.ceil(a * r / (1 - Math.pow(1 + r, -m)) / 10) * 10;
const n = (t) => +String(t).replace(/[^\d]/g, '');
let ko = 0;
const ok = (c, msg) => { console.log((c ? 'ok   ' : 'ÉCHEC') + ' ' + msg); if (!c) ko++; };
(async () => {
  const b = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage();
  await p.setViewport({ width: 1366, height: 900 });
  const err = [];
  p.on('pageerror', (e) => err.push(e.message));
  p.on('console', (m) => { if (m.type() === 'error' && !/challenges\.cloudflare|turnstile|Failed to load resource/i.test(m.text())) err.push('console: ' + m.text()); });
  const aller = async (u) => { await p.goto(SITE + u, { waitUntil: 'load' }); await pause(400); };
  const sortie = (zone, cle) => p.$eval(zone, (z, c) => z.querySelector(`[data-out="${c}"]`)?.textContent ?? '', cle);

  // Page Crédit (fenêtre de simulation) : 1 500 000 F, 12 mois, Commerce → taux TPE, frais 1 %
  await aller('/credit');
  const zone = '[data-sim="credit"].md\\:block';
  const sel = (nom) => zone + ' [name="' + nom + '"]';
  const choisir = async (s, v) => { await p.$eval(s, (x, val) => { x.value = val; x.dispatchEvent(new Event('change', { bubbles: true })); x.dispatchEvent(new Event('input', { bubbles: true })); }, v); await pause(250); };
  const montant = n(await p.$eval(sel('amount'), (x) => x.value));
  ok(montant === 1500000 && n(await sortie(zone, 'monthly')) === mens(montant, 12, 0.017867), `Crédit : mensualité au taux TPE (${await sortie(zone, 'monthly')} pour ${montant})`);
  ok(n(await sortie(zone, 'frais')) === 15000 && (await sortie(zone, 'frais_taux')).startsWith('1'), `Crédit : frais de gestion 1 % sur 12 mois (${await sortie(zone, 'frais')} F, ${await sortie(zone, 'frais_taux')})`);
  for (const [mois, taux] of [['3', 0.0025], ['6', 0.005], ['18', 0.015], ['24', 0.015]]) {
    if (!(await p.$(zone + ' select[name="months"] option[value="' + mois + '"]'))) continue;
    await choisir(sel('months'), mois);
    ok(n(await sortie(zone, 'frais')) === Math.round(montant * taux), `Crédit : frais ${taux * 100} % sur ${mois} mois (${await sortie(zone, 'frais')})`);
  }
  await choisir(sel('months'), '12');
  await choisir(sel('activite'), 'entreprise');
  ok(n(await sortie(zone, 'monthly')) === mens(montant, 12, 0.01483), `Crédit : activité PME → taux 1,483 % (${await sortie(zone, 'monthly')})`);
  ok(n(await sortie(zone, 'frais')) === Math.round(montant * 0.0106), `Crédit : frais PME 1,06 % (${await sortie(zone, 'frais')})`);
  const mention = await p.$eval(zone, (s) => s.innerText);
  ok(mention.includes('1,7867 % par mois hors taxes') && mention.includes('1,483 % pour le Crédit PME') && !mention.includes('indicatif'), 'Crédit : mention officielle (hors taxes, sans « indicatif »)');
  await p.screenshot({ path: path.join(DOSSIER, 'credit.png'), clip: await (await p.$(zone)).boundingBox() });

  // Fiche Crédit PME : PME choisi d'office
  await aller('/produits/credit-pme');
  ok(await p.$eval(sel('activite'), (x) => x.value) === 'entreprise' && n(await sortie(zone, 'frais')) === Math.round(n(await p.$eval(sel('amount'), (x) => x.value)) * 0.0106), 'Fiche PME : activité PME et frais 1,06 % d\'office');
  const tf = await p.evaluate(() => document.body.innerText);
  ok(tf.includes('1,483') && /Orange Money/.test(tf), 'Fiche PME : taux et Orange Money dans le texte');

  // Téléphone : la fenêtre compacte affiche aussi les frais
  await p.setViewport({ width: 390, height: 844, isMobile: true });
  await aller('/produits/credit-tpe');
  const zt = '[data-sim="credit"].md\\:hidden';
  ok(n(await sortie(zt, 'frais')) > 0 && (await p.$eval(zt, (z) => z.innerText)).includes('Frais de gestion'), `Téléphone : frais affichés (${await sortie(zt, 'frais')})`);
  ok(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Téléphone : pas de débordement');
  await p.screenshot({ path: path.join(DOSSIER, 'telephone.png'), clip: await (await p.$(zt)).boundingBox() });
  await p.setViewport({ width: 1366, height: 900 });

  // Fiches de services et document
  for (const [u, attendus] of [['/produits/cautions', ['10 000', 'bonne exécution', '50']], ['/produits/mobile-money', ['Moov', 'Orange']], ['/produits/attestations', ['25 000', '0,75']]]) {
    await aller(u);
    const t = (await p.evaluate(() => document.body.innerText));
    ok(attendus.every((x) => t.toLowerCase().includes(x.toLowerCase())) && !/environ 5 %/.test(t), `${u} : ${attendus.join(', ')}`);
    await p.screenshot({ path: path.join(DOSSIER, u.split('/').pop() + '.png'), fullPage: true });
  }
  await aller('/documents');
  ok((await p.evaluate(() => document.body.innerText)).includes('Conditions tarifaires 2025'), 'Documents : « Conditions tarifaires 2025 » listé');
  const lien = await p.evaluate(() => [...document.querySelectorAll('a')].find((a) => a.href.includes('conditions-tarifaires-2025'))?.href);
  if (lien) { const r = await p.evaluate(async (h) => { const x = await fetch(h); return [x.status, x.headers.get('content-type')]; }, lien); ok(r[0] === 200 && /pdf/.test(r[1]), `Documents : PDF servi (${r.join(' ')})`); } else ok(false, 'Documents : lien du PDF');
  await aller('/en/credit');
  ok((await p.evaluate(() => document.body.innerText)).includes('Management fee'), 'Anglais : frais de gestion traduits');

  // Page « Conditions tarifaires » : les 7 rubriques du PDF signé, lien du pied de page, PDF, rubriques en ancres
  await aller('/');
  const lienPied = await p.evaluate(() => [...document.querySelectorAll('footer a')].some((a) => a.pathname === '/conditions-tarifaires'));
  ok(lienPied, 'Pied de page : lien « Conditions tarifaires »');
  await aller('/conditions-tarifaires');
  const ct = await p.evaluate(() => document.body.innerText);
  const attendus = ['1. Gestion du compte', '7. Autres services', '4 237 F CFA', '1 271 F CFA', '1,7867 %', '1,483 %', '0,25 %', 'Crédit Flash', '9 % l’an', '100 000 F CFA', 'M’Beog Neere', 'Sounoogo', '50 000 000 F CFA', '2,75 %', '25 000 F CFA', 'Dépôt via Orange Money', 'Tarif (TTC)'];
  const manquants = attendus.filter((x) => !ct.includes(x));
  ok(manquants.length === 0, 'Conditions tarifaires : contenu du PDF' + (manquants.length ? ' — manque ' + manquants.join(', ') : ''));
  ok(await p.evaluate(() => document.querySelectorAll('main table').length === 8 && [...document.querySelectorAll('nav[aria-label] a[href^="#"]')].every((a) => document.getElementById(a.hash.slice(1)))), 'Conditions tarifaires : 8 tableaux, rubriques en ancres');
  const pdf = await p.evaluate(async () => { const a = [...document.querySelectorAll('a')].find((x) => x.href.includes('conditions-tarifaires-2025/telecharger')); if (!a) return null; const r = await fetch(a.href); return r.status + ' ' + r.headers.get('content-type'); });
  ok(/^200 application\/pdf/.test(pdf || ''), `Conditions tarifaires : bouton du PDF signé (${pdf})`);
  await p.setViewport({ width: 390, height: 844, isMobile: true });
  await aller('/conditions-tarifaires');
  ok(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Conditions tarifaires : pas de débordement sur téléphone');
  await p.setViewport({ width: 1366, height: 900 });

  ok(err.length === 0, 'Aucune erreur JavaScript' + (err.length ? ' : ' + err.join(' | ') : ''));
  await b.close();
  console.log(ko ? `${ko} échec(s)` : 'Tout est bon.');
  console.log('Captures : ' + DOSSIER);
  process.exit(ko ? 1 : 0);
})();
