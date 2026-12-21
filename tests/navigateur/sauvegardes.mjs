// Administration › Sauvegardes dans un vrai navigateur : « Sauvegarder maintenant » puis « Tester la restauration »
// (compte ADMIN_EMAIL / ADMIN_PASSWORD du .env). Crée une archive de plus (la rétention fera le ménage).
// node tests/navigateur/sauvegardes.mjs   (npm run controle:sauvegardes)
import puppeteer from 'puppeteer-core';
import { readFileSync } from 'node:fs';
const SITE = process.env.SITE || 'http://acep-officiel.test';
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const nav = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
let echecs = 0;
const verifier = (ok, libelle) => { console.log((ok ? 'ok     ' : 'ÉCHEC  ') + libelle); if (!ok) echecs++; };
try {
  const p = await nav.newPage();
  p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  await p.setViewport({ width: 1280, height: 900 });
  const erreurs = []; p.on('pageerror', (e) => erreurs.push(e.message));
  p.on('response', (r) => { if (r.status() >= 500) erreurs.push(r.status() + ' ' + r.url()); });
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', env.ADMIN_EMAIL); await p.type('input[type="password"]', env.ADMIN_PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  await p.goto(SITE + '/admin/sauvegardes', { waitUntil: 'networkidle2' });
  const lignes = () => p.$$eval('.acep-sauvegardes tbody tr', (l) => l.length).catch(() => 0);
  const avant = await lignes();

  const lancer = async (bouton, attendu) => {
    await p.evaluate((b) => [...document.querySelectorAll('.fi-header-actions-ctn button')].find((x) => x.textContent.includes(b)).click(), bouton);
    await p.waitForSelector('.fi-modal-window button.fi-color-primary, .fi-modal-window .fi-modal-footer-actions button', { visible: true });
    await p.evaluate(() => { const f = [...document.querySelectorAll('.fi-modal-window .fi-modal-footer-actions button')]; f.find((b) => /Confirmer|Valider/.test(b.textContent))?.click() ?? f.at(-1).click(); });
    await p.waitForFunction((t) => [...document.querySelectorAll('.fi-no-notification')].some((n) => n.textContent.includes(t) || /échoué/.test(n.textContent)), { timeout: 240000 }, attendu);
    const texte = await p.$$eval('.fi-no-notification', (n) => n.map((x) => x.textContent.replace(/\s+/g, ' ').trim()).join(' | '));
    verifier(texte.includes(attendu), `${bouton} → « ${attendu} »` + (texte.includes(attendu) ? '' : ` (vu : ${texte.slice(0, 300)})`));
  };

  await lancer('Sauvegarder maintenant', 'Sauvegarde terminée');
  await p.goto(SITE + '/admin/sauvegardes', { waitUntil: 'networkidle2' });
  verifier(await lignes() === avant + 1, `Une archive de plus dans la liste (${avant} → ${await lignes()})`);
  await lancer('Tester la restauration', 'Test de restauration réussi');
  await p.goto(SITE + '/admin/sauvegardes', { waitUntil: 'networkidle2' });
  const test = await p.$eval('.acep-sauvegarde-test', (e) => e.textContent.replace(/\s+/g, ' ').trim()).catch(() => '');
  verifier(test.startsWith('Réussi'), 'Dernier test affiché : ' + test.slice(0, 120));
  verifier(erreurs.length === 0, 'Aucune erreur JavaScript ni erreur 500' + (erreurs.length ? ' : ' + erreurs.join(' ; ') : ''));
} finally {
  await nav.close();
}
console.log(echecs ? `\n${echecs} échec(s).` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
