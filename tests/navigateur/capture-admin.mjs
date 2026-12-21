// Capture d'un écran du back office (compte ADMIN_EMAIL / ADMIN_PASSWORD du .env), pleine page.
// node tests/navigateur/capture-admin.mjs /admin sortie.png [largeur]   (SOMBRE=1 : mode sombre ; EVAL="expression" : valeur affichée, ex. couleur calculée)
import puppeteer from 'puppeteer-core';
import { readFileSync } from 'node:fs';
const SITE = process.env.SITE || 'http://acep-officiel.test';
const [chemin, sortie, largeur = '1440'] = process.argv.slice(2);
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const nav = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
try {
  const p = await nav.newPage();
  p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  const tel = Number(largeur) < 700;
  await p.setViewport({ width: Number(largeur), height: 900, isMobile: tel, hasTouch: tel });
  const erreurs = []; p.on('pageerror', (e) => erreurs.push(e.message));
  p.on('response', (r) => { if (r.status() >= 500) erreurs.push(r.status() + ' ' + r.url()); });
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', env.ADMIN_EMAIL); await p.type('input[type="password"]', env.ADMIN_PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  if (process.env.SOMBRE) { await p.emulateMediaFeatures([{ name: 'prefers-color-scheme', value: 'dark' }]); await p.evaluate(() => localStorage.setItem('theme', 'dark')); }
  await p.goto(SITE + chemin, { waitUntil: 'networkidle2' });
  await new Promise((r) => setTimeout(r, 1500));
  if (process.env.EVAL) console.log(await p.evaluate(process.env.EVAL));
  await p.screenshot({ path: sortie, fullPage: true });
  console.log(erreurs.length ? 'ERREURS : ' + erreurs.join(' | ') : 'Aucune erreur');
} finally { await nav.close(); }
