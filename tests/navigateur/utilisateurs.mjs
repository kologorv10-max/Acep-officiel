// Parcours complet d'un nouveau membre d'ACEP (Administration › Utilisateurs), dans un vrai navigateur :
// l'administrateur crée le compte (rôle Communication) → l'invitation part (MAIL_MAILER=log : lue dans storage/logs/laravel.log)
// → la personne ouvre le lien, choisit son mot de passe, se connecte et ne voit que les écrans de son rôle
// → l'administrateur désactive le compte → la personne n'entre plus. Le compte d'essai est supprimé à la fin.
// node tests/navigateur/utilisateurs.mjs   (compte ADMIN_EMAIL / ADMIN_PASSWORD du .env)
import puppeteer from 'puppeteer-core';
import { readFileSync, statSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { mkdirSync } from 'node:fs';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const CAPTURES = join(tmpdir(), 'acep-officiel-utilisateurs'); mkdirSync(CAPTURES, { recursive: true });
const JOURNAL = 'storage/logs/laravel.log';
const EMAIL = `essai.invitation.${Date.now()}@acep.test`;
const MDP = 'Essai' + Math.random().toString(36).slice(2, 8) + 'A7';
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (ok, libelle) => { console.log((ok ? 'ok     ' : 'ÉCHEC  ') + libelle); if (!ok) echecs++; };
const tinker = (code) => execFileSync('php', ['artisan', 'tinker', '--execute', code], { encoding: 'utf8' }).trim();

const nav = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const erreurs = [];
const surveiller = (p) => { p.on('pageerror', (e) => erreurs.push(e.message)); p.on('response', (r) => { if (r.status() >= 500) erreurs.push(r.status() + ' ' + r.url()); }); };
const connexion = async (p, email, mdp) => {
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', email); await p.type('input[type="password"]', mdp);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }).catch(() => null), p.click('button[type="submit"]')]);
  await att(800);
};
const poser = async (p, id, valeur) => {
  await p.waitForSelector(`[id="${id}"]`, { visible: true });
  await p.$eval(`[id="${id}"]`, (el, v) => { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }, valeur);
  await att(250);
};
const bouton = (p, re) => p.evaluate((src) => { const b = [...document.querySelectorAll('button')].find((x) => new RegExp(src).test(x.innerText.trim()) && x.offsetParent); if (b) b.click(); return !!b; }, re.source);

try {
  // 1. L'administrateur crée le compte
  const admin = await nav.newPage();
  admin.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  surveiller(admin); await admin.setViewport({ width: 1366, height: 900 });
  await connexion(admin, env.ADMIN_EMAIL, env.ADMIN_PASSWORD);
  await admin.goto(SITE + '/admin/utilisateurs', { waitUntil: 'networkidle2' });
  verifier((await admin.evaluate(() => document.body.innerText)).includes('Nouvel utilisateur'), 'Administration › Utilisateurs : liste et bouton « Nouvel utilisateur »');
  verifier(await admin.evaluate(() => [...document.querySelectorAll('nav a, aside a')].some((a) => a.innerText.trim() === 'Utilisateurs')), 'Entrée « Utilisateurs » dans le menu');
  await admin.screenshot({ path: join(CAPTURES, '1-liste.png'), fullPage: true });
  await admin.goto(SITE + '/admin/utilisateurs/create', { waitUntil: 'networkidle2' });
  await poser(admin, 'form.name', 'Essai Invitation');
  await poser(admin, 'form.email', EMAIL);
  await admin.evaluate(() => [...document.querySelectorAll('label')].find((l) => l.innerText.trim().startsWith('Communication')).querySelector('input').click());
  await att(300);
  await admin.screenshot({ path: join(CAPTURES, '2-creation.png'), fullPage: true });
  const tailleAvant = statSync(JOURNAL).size;
  await Promise.all([admin.waitForNavigation({ waitUntil: 'networkidle2', timeout: 30000 }).catch(() => null), bouton(admin, /^Créer$/)]);
  await att(1000);
  verifier((await admin.evaluate(() => document.body.innerText)).includes('Invitation envoyée à ' + 'essai.invitation'), 'Compte créé, message « Invitation envoyée à … »');
  const id = tinker(`echo App\\Models\\User::where('email', '${EMAIL}')->value('id');`).split(/\r?\n/).pop();
  verifier(/^\d+$/.test(id), `Compte enregistré (id ${id})`);

  // 2. L'e-mail d'invitation (journal) et son lien
  const mail = readFileSync(JOURNAL).subarray(tailleAvant).toString('utf8') /* découpe en octets : la taille du fichier est en octets */.replace(/=\r?\n/g, '').replace(/=3D/g, '=');
  verifier(mail.includes('au back office du site ACEP Burkina') /* objet encodé : « acc=C3=A8s » */ && mail.includes('Choisir mon mot de passe'), 'E-mail d’invitation envoyé (objet et bouton)');
  const lien = (mail.match(/https?:\/\/[^\s"<>]*password-reset\/reset[^\s"<>]*/) || [])[0]?.replace(/&amp;/g, '&');
  verifier(!!lien && lien.includes(encodeURIComponent(EMAIL)), 'Lien « Choisir mon mot de passe » trouvé dans l’e-mail');

  // 3. La personne choisit son mot de passe (navigateur séparé, sans session)
  const ctx = await nav.createBrowserContext();
  const membre = await ctx.newPage();
  membre.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  surveiller(membre); await membre.setViewport({ width: 1366, height: 900 });
  await membre.goto(lien, { waitUntil: 'networkidle2' });
  await membre.screenshot({ path: join(CAPTURES, '3-mot-de-passe.png'), fullPage: true });
  await poser(membre, 'form.password', MDP);
  await poser(membre, 'form.passwordConfirmation', MDP);
  await Promise.all([membre.waitForNavigation({ waitUntil: 'networkidle2', timeout: 30000 }).catch(() => null), bouton(membre, /mot de passe|Réinitialiser/i)]);
  await att(1000);
  verifier(membre.url().includes('/admin/login'), 'Mot de passe choisi, retour à la page de connexion');

  // 4. Connexion avec son propre mot de passe : écrans du rôle Communication seulement
  await connexion(membre, EMAIL, MDP);
  const menu = await membre.evaluate(() => document.body.innerText);
  await membre.screenshot({ path: join(CAPTURES, '4-connecte.png'), fullPage: true });
  verifier(!membre.url().includes('/login') && menu.includes('Pages') && menu.includes('Actualités'), 'Connexion réussie : Pages et Actualités dans le menu');
  verifier(!menu.includes('Demandes') && !menu.includes('Utilisateurs'), 'Pas de Demandes ni d’Utilisateurs pour le rôle Communication');
  const refus = await membre.goto(SITE + '/admin/utilisateurs', { waitUntil: 'networkidle2' });
  verifier(refus.status() === 403, 'Écran Utilisateurs refusé (403) au rôle Communication');
  const derniere = tinker(`echo optional(App\\Models\\User::find(${id})->derniere_connexion_le)->toDateTimeString();`).split(/\r?\n/).pop();
  verifier(/^\d{4}-\d\d-\d\d/.test(derniere), `Dernière connexion notée (${derniere})`);

  // 5. L'administrateur désactive le compte
  await admin.goto(SITE + `/admin/utilisateurs/${id}/edit`, { waitUntil: 'networkidle2' });
  const fiche = await admin.evaluate(() => document.body.innerText);
  verifier(fiche.includes('Suppression impossible') && fiche.includes('s’est déjà connecté'), 'Fiche : suppression refusée (le compte s’est déjà connecté), désactivation proposée');
  await admin.evaluate(() => document.querySelector('[id="form.actif"]').click());
  await att(300);
  await Promise.all([admin.waitForResponse((r) => r.url().includes('/livewire') && r.request().method() === 'POST', { timeout: 30000 }).catch(() => null), bouton(admin, /^(Enregistrer|Sauvegarder)/)]);
  await att(1200);
  await admin.screenshot({ path: join(CAPTURES, '5-desactive.png'), fullPage: true });
  verifier(tinker(`echo App\\Models\\User::find(${id})->actif ? 'oui' : 'non';`).split(/\r?\n/).pop() === 'non', 'Compte désactivé');
  const apres = await membre.goto(SITE + '/admin', { waitUntil: 'networkidle2' });
  verifier(apres.status() === 403 || membre.url().endsWith('/admin/login'), 'Compte désactivé : session fermée, le back office lui est refusé (retour à la connexion)');
  verifier(erreurs.length === 0, 'Aucune erreur JavaScript ni erreur 500' + (erreurs.length ? ' : ' + erreurs.join(' | ') : ''));
} finally {
  await nav.close();
  // Ménage : compte d'essai, ses rôles, son jeton et ses traces au journal
  try {
    tinker(`$u = App\\Models\\User::where('email', '${EMAIL}')->first(); if ($u) { Spatie\\Activitylog\\Models\\Activity::where('subject_type', $u->getMorphClass())->where('subject_id', $u->id)->delete(); DB::table('password_reset_tokens')->where('email', $u->email)->delete(); $u->roles()->detach(); $u->deleteQuietly(); } echo 'menage';`);
    console.log('Compte d’essai supprimé.');
  } catch (e) { console.log('Ménage impossible : ' + e.message); echecs++; }
}
console.log(echecs ? `\n${echecs} échec(s). Captures : ${CAPTURES}` : `\nTout est bon. Captures : ${CAPTURES}`);
process.exit(echecs ? 1 : 0);
