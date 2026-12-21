/**
 * Contrôle des statistiques de fréquentation dans un vrai navigateur (14/12/2026) :
 *   1. visites d'un « vrai » navigateur (téléphone, venu de Google) comptées ; Chrome sans interface (robot) non compté ;
 *   2. aucun cookie nouveau ni script de mesure sur le site ; aucun refus de la CSP ;
 *   3. back office : Site web › Statistiques affiche les pages vues, la provenance, l'appareil ; périodes cliquables ;
 *      la navigation du personnel connecté n'est pas comptée.
 * Les visites d'essai (marquées utm_source=controle-statistiques) sont retirées des statistiques à la fin.
 *
 *   node tests/navigateur/statistiques.mjs     (SITE= autre adresse ; compte ADMIN_EMAIL / ADMIN_PASSWORD du .env)
 */
import puppeteer from 'puppeteer-core';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const TEL = 'Mozilla/5.0 (Linux; Android 14; SM-A145F) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36';
const MARQUE = 'Controle-statistiques';
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const tinker = (code) => execFileSync('php', ['artisan', 'tinker', '--execute', code], { encoding: 'utf8' }).trim();
const vues = (critere) => Number(tinker(`echo (int) DB::table('statistiques_pages')->where('jour', now()->toDateString())${critere}->sum('vues');`));

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const err = [];
const surveiller = (p) => {
  p.on('pageerror', (e) => err.push(e.message));
  p.on('console', (m) => { if (/Content Security Policy|Refused/i.test(m.text())) err.push('CSP : ' + m.text()); });
  p.on('response', (r) => { if (r.status() >= 500) err.push(r.status() + ' ' + r.url()); });
};
try {
  const avantMarque = vues(`->where('source', '${MARQUE}')`);
  const avantTotal = vues('');

  // 1. Visiteur sur téléphone, arrivé par une campagne (utm_source), puis navigation dans le site
  const ctx = await nav.createBrowserContext();
  let p = await ctx.newPage();
  p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  surveiller(p);
  await p.setUserAgent(TEL);
  await p.setViewport({ width: 390, height: 800, isMobile: true, hasTouch: true });
  await p.goto(SITE + '/credit?utm_source=' + MARQUE, { waitUntil: 'networkidle2' });
  await p.goto(SITE + '/agences?utm_source=' + MARQUE, { waitUntil: 'networkidle2' });
  await att(500);
  verifier(vues(`->where('source', '${MARQUE}')`) - avantMarque === 2, 'Deux pages vues comptées (provenance de la campagne)');
  verifier(vues(`->where('source', '${MARQUE}')->where('chemin', '/credit')->where('appareil', 'telephone')`) >= 1, 'Chemin /credit, appareil Téléphone');
  const cookies = (await p.cookies()).map((c) => c.name);
  verifier(cookies.every((n) => /session|XSRF/i.test(n)), 'Aucun cookie de mesure (seulement : ' + cookies.join(', ') + ')');
  const scripts = await p.$$eval('script[src]', (s) => s.map((x) => x.src).filter((u) => !u.startsWith(location.origin) && !/cdnjs|challenges\.cloudflare/.test(u)));
  verifier(scripts.length === 0, 'Aucun script de mesure extérieur');
  await ctx.close();

  // Chrome sans interface (navigateur des contrôles automatiques) : robot, non compté
  const totalAvantRobot = vues('');
  p = await nav.newPage();
  surveiller(p);
  await p.goto(SITE + '/faq', { waitUntil: 'networkidle2' });
  await att(500);
  verifier(vues('') === totalAvantRobot, 'Chrome sans interface (robot) non compté');
  await p.close();

  // 3. Back office
  p = await nav.newPage();
  surveiller(p);
  await p.setUserAgent(TEL.replace('Mobile', ''));
  await p.setViewport({ width: 1366, height: 900 });
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', env.ADMIN_EMAIL); await p.type('input[type="password"]', env.ADMIN_PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  await p.goto(SITE + '/admin/statistiques', { waitUntil: 'networkidle2' });
  const texte = await p.evaluate(() => document.body.textContent);
  verifier(texte.includes('Statistiques de fréquentation') && texte.includes('Pages les plus vues'), 'Écran Site web › Statistiques');
  verifier(texte.includes(MARQUE) && texte.includes('Téléphone'), 'Provenance et appareil affichés');
  verifier(await p.$$eval('.acep-stats-colonne', (c) => c.length) === 30, 'Graphique de 30 jours');
  await p.evaluate(() => [...document.querySelectorAll('.acep-stats-periode')].find((b) => b.textContent.includes('12 derniers mois')).click());
  await att(1500);
  verifier(await p.$$eval('.acep-stats-colonne', (c) => c.length) >= 52 && (await p.$eval('.acep-stats-periode.is-active', (b) => b.textContent.trim())) === '12 derniers mois', 'Période « 12 derniers mois » : graphique par semaine');
  const largeurs = await p.evaluate(() => [document.documentElement.scrollWidth, innerWidth]);
  verifier(largeurs[0] <= largeurs[1], 'Aucun débordement horizontal');

  // Le personnel connecté n'est pas compté
  const totalAvantPersonnel = vues('');
  await p.goto(SITE + '/credit', { waitUntil: 'networkidle2' });
  await att(500);
  verifier(vues('') === totalAvantPersonnel, 'Page du site vue par le personnel connecté : non comptée');
  await p.close();
  verifier(vues('') >= avantTotal + 2, 'Total du jour cohérent');
} finally {
  await nav.close();
  console.log('Visites d’essai retirées : ' + tinker(`echo DB::table('statistiques_pages')->where('source', '${MARQUE}')->delete();`));
}
verifier(err.length === 0, 'Aucune erreur JavaScript, 500 ni refus de la CSP' + (err.length ? ' : ' + err.join(' | ') : ''));
console.log(echecs ? `\n${echecs} échec(s).` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
