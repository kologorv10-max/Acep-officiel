// Administration › Journal des opérations dans un vrai navigateur (compte ADMIN_EMAIL / ADMIN_PASSWORD du .env) :
// liste, fenêtre « Détail » (avant / après), export Excel, aucune action de modification. N'écrit rien.
// node tests/navigateur/journal.mjs   (npm run controle:journal)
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
  await p.goto(SITE + '/admin/journal', { waitUntil: 'networkidle2' });

  const lignes = await p.$$eval('.fi-ta-row', (l) => l.length);
  verifier(lignes > 0, `Liste du journal (${lignes} lignes)`);
  const boutons = await p.$$eval('.fi-ta-row .fi-ta-actions button, .fi-ta-row .fi-ta-actions a', (b) => [...new Set(b.map((x) => x.textContent.trim()).filter(Boolean))]);
  verifier(boutons.every((t) => t === 'Détail'), 'Seule action de ligne : Détail (vu : ' + boutons.join(', ') + ')');
  const entete = await p.$$eval('.fi-header-actions-ctn button, .fi-header-actions-ctn a', (b) => b.map((x) => x.textContent.trim()));
  verifier(!entete.some((t) => /Créer|Nouveau|Supprimer/.test(t)), 'Pas de création ni de suppression (en-tête : ' + entete.join(', ') + ')');

  // Détail d'une modification (avant → après)
  await p.evaluate(() => {
    const ligne = [...document.querySelectorAll('.fi-ta-row')].find((r) => r.textContent.includes('Modification'));
    [...ligne.querySelectorAll('button')].find((b) => b.textContent.includes('Détail')).click();
  });
  await p.waitForSelector('.fi-modal-window .acep-journal-detail, .fi-modal-window p', { visible: true });
  const detail = await p.$eval('.fi-modal-window', (m) => ({
    titre: m.querySelector('.fi-modal-heading')?.textContent.trim(),
    lignes: m.querySelectorAll('.acep-journal-detail tbody tr').length,
    entetes: [...m.querySelectorAll('.acep-journal-detail thead th')].map((t) => t.textContent.trim()),
  }));
  verifier(detail.lignes > 0 && detail.entetes.join('|') === 'Champ|Avant|Après', `Fenêtre Détail « ${detail.titre} » : ${detail.lignes} champ(s), colonnes ${detail.entetes.join(' / ')}`);
  await p.keyboard.press('Escape');

  // Export Excel : Livewire renvoie le fichier dans sa réponse JSON (effects.download)
  const telechargement = new Promise((r) => p.on('response', async (x) => {
    if (!/\/update/.test(x.url())) return;
    try { const j = await x.json(); const d = (j.components || []).map((c) => c.effects?.download).find(Boolean); if (d) r(d); } catch {}
  }));
  await p.evaluate(() => [...document.querySelectorAll('.fi-header-actions-ctn button')].find((b) => b.textContent.includes('Exporter')).click());
  const fichier = await Promise.race([telechargement, new Promise((r) => setTimeout(() => r(null), 20000))]);
  const contenu = fichier ? Buffer.from(fichier.content, 'base64').toString('utf8') : '';
  verifier(fichier && /journal-operations.*\.csv/.test(fichier.name) && contenu.includes('Auteur') && contenu.split('\n').length > 2,
    'Export Excel : ' + (fichier ? fichier.name + ', ' + (contenu.split('\n').length - 1) + ' lignes' : 'aucun fichier'));
  verifier(erreurs.length === 0, 'Aucune erreur JavaScript ni erreur 500' + (erreurs.length ? ' : ' + erreurs.join(' ; ') : ''));
} finally {
  await nav.close();
}
console.log(echecs ? `\n${echecs} échec(s).` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
