// Administration › Données personnelles dans un vrai navigateur (compte ADMIN_EMAIL / ADMIN_PASSWORD du .env) :
// crée 3 dossiers d'essai (adresse controle-dp@exemple.invalid), les recherche, exporte le JSON, efface,
// vérifie que le signalement est conservé, puis le supprime. Ne touche à aucun autre dossier.
// node tests/navigateur/donnees-personnelles.mjs   (npm run controle:donnees-personnelles)
import puppeteer from 'puppeteer-core';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const SITE = process.env.SITE || 'http://acep-officiel.test';
const EMAIL = 'controle-dp@exemple.invalid';
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const php = (code) => execFileSync('php', ['artisan', 'tinker', '--execute', code], { encoding: 'utf8', env: { ...process.env, XDEBUG_MODE: 'off' } }).trim();
const compter = () => php(`echo App\\Models\\Demande::where('email','${EMAIL}')->count().'/'.App\\Models\\Candidature::where('email','${EMAIL}')->count();`);
let echecs = 0;
const verifier = (ok, libelle) => { console.log((ok ? 'ok     ' : 'ÉCHEC  ') + libelle); if (!ok) echecs++; };

php(`foreach (['rappel','signalement'] as $t) App\\Models\\Demande::create(['type'=>$t,'prenom'=>'Essai','nom'=>'Contrôle','telephone'=>'99 88 77 66','email'=>'${EMAIL}']); App\\Models\\Candidature::create(['prenom'=>'Essai','nom'=>'Contrôle','telephone'=>'99887766','email'=>'${EMAIL}']);`);
verifier(compter() === '2/1', 'Dossiers d\'essai créés (2 demandes dont 1 signalement, 1 candidature)');

const nav = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
try {
  const p = await nav.newPage();
  p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  await p.setViewport({ width: 1280, height: 900 });
  const erreurs = []; p.on('pageerror', (e) => erreurs.push(e.message));
  p.on('response', (r) => { if (r.status() >= 500) erreurs.push(r.status() + ' ' + r.url()); });
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', env.ADMIN_EMAIL); await p.type('input[type="password"]', env.ADMIN_PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  await p.goto(SITE + '/admin/donnees-personnelles', { waitUntil: 'networkidle2' });
  verifier(await p.$eval('.fi-sidebar', (s) => s.textContent.includes('Données personnelles')), 'Entrée « Données personnelles » dans le menu');

  // Saisie vide : message d'erreur
  await p.click('form.acep-dp-form button[type="submit"]');
  await p.waitForSelector('.acep-dp-erreur', { visible: true });
  verifier(true, 'Recherche vide refusée avec un message');

  await p.type('#dp-email', EMAIL.toUpperCase());
  await p.type('#dp-telephone', '+226 99-88-77-66');
  await p.click('form.acep-dp-form button[type="submit"]');
  await p.waitForFunction(() => document.querySelectorAll('.acep-dp-resultats tbody tr').length > 0);
  const lignes = await p.$$eval('.acep-dp-resultats tbody tr', (l) => l.map((x) => x.textContent.replace(/\s+/g, ' ').trim()));
  verifier(lignes.length === 3 && lignes.some((l) => l.includes('Signalements (conservés)')), `Résultats : ${lignes.length} dossier(s) — ${lignes.join(' | ')}`);

  // Export JSON (réponse Livewire effects.download)
  const telechargement = new Promise((r) => p.on('response', async (x) => {
    if (!/\/update/.test(x.url())) return;
    try { const j = await x.json(); const d = (j.components || []).map((c) => c.effects?.download).find(Boolean); if (d) r(d); } catch {}
  }));
  await p.evaluate(() => [...document.querySelectorAll('.fi-header-actions-ctn button')].find((b) => b.textContent.includes('Exporter')).click());
  const fichier = await Promise.race([telechargement, new Promise((r) => setTimeout(() => r(null), 20000))]);
  let json = null; try { json = JSON.parse(Buffer.from(fichier.content, 'base64').toString('utf8')); } catch {}
  verifier(json && json.demandes.length === 1 && json.candidatures.length === 1 && json.signalements.length === 1 && !('note_interne' in json.demandes[0]),
    'Export JSON : ' + (fichier ? fichier.name : 'aucun fichier'));

  // Effacement après confirmation
  await p.evaluate(() => [...document.querySelectorAll('.fi-header-actions-ctn button')].find((b) => b.textContent.includes('Effacer')).click());
  await p.waitForSelector('.fi-modal-window', { visible: true });
  await p.evaluate(() => [...document.querySelectorAll('.fi-modal-window button')].find((b) => b.textContent.includes('Effacer définitivement')).click());
  await p.waitForFunction(() => document.body.textContent.includes('dossier(s) effacé(s)'), { timeout: 15000 });
  const notif = await p.evaluate(() => [...document.querySelectorAll('.fi-no-notification')].map((n) => n.textContent.replace(/\s+/g, ' ').trim()).join(' '));
  verifier(/2 dossier\(s\) effacé\(s\)/.test(notif) && /1 signalement/.test(notif), 'Notification : ' + notif);
  verifier(compter() === '1/0', 'En base : signalement conservé, demande et candidature effacées (' + compter() + ')');
  verifier(erreurs.length === 0, 'Aucune erreur JavaScript ni erreur 500' + (erreurs.length ? ' : ' + erreurs.join(' ; ') : ''));
} finally {
  await nav.close();
  php(`App\\Models\\Demande::where('email','${EMAIL}')->get()->each->delete(); App\\Models\\Candidature::where('email','${EMAIL}')->get()->each->delete();`);
}
console.log(echecs ? `\n${echecs} échec(s).` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
