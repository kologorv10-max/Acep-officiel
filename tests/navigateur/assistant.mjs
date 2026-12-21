/**
 * Contrôle de l'assistant du site dans un vrai navigateur (14/12/2026) :
 *   1. bulle ouverte, sujet « Conditions du crédit » : réponse de la FAQ donnée par le serveur, questions proches ;
 *   2. avis « Oui » enregistré ; question libre ; question sans réponse : boutons Être rappelé (ouvre le tiroir),
 *      WhatsApp, contact ; numéro et e-mail retirés de la question enregistrée ;
 *   3. serveur injoignable : réponse trouvée quand même dans la FAQ du navigateur ;
 *   4. en anglais (/en) ; sur téléphone ;
 *   5. back office : écran Questions de l'assistant (onglet À voir), ligne du tableau de bord ;
 *   6. aucune erreur JavaScript ni refus de la CSP. Les questions d'essai sont supprimées à la fin.
 *
 *   node tests/navigateur/assistant.mjs     (SITE= autre adresse ; compte ADMIN_EMAIL / ADMIN_PASSWORD du .env)
 */
import puppeteer from 'puppeteer-core';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const tinker = (code) => execFileSync('php', ['artisan', 'tinker', '--execute', code], { encoding: 'utf8' }).trim();
const debut = tinker('echo now()->subSecond()->toDateTimeString();');

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const err = [];
const nouvellePage = async (largeur = 1366) => {
  const p = await nav.newPage();
  p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  await p.setViewport({ width: largeur, height: 900, isMobile: largeur < 700, hasTouch: largeur < 700 });
  p.on('pageerror', (e) => err.push(e.message));
  p.on('console', (m) => { if (/Content Security Policy|Refused/i.test(m.text())) err.push('CSP : ' + m.text()); });
  p.on('response', (r) => { if (r.status() >= 500) err.push(r.status() + ' ' + r.url()); });
  return p;
};
const bulles = (p) => p.$$eval('#chatLog > div', (d) => d.map((x) => x.innerText.trim()));
const attendreBulles = async (p, n) => { for (let i = 0; i < 40; i++) { const b = await bulles(p); if (b.length >= n && !b[b.length - 1].startsWith('…')) return b; await att(150); } return bulles(p); };
const poser = async (p, texte) => {
  const n = (await bulles(p)).length;
  await p.$eval('#chatIn', (i, v) => { i.value = v; }, texte);
  await p.click('#chatForm button');
  return attendreBulles(p, n + 2);
};

try {
  // 1. Sujet proposé
  let p = await nouvellePage();
  await p.goto(SITE + '/credit', { waitUntil: 'networkidle2' });
  await p.click('#chatBtn');
  verifier(await p.$eval('#chatPanel', (e) => !e.hidden), 'Bulle ouverte');
  let rep = p.waitForResponse((r) => r.url().endsWith('/assistant/question'));
  await p.click('#chatLog [data-q="Conditions du crédit"]');
  verifier((await rep).status() === 200, 'Question envoyée au serveur (200)');
  let b = await attendreBulles(p, 3);
  verifier(b[2].includes('Quelles sont les conditions pour obtenir un crédit ?'), 'Réponse de la FAQ : « Quelles sont les conditions pour obtenir un crédit ? »');
  verifier(b[2].includes('Questions proches'), 'Questions proches proposées');

  // 2. Avis, question libre, sans réponse
  rep = p.waitForResponse((r) => r.url().endsWith('/assistant/avis'));
  await p.click('#chatLog [data-utile="1"]');
  verifier((await (await rep).json()).ok === true, 'Avis « Oui » enregistré');
  verifier((await bulles(p)).at(-1).includes('Merci pour votre avis.'), 'Remerciement affiché');

  b = await poser(p, 'Je veux un prêt pour ma boutique');
  verifier(b.at(-1).includes('crédit'), 'Question libre (« prêt ») : réponse sur le crédit');

  b = await poser(p, 'Vendez-vous des pizzas ? Appelez moi au 70 12 34 56, essai@exemple.bf');
  verifier(b.at(-1).includes('Je n’ai pas trouvé de réponse précise'), 'Question sans réponse : orientation vers un conseiller');
  verifier(await p.$$eval('#chatLog > div:last-child a, #chatLog > div:last-child button', (l) => l.map((x) => x.textContent.trim()).join('|')) === 'Être rappelé|WhatsApp|Formulaire de contact', 'Boutons Être rappelé, WhatsApp, Formulaire de contact');
  await p.click('#chatLog > div:last-child [data-callback]');
  await att(500);
  verifier(await p.$eval('#cb', (e) => !e.hidden), '« Être rappelé » ouvre le tiroir');
  await p.keyboard.press('Escape');
  const enregistree = tinker(`echo App\\Models\\QuestionAssistant::where('created_at', '>=', '${debut}')->where('question', 'like', '%pizzas%')->value('question');`);
  verifier(enregistree.includes('[numéro retiré]') && enregistree.includes('[e-mail retiré]') && !enregistree.includes('70 12'), 'Numéro et e-mail retirés de la question enregistrée : ' + enregistree);

  // 3. Serveur injoignable : FAQ du navigateur
  await p.close();
  p = await nouvellePage();
  await p.setRequestInterception(true);
  p.on('request', (r) => (r.url().includes('/assistant/') ? r.abort() : r.continue()));
  await p.goto(SITE + '/', { waitUntil: 'networkidle2' });
  await p.click('#chatBtn');
  b = await poser(p, 'horaires');
  verifier(/horaires/i.test(b.at(-1)), 'Serveur injoignable : réponse trouvée dans la FAQ du navigateur');
  await p.close();

  // 4. Anglais, téléphone
  p = await nouvellePage();
  await p.goto(SITE + '/en', { waitUntil: 'networkidle2' });
  await p.click('#chatBtn');
  rep = p.waitForResponse((r) => r.url().endsWith('/en/assistant/question'));
  await p.click('#chatLog [data-q="Opening hours"]');
  verifier((await rep).status() === 200, 'Anglais : question envoyée à /en/assistant/question');
  b = await attendreBulles(p, 3);
  verifier(b[2].includes('Was this answer helpful?'), 'Anglais : « Was this answer helpful? »');
  await p.close();

  p = await nouvellePage(390);
  await p.goto(SITE + '/agences', { waitUntil: 'networkidle2' });
  await p.click('#chatBtn');
  b = await poser(p, 'agence Koudougou');
  const largeurs = await p.evaluate(() => [document.documentElement.scrollWidth, innerWidth]);
  verifier(b.at(-1).length > 20 && largeurs[0] <= largeurs[1], 'Téléphone : réponse affichée, aucun débordement');
  await p.close();

  // 5. Back office
  p = await nouvellePage();
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', env.ADMIN_EMAIL); await p.type('input[type="password"]', env.ADMIN_PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  verifier(await p.evaluate(() => document.body.innerText.includes('à l’assistant sans réponse satisfaisante')), 'Tableau de bord : ligne « … posée à l’assistant sans réponse satisfaisante »');
  await p.goto(SITE + '/admin/questions-assistant', { waitUntil: 'networkidle2' });
  const texte = await p.evaluate(() => document.body.innerText);
  verifier(texte.includes('Questions de l’assistant') && texte.includes('Vendez-vous des pizzas'), 'Écran Questions de l’assistant : question sans réponse dans l’onglet À voir');
  verifier(texte.includes('Ajouter à la FAQ'), 'Bouton « Ajouter à la FAQ »');
  await p.close();
} finally {
  await nav.close();
  console.log('Questions d’essai supprimées : ' + tinker(`echo App\\Models\\QuestionAssistant::where('created_at', '>=', '${debut}')->delete();`));
}
verifier(err.length === 0, 'Aucune erreur JavaScript, 500 ni refus de la CSP' + (err.length ? ' : ' + err.join(' | ') : ''));
console.log(echecs ? `\n${echecs} échec(s).` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
