// Capture d'un élément d'une page (ordinateur 1366 px, ou téléphone 390 px avec TEL=1), défilé à l'écran avant capture.
// node tests/navigateur/capture-zone.mjs /chemin "sélecteur" sortie.png
import puppeteer from 'puppeteer-core';
const SITE = process.env.SITE || 'http://acep-officiel.test';
const [chemin, selecteur, sortie] = process.argv.slice(2);
const tel = !!process.env.TEL;
const nav = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
try {
  const p = await nav.newPage();
  await p.setViewport({ width: tel ? 390 : 1366, height: 900, isMobile: tel, hasTouch: tel });
  await p.goto(SITE + chemin, { waitUntil: 'networkidle2', timeout: 60000 });
  // L'en-tête collant recouvrirait le haut de l'élément : masqué pendant la capture
  await p.addStyleTag({ content: 'body > header, header.sticky { visibility: hidden !important; }' });
  const el = await p.$(selecteur);
  if (!el) throw new Error('Élément introuvable : ' + selecteur);
  await el.evaluate((n) => n.scrollIntoView({ block: 'start' }));
  await new Promise((r) => setTimeout(r, 1500));
  const b = await el.boundingBox();
  console.log(selecteur, 'hauteur', Math.round(b.height), 'largeur', Math.round(b.width));
  await el.screenshot({ path: sortie });
} finally { await nav.close(); }
