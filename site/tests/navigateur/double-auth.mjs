// Double authentification du back office dans un vrai navigateur, avec un vrai code (TOTP calculé ici comme le ferait
// Google Authenticator) : compte d'essai créé, activation dans « Mon profil » (mot de passe, QR code, code à 6 chiffres,
// codes de secours), reconnexion avec code, refus d'un code faux, réinitialisation par l'administrateur (ADMIN_EMAIL /
// ADMIN_PASSWORD du .env), reconnexion sans code. Le compte d'essai est supprimé à la fin.
// node tests/navigateur/double-auth.mjs   (npm run controle:double-auth)
import puppeteer from 'puppeteer-core';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { createHmac, randomBytes } from 'node:crypto';
const SITE = process.env.SITE || 'http://acep-officiel.test';
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const EMAIL = 'essai-double-auth@acep.test';
const MDP = 'Essai-' + randomBytes(9).toString('base64url') + '9a';
let echecs = 0;
const verifier = (ok, libelle) => { console.log((ok ? 'ok     ' : 'ÉCHEC  ') + libelle); if (!ok) echecs++; };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));
const tinker = (code) => execFileSync('php', ['artisan', 'tinker', '--execute', code], { encoding: 'utf8', env: { ...process.env, MDP_ESSAI: MDP } }).trim();

// Code à 6 chiffres (RFC 6238) d'un secret base32
const totp = (secret, decalage = 0) => {
  const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; let bits = '';
  for (const c of secret.replace(/=+$/, '')) bits += alphabet.indexOf(c).toString(2).padStart(5, '0');
  const cle = Buffer.from(bits.match(/.{8}/g).map((b) => parseInt(b, 2)));
  const compteur = Buffer.alloc(8); compteur.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000) + decalage));
  const h = createHmac('sha1', cle).update(compteur).digest(); const o = h[h.length - 1] & 15;
  return String(((h.readUInt32BE(o) & 0x7fffffff) % 1000000)).padStart(6, '0');
};
// Attend le début d'une nouvelle fenêtre de 30 s (un code déjà utilisé est refusé)
const fenetreSuivante = async () => attendre(30000 - (Date.now() % 30000) + 1500);

tinker(`App\\Models\\User::where('email', '${EMAIL}')->delete(); $u = App\\Models\\User::create(['name' => 'Essai double authentification', 'email' => '${EMAIL}', 'password' => getenv('MDP_ESSAI') ?: $_SERVER['MDP_ESSAI'], 'actif' => true]); $u->assignRole('communication');`);
const nav = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const erreurs = [];
const connexion = async (email, mdp) => {
  const ctx = await nav.createBrowserContext(); const p = await ctx.newPage();
  await p.setViewport({ width: 1280, height: 900 });
  p.on('pageerror', (e) => erreurs.push(e.message)); p.on('response', (r) => { if (r.status() >= 500) erreurs.push(r.status() + ' ' + r.url()); });
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', email); await p.type('input[type="password"]', mdp);
  await p.click('button[type="submit"]');
  await attendre(2500);
  return { ctx, p };
};
const champCode = (p) => p.$('input[autocomplete="one-time-code"], input[inputmode="numeric"], input[id*="code"]');
try {
  // 1. Activation dans « Mon profil »
  let { ctx, p } = await connexion(EMAIL, MDP);
  verifier(/\/admin\/?$/.test(p.url()), 'Connexion sans code tant que la double authentification n’est pas activée');
  await p.goto(SITE + '/admin/profile', { waitUntil: 'networkidle2' });
  await p.evaluate(() => [...document.querySelectorAll('button')].find((b) => b.textContent.trim() === 'Configurer').click());
  await p.waitForSelector('.fi-modal-window img[src^="data:image"]', { visible: true, timeout: 15000 });
  const secret = await p.$$eval('.fi-modal-window *', (els) => els.map((e) => e.childElementCount === 0 ? e.textContent.trim() : '').find((t) => /^[A-Z2-7]{16,}$/.test(t)));
  verifier(!!secret, 'QR code et code à saisir à la main affichés');
  const mdpChamp = await p.$('.fi-modal-window input[type="password"]'); if (mdpChamp) await mdpChamp.type(MDP);
  await (await p.$('.fi-modal-window input:not([type="password"]):not([type="hidden"])')).type(totp(secret));
  // Assistant en deux étapes : code (« Suivant »), puis codes de secours (« Activer l'application d'authentification »)
  const bouton = (texte) => p.evaluate((t) => [...document.querySelectorAll('.fi-modal-window button')].find((b) => b.offsetParent && b.textContent.includes(t)).click(), texte);
  await bouton('Suivant');
  await p.waitForFunction(() => /[A-Za-z0-9]{10}-[A-Za-z0-9]{10}/.test(document.querySelector('.fi-modal-window')?.innerText || ''), { timeout: 15000 }).catch(() => {});
  const codesSecours = await p.evaluate(() => (document.querySelector('.fi-modal-window')?.innerText.match(/[A-Za-z0-9]{10}-[A-Za-z0-9]{10}/g) || []).length);
  verifier(codesSecours >= 8, `${codesSecours} codes de secours affichés avant l’activation`);
  await bouton('Activer');
  const notification = await p.waitForFunction(() => [...document.querySelectorAll('.fi-no-notification')].some((n) => n.textContent.includes('a été activée')), { timeout: 15000 }).then(() => true).catch(() => false);
  verifier(notification, 'Message « L’application d’authentification a été activée »');
  verifier(tinker(`echo App\\Models\\User::where('email', '${EMAIL}')->first()->aLaDoubleAuthentification() ? 'oui' : 'non';`) === 'oui', 'Double authentification activée pour le compte');
  await ctx.close();

  // 2. Reconnexion : code demandé ; code faux refusé (autre connexion) ; bon code accepté
  await fenetreSuivante();
  ({ ctx, p } = await connexion(EMAIL, MDP));
  const code = await champCode(p);
  verifier(!!code && !/\/admin\/?$/.test(p.url()), 'Après le mot de passe, le code à 6 chiffres est demandé');
  await code.type('000000'); await p.click('button[type="submit"]'); await attendre(2000);
  verifier(!/\/admin\/?$/.test(p.url()) && /invalide/.test(await p.evaluate(() => document.body.innerText)), 'Code faux refusé');
  await ctx.close();
  ({ ctx, p } = await connexion(EMAIL, MDP));
  await (await champCode(p)).type(totp(secret));
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2', timeout: 15000 }).catch(() => {}), p.click('button[type="submit"]')]);
  verifier(/\/admin\/?$/.test(p.url()), 'Bon code : tableau de bord ouvert');
  await ctx.close();

  // 3. Réinitialisation par l'administrateur, puis reconnexion sans code
  ({ ctx, p } = await connexion(env.ADMIN_EMAIL, env.ADMIN_PASSWORD));
  const id = tinker(`echo App\\Models\\User::where('email', '${EMAIL}')->value('id');`);
  await p.goto(`${SITE}/admin/utilisateurs/${id}/edit`, { waitUntil: 'networkidle2' });
  await p.evaluate(() => [...document.querySelectorAll('.fi-header-actions-ctn button')].find((b) => b.textContent.includes('double authentification')).click());
  await p.waitForSelector('.fi-modal-window .fi-modal-footer-actions button', { visible: true });
  await p.evaluate(() => [...document.querySelectorAll('.fi-modal-window .fi-modal-footer-actions button')].find((b) => b.textContent.includes('Réinitialiser')).click());
  await attendre(2000);
  verifier(tinker(`echo App\\Models\\User::where('email', '${EMAIL}')->first()->aLaDoubleAuthentification() ? 'oui' : 'non';`) === 'non', 'Réinitialisée par l’administrateur');
  verifier(tinker(`echo Spatie\\Activitylog\\Models\\Activity::where('event', 'double_authentification')->where('subject_id', ${id})->count();`) === '1', 'Réinitialisation inscrite au journal des opérations');
  await ctx.close();
  ({ ctx, p } = await connexion(EMAIL, MDP));
  verifier(/\/admin\/?$/.test(p.url()), 'Reconnexion sans code après réinitialisation');
  await ctx.close();
  verifier(erreurs.length === 0, 'Aucune erreur JavaScript ni erreur 500' + (erreurs.length ? ' : ' + erreurs.join(' ; ') : ''));
} finally {
  await nav.close();
  tinker(`$u = App\\Models\\User::where('email', '${EMAIL}')->first(); if ($u) { Spatie\\Activitylog\\Models\\Activity::where('subject_type', App\\Models\\User::class)->where('subject_id', $u->id)->delete(); $u->delete(); }`);
}
console.log(echecs ? `\n${echecs} échec(s).` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
