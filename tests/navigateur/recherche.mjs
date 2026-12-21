// Recherche du back office dans un vrai navigateur, sur la base MySQL (compte ADMIN_EMAIL / ADMIN_PASSWORD du .env) :
// recherche globale (en haut de l'écran) et recherche des listes, sans distinction de majuscules ni d'accents,
// y compris dans les textes traduits (colonnes json). N'écrit rien.
// node tests/navigateur/recherche.mjs   (npm run controle:recherche)
import puppeteer from 'puppeteer-core';
import { readFileSync } from 'node:fs';
const SITE = process.env.SITE || 'http://acep-officiel.test';
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const nav = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
let echecs = 0;
const verifier = (ok, libelle) => { console.log((ok ? 'ok     ' : 'ÉCHEC  ') + libelle); if (!ok) echecs++; };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));
try {
  const p = await nav.newPage();
  p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  await p.setViewport({ width: 1400, height: 1000 });
  const erreurs = []; p.on('pageerror', (e) => erreurs.push(e.message));
  p.on('response', (r) => { if (r.status() >= 500) erreurs.push(r.status() + ' ' + r.url()); });
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', env.ADMIN_EMAIL); await p.type('input[type="password"]', env.ADMIN_PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);

  // Recherche globale : [saisie, groupe attendu, texte attendu dans ce groupe]
  const globales = [
    ['tpe', 'produits et services', 'Crédit TPE'],
    ['EPARGNE', 'pages', 'Épargne'],
    ['bobo', 'agences', 'Bobo'],
    ['qui sommes', 'pages', 'Qui sommes-nous'],
    ['credit', 'conditions tarifaires', 'Crédit'],
  ];
  for (const [saisie, groupe, texte] of globales) {
    await p.goto(SITE + '/admin', { waitUntil: 'networkidle2' });
    await p.type('.fi-global-search-field input', saisie);
    await p.waitForSelector('.fi-global-search-results-ctn', { visible: true, timeout: 10000 }).catch(() => {});
    await attendre(800);
    const groupes = await p.$$eval('.fi-global-search-result-group', (g) => g.map((x) => ({ nom: x.querySelector('h3, .fi-global-search-result-group-header')?.textContent.trim().toLowerCase(), texte: x.textContent.replace(/\s+/g, ' ') })));
    const g = groupes.find((x) => x.nom === groupe);
    verifier(g && g.texte.includes(texte), `Recherche globale « ${saisie} » → ${groupe} : ${texte}` + (g ? '' : ' (groupes : ' + groupes.map((x) => x.nom).join(', ') + ')'));
  }

  // Résultat qui mène à la fiche
  await p.goto(SITE + '/admin', { waitUntil: 'networkidle2' });
  await p.type('.fi-global-search-field input', 'zaca');
  await p.waitForSelector('.fi-global-search-result a', { visible: true, timeout: 10000 });
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('.fi-global-search-result a')]);
  verifier(/\/admin\/agences\/[^/]+\/edit/.test(p.url()), 'Un clic sur un résultat ouvre la fiche (' + p.url().replace(SITE, '') + ')');

  // Recherche des listes : [écran, saisie, texte attendu]
  const listes = [
    ['/admin/agences', 'BOBO', 'Bobo Grand Marché'],
    ['/admin/faq', 'epargner', 'Faut-il épargner'],
    ['/admin/pages', 'epargne', 'Épargne'],
    ['/admin/conditions-tarifaires', 'tpe plus', 'TPE Plus'],
  ];
  for (const [ecran, saisie, texte] of listes) {
    await p.goto(SITE + ecran, { waitUntil: 'networkidle2' });
    const champ = await p.$('.fi-ta-search-field input');
    if (!champ) { verifier(false, `${ecran} : champ de recherche absent`); continue; }
    await champ.type(saisie);
    await attendre(1500);
    await p.waitForNetworkIdle({ idleTime: 400 }).catch(() => {});
    const lignes = await p.$$eval('.fi-ta-row:not(.fi-ta-group-header-row)', (l) => l.map((x) => x.textContent.replace(/\s+/g, ' ').trim()));
    verifier(lignes.length > 0 && lignes.every((l) => l.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').includes(saisie.toLowerCase().split(' ')[0])) && lignes.some((l) => l.includes(texte)),
      `Liste ${ecran}, « ${saisie} » : ${lignes.length} ligne(s), dont « ${texte} »`);
  }
  verifier(erreurs.length === 0, 'Aucune erreur JavaScript ni erreur 500' + (erreurs.length ? ' : ' + erreurs.join(' ; ') : ''));
} finally {
  await nav.close();
}
console.log(echecs ? `\n${echecs} échec(s).` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
